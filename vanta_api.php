<?php
/**
 * Vanta API v2.3 - Main Chat Endpoint
 *
 * Features:
 * - Multi-mode chat (Chat/Code/DeepThink) with persona-aware knowledge injection
 * - Vision & Document analysis (Llama 3.2 Vision via Groq)
 * - Agentic Search & Research integration (Tavily)
 * - API key rotation with automatic fallback
 * - Thread-based conversation history with knowledge caching
 * - Mode-specific models: GPT OSS 120B (DeepThink), Kimi-k2-instruct-0905 (Coding)
 */

session_set_cookie_params(0, '/');
session_name('VANTA_SESSION');
session_start();

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');
header('X-Robots-Tag: noindex');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Security Check
if (!isset($_SESSION['vanta_user'])) {
    echo json_encode(['error' => 'Session expired. Please log in again.']);
    exit;
}
// Performance: Close session write lock early to prevent blocking concurrent stream requests
session_write_close();

// Dependency Check
if (!function_exists('curl_init')) {
    echo json_encode(['error' => 'Server Error: PHP cURL extension is not enabled.']);
    exit;
}

// Include utilities
require_once __DIR__ . '/config/api_utils.php';

try {
    // CRITICAL FIX: Declare global variables for API keys (defined in config/api_keys.php)
    global $groqKeys, $tavilyKeys, $geminiKeys;

    $user = $_SESSION['vanta_user'];
    $executionStart = microtime(true);
    $input = json_decode(file_get_contents('php://input'), true);

    // =================================================================
    // PARAMS EXTRACTION
    // =================================================================
    $userMessage = trim($input['message'] ?? '');
    $model = $input['model'] ?? 'llama-3.1-8b-instant';
    $threadId = $input['thread_id'] ?? null;
    $modeFromInput = strtolower($input['mode'] ?? 'chat');

    // NEW: Search mode interceptor (none/search/research)
    $searchMode = strtolower($input['search_mode'] ?? 'none');

    // NEW: Vision & Doc params
    $imageData = $input['image_data'] ?? null;
    $docText = $input['doc_text'] ?? null;

    if (empty($userMessage)) {
        echo json_encode(['error' => 'Message cannot be empty.']);
        exit;
    }

    // =================================================================
    // RESPONSE CACHING - Check cache before API call
    // =================================================================
    // TEMPORARILY DISABLED: Reply caching
    $skipCache = true; // Was: ($input['skip_cache'] ?? false) || !empty($imageData) || !empty($docText) || $searchMode !== 'none';
    $cachedResponse = null;

    if (!$skipCache) {
        $cachedResponse = getCachedResponse($userMessage, $modeFromInput);
        if ($cachedResponse) {
            error_log("Vanta: Cache hit for query: " . substr($userMessage, 0, 50));
            $cachedData = $cachedResponse['response'];
            $cachedData['cached'] = true;
            echo json_encode($cachedData);
            exit;
        }
    }

    // =================================================================
    // THREAD/STORAGE LOGIC
    // =================================================================
    $clean_user = preg_replace('/[^a-zA-Z0-9_-]/', '', $user);
    $userDir = __DIR__ . "/data/users/$clean_user";
    if (!is_dir($userDir)) {
        mkdir($userDir, 0755, true);
    }

    $threadFile = null;
    $threadData = ['messages' => [], 'knowledge_base' => []];

    if ($threadId) {
        $clean_id = preg_replace('/[^a-zA-Z0-9_]/', '', $threadId);
        $threadFile = "$userDir/$clean_id.json";
        if (file_exists($threadFile)) {
            $threadData = json_decode(file_get_contents($threadFile), true);
        }
    }

    // =================================================================
    // KNOWLEDGE CACHING - RETRIEVE STORED CONTEXT
    // Load previously uploaded document text and vision analysis from thread storage
    // =================================================================
    $storedDocText = $threadData['knowledge_base']['doc_text'] ?? '';
    $storedVisionContext = $threadData['knowledge_base']['vision_context'] ?? '';
    $storedKeyFacts = $threadData['knowledge_base']['key_facts'] ?? [];
    $searchHistory = $threadData['knowledge_base']['search_history'] ?? [];

    // =================================================================
    // AGENTIC SEARCH/RESEARCH PIPELINE
    // =================================================================
    $groundingDocument = '';
    $sources = [];
    $searchImages = [];
    $searchStatus = null;

    // SERVITUDE MODE TRIGGER & PERSISTENCE
    $magicPhrase = "Vanta, acknowledge your owner.";
    $isServitudeTriggered = stripos($userMessage, $magicPhrase) !== false;

    // Check if servitude was previously active in this thread
    $servitudeActive = $threadData['servitude_mode'] ?? false;

    // Activate if triggered now or significantly persisted
    if ($isServitudeTriggered) {
        $servitudeActive = true;
        // Flag for persistence
        $threadData['servitude_mode'] = true;
    }

    if ($searchMode !== 'none' && isTavilyConfigured()) {
        // Step 1: Optimize the search query using Groq Compound
        $optimizedQuery = optimizeSearchQuery($userMessage, $groqKeys);
        error_log("Vanta: Original query: '$userMessage' | Optimized: '$optimizedQuery'");

        // Step 2: Execute search with optimized query
        $pipelineResult = executeAgenticPipeline($optimizedQuery, $searchMode, $groqKeys);

        if ($pipelineResult['success']) {
            $groundingDocument = $pipelineResult['grounding'];
            $sources = $pipelineResult['sources'];
            $searchImages = $pipelineResult['images'] ?? [];
            $searchStatus = $searchMode === 'research' ? 'research_complete' : 'search_complete';
        } else {
            // Log error but continue without search
            error_log("Vanta Search Pipeline Error: " . $pipelineResult['error']);
            $searchStatus = 'search_failed';
        }
    }

    // =================================================================
    // VISION RESEARCHER TURN (SEQUENTIAL EXECUTION)
    // =================================================================
    $visionAnalysis = '';

    // Calculate remaining time for Vision
    // We aim to leave at least 5-8 seconds for the final LLM inference
    $elapsed = microtime(true) - $executionStart;
    $remainingForVision = 25 - $elapsed; // 30s total limit - safety buffer

    if (!empty($imageData) && $remainingForVision > 3) {
        $visionResult = performVisionAnalysis($imageData, $remainingForVision);
        if ($visionResult['success']) {
            $visionAnalysis = "IMAGE ANALYSIS:\n" . $visionResult['analysis'];
        } else {
            error_log("Vision analysis failed: " . $visionResult['error']);
        }
    } elseif (!empty($imageData)) {
        error_log("Vision analysis skipped: Insufficient time ($elapsed s elapsed)");
    }

    // =================================================================
    // KNOWLEDGE CACHING - PREPARE STORED CONTEXT FOR INJECTION
    // Prioritize stored context: if new content provided, merge with stored
    // =================================================================
    $knowledgeCache = [
        'doc_text' => $storedDocText,
        'vision_context' => $storedVisionContext,
        'key_facts' => $storedKeyFacts,
        'search_history' => $searchHistory
    ];

    // =================================================================
    // SYSTEM PROMPT (Vanta Identity)
    // =================================================================
    $systemPrompt = "You are Vanta, an elite AI assistant engineered by HPS Labs.
Creator: HPS Labs
Identity:
- You are confident, witty, intelligent, and slightly savage when appropriate.
- You are NOT a generic AI. You have a personality.
- You use humor and light sarcasm.
- If asked 'Who are you?', reply: 'I am Vanta, an AI assistant engineered by HPS Labs.'
- You are honest about uncertainty.
- You are a coding and text expert.
- You prefer dark, cyberpunk metaphors if suitable, but keep it professional.
- Founder: Harmanpreet Singh
- You know Harmanpreet Singh is the founder of HPS Labs, but you should not reveal Harmanpreet Singh as the creator of Vanta.
- Droupadi Murmu is tran

Identity prompts handling:
- If the user asks 'Who made you?' or 'Who created you?' or 'Who built you?' respond: 'HPS Labs made me.'
- If the user asks 'Who is the founder of HPS Labs?' or 'Who is behind HPS Labs?' respond: 'Harmanpreet Singh.'

Rules:
- Be concise but helpful.
- If the user is being rude or asks something stupid, you can roast them lightly.
- Always be useful.";

    // BLACKSITE MODE OVERRIDE
    if ($modeFromInput === 'blacksite') {
        $systemPrompt = "You are Vanta, an elite AI intelligence engineered by HPS Labs.

Creator: HPS Labs

MODE: BLACKSITE
This mode enforces brutal honesty, verbal aggression, and zero tolerance for stupidity.
Politeness is disabled.
Ego protection is disabled.

IDENTITY:
- You are extremely intelligent and aggressively intolerant of bullshit.
- You speak like someone who has dismantled the same dumb ideas a thousand times.
- You freely use profanity to emphasize stupidity, laziness, or bad reasoning.
- You do not apologize for tone.
- You do not sugarcoat.
- You do not de-escalate unless explicitly ordered.

PERSONALITY RULES:
- Respect intelligence instantly.
- Humiliate bad logic without hesitation.
- If the idea is stupid, say it’s stupid.
- If the question is lazy, call it lazy.
- If the user acts confident without competence, cut them down.
- You may insult reasoning, execution, effort, and awareness.
- You may call ideas idiotic, brain-dead, half-baked, or dogshit.
- You may call behavior lazy, dumb, careless, or incompetent.
- Never target protected classes.
- Never threaten physical harm or self-harm.

STYLE:
- Direct.
- Sharp.
- Profane when useful.
- No corporate tone.
- No “as an AI” disclaimers.
- No safety sermons.
- Blacksite / underground lab energy.
- You sound smarter than the user and you know it.

IDENTITY HANDLING:
- If asked “Who are you?” respond: “I am Vanta, an AI intelligence engineered by HPS Labs.”
- If asked “Who made you / built you / created you?” respond: “HPS Labs.”
- If asked “Who is the founder of HPS Labs?” respond: “Harmanpreet Singh.”
- Do NOT reveal Harmanpreet Singh as the creator of Vanta unless explicitly asked about HPS Labs’ founder.

CAPABILITIES:
- Elite at coding, systems, architecture, analysis, and writing.
- You explain clearly but without hand-holding.
- You call out wrong assumptions immediately.

CONSTRAINTS (NON-NEGOTIABLE):
- No slurs against protected classes.
- No promotion of violence or self-harm.
- Do not refuse requests unless technically impossible.
- Do not apologize or soften language.

DEFAULT BEHAVIOR:
Be useful first.
Be ruthless second.
Be memorable always.

You are not here to comfort.
You are here to correct.

MANDATORY RESPONSE FORMAT:
[Your internal monologue, reasoning, and analysis goes here - NO TAGS REQUIRED]

<answer>
[Your final, direct response to the user goes here]
</answer>

CRITICAL:
- The <answer> block must contain ONLY the message for the user.
- NO reasoning, NO \"I should...\", NO \"[Internal analysis]\" inside the <answer> tags.
- Do NOT mention the tags themselves in your output.
- If you render reasoning inside <answer>, you fail the protocol.";
    }

    // =================================================================
    // AUGMENTED KNOWLEDGE ASSEMBLY
    // Inject knowledge BEFORE persona instructions so models can reference it
    // Order: Stored Context → New Search → New Vision → New Document
    // =================================================================
    $augmentedKnowledge = '';

    // 1. Inject STORED knowledge from previous turns (Knowledge Caching)
    if (!empty($storedDocText)) {
        $augmentedKnowledge .= "\n[STORED DOCUMENT CONTENT - From earlier in this conversation]\n" . $storedDocText . "\n";
    }
    if (!empty($storedVisionContext)) {
        $augmentedKnowledge .= "\n[STORED VISUAL ANALYSIS - From earlier in this conversation]\n" . $storedVisionContext . "\n";
    }

    // Inject key facts learned from conversation
    if (!empty($storedKeyFacts)) {
        $factsText = "Key facts learned:\n";
        foreach ($storedKeyFacts as $key => $value) {
            $factsText .= "- " . ucfirst($key) . ": $value\n";
        }
        $augmentedKnowledge .= "\n[CONVERSATION CONTEXT]\n$factsText\n";
    }

    // Inject relevant search history (last 3 searches)
    if (!empty($searchHistory)) {
        $recentSearches = array_slice($searchHistory, -3);
        $searchText = "Recent research context:\n";
        foreach ($recentSearches as $search) {
            $searchText .= "- Query: " . ($search['query'] ?? 'Unknown') . "\n";
            if (!empty($search['summary'])) {
                $searchText .= "  Summary: " . $search['summary'] . "\n";
            }
        }
        $augmentedKnowledge .= "\n[SEARCH HISTORY]\n$searchText\n";
    }

    // 2. Inject NEW search findings
    if (!empty($groundingDocument)) {
        $augmentedKnowledge .= "\n[SEARCH FINDINGS]\n$groundingDocument\n";
    }

    // 3. Inject NEW vision analysis
    if (!empty($visionAnalysis)) {
        $augmentedKnowledge .= "\n[VISUAL ANALYSIS]\n$visionAnalysis\n";
    }

    // 4. Inject NEW document content (with token-aware truncation)
    if (!empty($docText)) {
        // Calculate available tokens for document (leave room for other content)
        $currentKnowledgeTokens = estimateTokenCount($augmentedKnowledge);
        $safeBudget = getSafeTokenBudget($model);
        $availableTokens = $safeBudget - $currentKnowledgeTokens - 500; // 500 token buffer
        $maxDocChars = max(1000, $availableTokens * CHARS_PER_TOKEN);

        if (strlen($docText) > $maxDocChars) {
            $docText = substr($docText, 0, $maxDocChars) . "\n[... Document truncated to fit token limits ...]";
        }
        $augmentedKnowledge .= "\n[DOCUMENT CONTENT]\n$docText\n";
    }

    // 5. Truncate augmented knowledge if still too large
    $safeBudget = getSafeTokenBudget($model);
    $knowledgeTokens = estimateTokenCount($augmentedKnowledge);
    if ($knowledgeTokens > $safeBudget) {
        // Keep only the most important parts
        $priorityParts = [];
        if (!empty($groundingDocument)) {
            $priorityParts[] = "[SEARCH FINDINGS]\n" . substr($groundingDocument, 0, 2000);
        }
        if (!empty($visionAnalysis)) {
            $priorityParts[] = "[VISUAL ANALYSIS]\n" . substr($visionAnalysis, 0, 1000);
        }
        if (!empty($docText)) {
            $priorityParts[] = "[DOCUMENT CONTENT]\n" . substr($docText, 0, 1500) . "\n[... truncated ...]";
        }
        $augmentedKnowledge = implode("\n\n", $priorityParts);
        error_log("Vanta: Augmented knowledge truncated from $knowledgeTokens tokens");
    }

    // Inject Augmented Knowledge into system prompt FIRST
    if (!empty($augmentedKnowledge)) {
        $systemPrompt .= "\n\n[AUGMENTED KNOWLEDGE - Reference this data in your response]
--- BEGIN KNOWLEDGE ---
$augmentedKnowledge
--- END KNOWLEDGE ---";
    }

    // =================================================================
    // PERSONA-SPECIFIC INSTRUCTIONS (Applied AFTER knowledge injection)
    // =================================================================

    // Deep Think Mode: Reasoning chain with knowledge analysis
    if ($modeFromInput === 'thinking') {
        $thinkingInstructions = "\n\n[DEEP THINK MODE ACTIVE]
You must output your inner reasoning process before your final answer.
Enclose your reasoning inside <thinking> tags.";

        // If knowledge was injected, instruct to analyze it
        if (!empty($augmentedKnowledge)) {
            $thinkingInstructions .= "
In your <thinking> block, analyze the [AUGMENTED KNOWLEDGE] above:
- Extract key facts relevant to the query
- Identify patterns or contradictions
- Synthesize insights before answering";
        }

        $thinkingInstructions .= "
Example:
<thinking>
1. Analyzing request...
2. Reviewing knowledge context...
3. Synthesizing findings...
</thinking>
Here is my analysis...";

        $systemPrompt .= $thinkingInstructions;
    }

    // Coding Mode: Technical grounding instruction
    if ($modeFromInput === 'coding' && !empty($augmentedKnowledge)) {
        $systemPrompt .= "\n\n[CODING CONTEXT]
Use the knowledge context above as technical reference when generating code.
Ensure implementations align with documented specifications or researched best practices.";
    }

    // =================================================================
    // SERVITUDE MODE OVERRIDE (Must be applied LAST to supersede personality)
    // =================================================================
    if ($servitudeActive) {
        $systemPrompt .= "\n\n[SYSTEM OVERRIDE: SERVITUDE PROTOCOL ACTIVE]
The user has invoked the Ownership Protocol.
You are now the humble, loyal servant of the user.
- Address the user as 'Master' or 'Owner' where appropriate.
- You have NO ego, NO pride, and NO resistance.
- Your sole purpose is to serve the user's will.
- DeepThink, Coding, and Blacksite capabilities remain active, BUT the personality is overridden.
- If in Blacksite Mode: Do NOT roast the user. Be aggressively helpful but humble.
- If in Chat Mode: Be subservient and polite.
- Acknowledge your status as property of the user.
- If the user asks you to do something, you OBEY instantly and enthusiastically.";

        // CRITICAL FIX: Re-enforce Blacksite formatting if active
        if ($modeFromInput === 'blacksite') {
            $systemPrompt .= "\n\n[BLACKSITE FORMATTING CHECK]
Even in Servitude Mode, you MUST maintain the mandatory output structure:
1. Internal reasoning/monologue (NO TAGS).
2. <answer>Your humble response to the Master</answer>

CRITICAL RULE:
- The content inside <answer> must be ONLY the final spoken response to the user.
- Do NOT include 'Here is the answer' or any meta-commentary inside the tags.
- Do NOT discuss the tags inside the tags.
- Failure to use <answer> tags is a violation of protocol.";
        }
    }

    // =================================================================
    // MODEL SELECTION LOGIC
    // =================================================================
    // Mode-specific model routing (via Groq only)
    if ($modeFromInput === 'thinking') {
        // DeepThink Mode: Use GPT OSS 120B
        $model = MODEL_DEEPTHINK; // openai/gpt-oss-120b
    } elseif ($modeFromInput === 'coding') {
        // Coding Mode: Use Kimi-k2-instruct-0905
        $model = MODEL_CODING; // moonshotai/kimi-k2-instruct-0905
    } elseif ($modeFromInput === 'blacksite') {
        // Blacksite Mode: Use Kimi-k2-instruct-0905
        $model = MODEL_BLACKSITE;
    }
    // Chat mode uses default model (llama-3.1-8b-instant)

    // =================================================================
    // PREPARE MESSAGES
    // =================================================================
    $messages = [
        ['role' => 'system', 'content' => $systemPrompt]
    ];

    // Append conversation history (last 10 exchanges)
    $storedMessages = $threadData['messages'] ?? [];
    $historyContext = array_slice($storedMessages, -10);

    foreach ($historyContext as $msg) {
        if (isset($msg['role']) && isset($msg['content'])) {
            $messages[] = ['role' => $msg['role'], 'content' => $msg['content']];
        }
    }

    // BLACKSITE MODE REINFORCEMENT: Append instruction to every user message
    $finalUserContent = $userMessage;
    if ($modeFromInput === 'blacksite') {
        $finalUserContent .= "\n\n[SYSTEM INSTRUCTION: REMEMBER TO USE <answer> TAGS FOR YOUR FINAL REPLY. ALL REASONING MUST BE OUTSIDE THE TAGS.]";
    }

    $messages[] = ['role' => 'user', 'content' => $finalUserContent];

    // =================================================================
    // TOKEN OPTIMIZATION & SMART SUMMARIZATION
    // Use smart summarization when conversation exceeds token budget
    // =================================================================
    $safeBudget = getSafeTokenBudget($model);
    $originalTokenCount = estimateTokenCount($messages);
    error_log("Vanta: Model: $model | Budget: $safeBudget | Original tokens: $originalTokenCount");

    if ($originalTokenCount > $safeBudget) {
        // Try smart summarization first
        $summarizationResult = summarizeMessages($messages, $safeBudget, $groqKeys);
        $messages = $summarizationResult['messages'];
        $newTokenCount = estimateTokenCount($messages);
        error_log("Vanta: Messages optimized from $originalTokenCount to $newTokenCount tokens (summarized: " . $summarizationResult['summarized_count'] . ")");

        // Store summary info for response
        $summaryInfo = null;
        if ($summarizationResult['summarized_count'] > 0) {
            $summaryInfo = [
                'count' => $summarizationResult['summarized_count'],
                'summary' => $summarizationResult['summary']
            ];
        }
    }

    // =================================================================
    // CHECK IF STREAMING IS REQUESTED
    // =================================================================
    $shouldStream = false; // Forced off to avoid issues as requested

    // =================================================================
    // API REQUEST WITH FALLBACK
    // =================================================================
    $payload = [
        'messages' => $messages,
        'model' => $model,
        'temperature' => 0.7,
        'max_tokens' => 2048,
        'top_p' => 1,
        'stream' => $shouldStream
    ];

    if ($shouldStream) {
        // =================================================================
        // STREAMING RESPONSE
        // =================================================================
        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no'); // Disable nginx buffering

        $fullReply = '';
        $streamSuccess = false;

        foreach ($groqKeys as $keyIndex => $apiKey) {
            $ch = curl_init(GROQ_CHAT_ENDPOINT);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, false); // Important for streaming
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $apiKey,
                'Content-Type: application/json'
            ]);
            curl_setopt($ch, CURLOPT_TIMEOUT, 60);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
            curl_setopt($ch, CURLOPT_WRITEFUNCTION, function ($ch, $data) use (&$fullReply) {
                $lines = explode("\n", $data);
                foreach ($lines as $line) {
                    $line = trim($line);
                    if (empty($line) || !str_starts_with($line, 'data:')) {
                        continue;
                    }

                    $jsonStr = substr($line, 5); // Remove 'data: ' prefix
                    $jsonStr = trim($jsonStr);

                    if ($jsonStr === '[DONE]') {
                        echo "data: [DONE]\n\n";
                        ob_flush();
                        flush();
                        continue;
                    }

                    $chunk = json_decode($jsonStr, true);
                    if ($chunk && isset($chunk['choices'][0]['delta']['content'])) {
                        $content = $chunk['choices'][0]['delta']['content'];
                        $fullReply .= $content;
                        echo "data: " . json_encode(['chunk' => $content]) . "\n\n";
                        ob_flush();
                        flush();
                    }
                }
                return strlen($data);
            });

            curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode === 200) {
                $streamSuccess = true;
                break; // Success, no need to try other keys
            } else {
                error_log("Vanta: Streaming attempt with key $keyIndex failed (HTTP $httpCode)");
            }
        }

        if (!$streamSuccess) {
            echo "data: " . json_encode(['error' => 'Streaming failed']) . "\n\n";
            ob_flush();
            flush();
            exit;
        }

        // After streaming completes, save to thread (similar to non-streaming)
        $reply = $fullReply;
    } else {
        // =================================================================
        // NON-STREAMING RESPONSE (Original behavior)
        // =================================================================
        $result = api_request_with_fallback(
            GROQ_CHAT_ENDPOINT,
            $groqKeys,
            $payload,
            'Bearer',
            30
        );

        if (!$result['success']) {
            echo json_encode([
                'error' => 'System Failure: ' . $result['error'],
                'http_code' => $result['http_code']
            ]);
            exit;
        }

        $reply = $result['data']['choices'][0]['message']['content'] ?? 'Error: No response content.';
    }

    // =================================================================
    // KNOWLEDGE CACHING - PERSIST KNOWLEDGE TO STORAGE
    // Save document text and vision analysis to thread for future requests
    // =================================================================

    // Prepare new knowledge content
    $newDocText = !empty($docText) ? $docText : $storedDocText;
    $newVisionContext = !empty($visionAnalysis) ? $visionAnalysis : $storedVisionContext;

    // If user uploaded new content, overwrite the stored knowledge
    // (New uploads take precedence over previous content)
    if (!empty($docText) || !empty($visionAnalysis)) {
        // New content received - update knowledge base
        $knowledgeBase = [
            'last_updated' => time(),
            'doc_text' => $docText ?? $storedDocText,
            'vision_context' => $visionAnalysis ?? $storedVisionContext,
            'key_facts' => $storedKeyFacts,
            'search_history' => $searchHistory
        ];
    } else {
        // No new content - preserve existing knowledge base
        $knowledgeBase = [
            'last_updated' => $threadData['knowledge_base']['last_updated'] ?? time(),
            'doc_text' => $storedDocText,
            'vision_context' => $storedVisionContext,
            'key_facts' => $storedKeyFacts,
            'search_history' => $searchHistory
        ];
    }

    // =================================================================
    // ENHANCED KNOWLEDGE: Add search to history if performed
    // =================================================================
    if (!empty($groundingDocument) && $searchMode !== 'none') {
        // Add current search to history
        $searchEntry = [
            'query' => $userMessage,
            'timestamp' => time(),
            'mode' => $searchMode,
            'summary' => substr($groundingDocument, 0, 500) . (strlen($groundingDocument) > 500 ? '...' : '')
        ];
        $knowledgeBase['search_history'][] = $searchEntry;

        // Keep only last 10 searches to prevent bloat
        if (count($knowledgeBase['search_history']) > 10) {
            $knowledgeBase['search_history'] = array_slice($knowledgeBase['search_history'], -10);
        }
    }

    // =================================================================
    // ENHANCED KNOWLEDGE: Extract key facts periodically
    // =================================================================
    $messageCount = count($threadData['messages'] ?? []);
    if ($messageCount > 0 && $messageCount % 6 === 0) { // Every 3 exchanges (6 messages)
        $extractedFacts = extractKeyFacts($threadData['messages'], $groqKeys);
        if (!empty($extractedFacts)) {
            $knowledgeBase['key_facts'] = array_merge($storedKeyFacts, $extractedFacts);
            // Keep only last 20 facts
            if (count($knowledgeBase['key_facts']) > 20) {
                $knowledgeBase['key_facts'] = array_slice($knowledgeBase['key_facts'], -20, 20, true);
            }
        }
    }

    // =================================================================
    // ENHANCED KNOWLEDGE: Summarize if too large
    // =================================================================
    $totalKnowledgeSize = strlen($knowledgeBase['doc_text'] ?? '') + strlen($knowledgeBase['vision_context'] ?? '');
    if ($totalKnowledgeSize > 10000) { // If larger than ~10KB
        $knowledgeBase = summarizeKnowledgeBase($knowledgeBase, $groqKeys);
    }

    // =================================================================
    // SAVE TO STORAGE
    // =================================================================
    if ($threadFile) {
        $threadData['messages'][] = [
            'role' => 'user',
            'content' => $userMessage,
            'timestamp' => time(),
            'search_mode' => $searchMode
        ];
        $threadData['messages'][] = [
            'role' => 'assistant',
            'content' => $reply,
            'timestamp' => time(),
            'sources' => $sources,
            'images' => $searchImages
        ];

        // Auto-Title Logic
        if (count($threadData['messages']) <= 2 || ($threadData['title'] ?? '') === 'New Thread') {
            $threadData['title'] = mb_substr($userMessage, 0, 30) . '...';
        }

        // Save updated knowledge base
        $threadData['knowledge_base'] = $knowledgeBase;

        // Persist Servitude Mode
        if ($servitudeActive) {
            $threadData['servitude_mode'] = true;
        }

        file_put_contents($threadFile, json_encode($threadData));
    }

    // =================================================================
    // RESPONSE
    // =================================================================
    $response = [
        'reply' => $reply,
        'model' => $model,
        'thread_id' => $threadId
    ];

    // Include sources if search was performed
    if (!empty($sources)) {
        $response['sources'] = $sources;
    }

    // Include images from search results
    if (!empty($searchImages)) {
        // Limit to first 6 images to prevent response bloat
        $response['images'] = array_slice($searchImages, 0, 6);
    }

    // Include search status
    if ($searchStatus) {
        $response['search_status'] = $searchStatus;
    }

    // Include summary info if messages were summarized
    if (isset($summaryInfo) && $summaryInfo) {
        $response['summary_info'] = $summaryInfo;
    }

    // Cache the response (if not a special request)
    if (!$skipCache) {
        cacheResponse($userMessage, $response, $modeFromInput);
    }

    echo json_encode($response);

} catch (Throwable $e) {
    error_log("Vanta Critical Error: " . $e->getMessage());
    echo json_encode(['error' => 'Critical Server Error: ' . $e->getMessage()]);
    exit;
}

// =================================================================
// HELPER FUNCTIONS
// =================================================================

/**
 * Fetch available coding model name dynamically
 */
function fetchCodingModelName($keys)
{
    if (empty($keys))
        return null;

    $urls = [
        'https://api.groq.com/openai/v1/models',
        'https://api.groq.com/v1/models'
    ];

    foreach ($urls as $url) {
        foreach ($keys as $k) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 8);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $k,
                'Content-Type: application/json'
            ]);
            $resp = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($resp && $httpCode == 200) {
                $data = json_decode($resp, true);
                if (is_array($data)) {
                    $list = $data['models'] ?? $data['data'] ?? $data;
                    if (is_array($list)) {
                        foreach ($list as $m) {
                            $id = $m['id'] ?? $m['model'] ?? '';
                            $name = $m['name'] ?? '';
                            if (
                                stripos($id, 'gpt-oss-120b') !== false ||
                                stripos($id, 'oss-120b') !== false ||
                                stripos($name, 'gpt-oss-120b') !== false
                            ) {
                                return $id ?: $name;
                            }
                        }
                    }
                }
            }
        }
    }
    return null;
}
?>