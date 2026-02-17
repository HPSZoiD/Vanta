<?php
/**
 * Vanta API Utilities - Fallback Engine & Helper Functions
 * 
 * Core utilities for:
 * - API request with automatic key rotation
 * - Tavily search/research functions
 * - Groq synthesis functions
 * - Response caching
 * - Smart context summarization
 */

// Include API keys
require_once __DIR__ . '/api_keys.php';

// =============================================================================
// RESPONSE CACHING SYSTEM
// =============================================================================

/**
 * Get cache directory path
 * @return string
 */
function getCacheDir() {
    $cacheDir = __DIR__ . '/../data/cache';
    if (!is_dir($cacheDir)) {
        mkdir($cacheDir, 0755, true);
    }
    return $cacheDir;
}

/**
 * Generate cache key from query and mode
 * @param string $query User query
 * @param string $mode Mode (chat/coding/thinking/blacksite)
 * @return string Cache key
 */
function generateCacheKey($query, $mode = 'chat') {
    return md5(strtolower(trim($query)) . '|' . strtolower($mode));
}

/**
 * Get cached response if available and not expired
 * @param string $query User query
 * @param string $mode Mode
 * @param int $ttl Time to live in seconds (default 24 hours)
 * @return array|null Cached response or null
 */
function getCachedResponse($query, $mode = 'chat', $ttl = 86400) {
    $cacheKey = generateCacheKey($query, $mode);
    $cacheFile = getCacheDir() . '/' . $cacheKey . '.json';
    
    if (!file_exists($cacheFile)) {
        return null;
    }
    
    $cacheData = json_decode(file_get_contents($cacheFile), true);
    if (!$cacheData) {
        return null;
    }
    
    // Check expiration
    if (isset($cacheData['timestamp']) && (time() - $cacheData['timestamp']) > $ttl) {
        unlink($cacheFile); // Delete expired cache
        return null;
    }
    
    return $cacheData;
}

/**
 * Cache a response
 * @param string $query User query
 * @param array $response Response data to cache
 * @param string $mode Mode
 * @return bool Success
 */
function cacheResponse($query, $response, $mode = 'chat') {
    $cacheKey = generateCacheKey($query, $mode);
    $cacheFile = getCacheDir() . '/' . $cacheKey . '.json';
    
    $cacheData = [
        'timestamp' => time(),
        'query' => $query,
        'mode' => $mode,
        'response' => $response
    ];
    
    return file_put_contents($cacheFile, json_encode($cacheData, JSON_PRETTY_PRINT)) !== false;
}

/**
 * Clear all expired cache entries
 * @return int Number of cleared entries
 */
function clearExpiredCache() {
    $cacheDir = getCacheDir();
    $files = glob($cacheDir . '/*.json');
    $cleared = 0;
    
    foreach ($files as $file) {
        $data = json_decode(file_get_contents($file), true);
        if ($data && isset($data['timestamp']) && (time() - $data['timestamp']) > 86400) {
            unlink($file);
            $cleared++;
        }
    }
    
    return $cleared;
}

// =============================================================================
// SMART CONTEXT SUMMARIZATION
// =============================================================================

/**
 * Summarize messages when conversation exceeds token budget
 * @param array $messages Messages array
 * @param int $maxTokens Maximum tokens allowed
 * @param array $groqKeys Groq API keys
 * @return array ['messages' => array, 'summary' => string|null, 'summarized_count' => int]
 */
function summarizeMessages($messages, $maxTokens, $groqKeys) {
    $totalTokens = estimateTokenCount($messages);
    
    if ($totalTokens <= $maxTokens) {
        return [
            'messages' => $messages,
            'summary' => null,
            'summarized_count' => 0
        ];
    }
    
    // Keep system message and recent messages
    $systemMessage = $messages[0] ?? null;
    $recentMessages = array_slice($messages, -4); // Keep last 2 exchanges
    $messagesToSummarize = array_slice($messages, 1, -4); // Middle messages
    
    if (count($messagesToSummarize) < 2) {
        // Not enough to summarize, just truncate oldest
        return [
            'messages' => array_merge($systemMessage ? [$systemMessage] : [], $recentMessages),
            'summary' => null,
            'summarized_count' => 0
        ];
    }
    
    // Create conversation text for summarization
    $conversationText = '';
    foreach ($messagesToSummarize as $msg) {
        $role = $msg['role'] === 'user' ? 'User' : 'Assistant';
        $conversationText .= "$role: " . substr($msg['content'], 0, 1000) . "\n\n";
    }
    
    // Summarize using Groq Compound
    $systemPrompt = "Summarize this conversation concisely. Preserve:
- Key facts and decisions
- User preferences or requirements
- Technical details
- Context needed for future responses

Output a brief summary (max 200 words).";

    $payload = [
        'model' => GROQ_COMPOUND_MODEL,
        'messages' => [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $conversationText]
        ],
        'temperature' => 0.3,
        'max_tokens' => 300
    ];
    
    $result = api_request_with_fallback(
        GROQ_CHAT_ENDPOINT,
        $groqKeys,
        $payload,
        'Bearer',
        15
    );
    
    $summary = null;
    if ($result['success']) {
        $summary = $result['data']['choices'][0]['message']['content'] ?? '';
    }
    
    // Build new messages array
    $newMessages = $systemMessage ? [$systemMessage] : [];
    
    if ($summary) {
        // Add summary as a system message
        $newMessages[] = [
            'role' => 'system',
            'content' => "[CONVERSATION SUMMARY - " . count($messagesToSummarize) . " messages summarized]\n$summary"
        ];
    }
    
    // Add recent messages
    $newMessages = array_merge($newMessages, $recentMessages);
    
    return [
        'messages' => $newMessages,
        'summary' => $summary,
        'summarized_count' => count($messagesToSummarize)
    ];
}

/**
 * Estimate token count from text
 * Rough approximation: ~4 characters per token
 * 
 * @param string|array $text Text or messages array to count
 * @return int Estimated token count
 */
function estimateTokenCount($text)
{
    if (is_array($text)) {
        // Count for messages array
        $total = 0;
        foreach ($text as $msg) {
            if (isset($msg['content'])) {
                $total += ceil(strlen($msg['content']) / CHARS_PER_TOKEN);
            }
            if (isset($msg['role'])) {
                $total += 4; // Role overhead
            }
        }
        return $total + 2; // Formatting overhead
    }
    return ceil(strlen($text) / CHARS_PER_TOKEN);
}

/**
 * Truncate messages to fit within token budget
 * 
 * @param array $messages Messages array
 * @param int $maxTokens Maximum tokens allowed (uses model-specific budget if not provided)
 * @param string $model Model name for model-specific limits
 * @return array Truncated messages
 */
function truncateMessagesToFit($messages, $maxTokens = null, $model = '')
{
    // Get model-specific budget if not provided
    if ($maxTokens === null) {
        $maxTokens = getSafeTokenBudget($model);
    }
    
    $totalTokens = estimateTokenCount($messages);
    
    if ($totalTokens <= $maxTokens) {
        return $messages;
    }
    
    // Keep system message (first message)
    $systemMessage = $messages[0] ?? null;
    $otherMessages = array_slice($messages, 1);
    
    // Remove oldest messages until we fit
    while (estimateTokenCount(array_merge($systemMessage ? [$systemMessage] : [], $otherMessages)) > $maxTokens && count($otherMessages) > 1) {
        array_shift($otherMessages);
    }
    
    // If still too large, truncate the last user message
    $result = $systemMessage ? array_merge([$systemMessage], $otherMessages) : $otherMessages;
    $currentTokens = estimateTokenCount($result);
    
    if ($currentTokens > $maxTokens && count($result) > 0) {
        $lastIdx = count($result) - 1;
        if (isset($result[$lastIdx]['content'])) {
            $excess = ($currentTokens - $maxTokens) * CHARS_PER_TOKEN;
            $result[$lastIdx]['content'] = substr($result[$lastIdx]['content'], 0, max(100, strlen($result[$lastIdx]['content']) - $excess)) . "\n[...truncated...]";
        }
    }
    
    return $result;
}

/**
 * Optimize search query using Groq Compound
 * Takes a natural user query and converts it to an effective search query
 * 
 * @param string $userQuery Original user query
 * @param array $groqKeys Groq API keys
 * @return string Optimized search query
 */
function optimizeSearchQuery($userQuery, $groqKeys)
{
    // Skip optimization for simple queries
    if (strlen($userQuery) < 30 && substr_count($userQuery, ' ') < 5) {
        return $userQuery;
    }
    
    $systemPrompt = "You are a search query optimizer. Your job is to convert user queries into effective search queries.
Rules:
- Extract the core search intent
- Remove conversational filler words
- Keep important keywords and entities
- Output ONLY the optimized query, no explanations
- Maximum 15 words
- Be specific and focused";

    $payload = [
        'model' => GROQ_COMPOUND_MODEL,
        'messages' => [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => "Convert this to an effective search query:\n\"$userQuery\""]
        ],
        'temperature' => 0.3,
        'max_tokens' => 100
    ];
    
    $result = api_request_with_fallback(
        GROQ_CHAT_ENDPOINT,
        $groqKeys,
        $payload,
        'Bearer',
        10
    );
    
    if ($result['success']) {
        $optimized = trim($result['data']['choices'][0]['message']['content'] ?? $userQuery);
        // Remove quotes if present
        $optimized = trim($optimized, '"\'');
        return $optimized ?: $userQuery;
    }
    
    return $userQuery;
}

/**
 * Make an API request with automatic key rotation fallback
 * Includes TPM (Tokens Per Minute) limit handling
 * 
 * @param string $url API endpoint URL
 * @param array $keys Array of API keys to rotate through
 * @param array $payload Request body data
 * @param string $authHeader Authorization header format ('Bearer' or 'api-key')
 * @param int $timeout Request timeout in seconds
 * @param string $model Model name for TPM tracking (optional)
 * @return array ['success' => bool, 'data' => mixed, 'error' => string|null, 'http_code' => int]
 */
function api_request_with_fallback($url, $keys, $payload, $authHeader = 'Bearer', $timeout = 25, $model = '')
{
    if (empty($keys)) {
        return [
            'success' => false,
            'data' => null,
            'error' => 'No API keys configured',
            'http_code' => 0
        ];
    }

    $lastError = '';
    $lastHttpCode = 0;

    foreach ($keys as $index => $key) {
        // Skip empty keys
        if (empty($key) || strpos($key, 'YOUR_') !== false) {
            continue;
        }

        $requestUrl = $url;
        $headers = [
            'Content-Type: application/json'
        ];

        // Handle different Authentication types
        if ($authHeader === 'Query') {
            // Append key as query parameter (e.g. for Gemini)
            $separator = (strpos($url, '?') !== false) ? '&' : '?';
            $requestUrl .= $separator . 'key=' . $key;
        } elseif ($authHeader === 'Bearer') {
            // Standard Bearer token
            $headers[] = 'Authorization: Bearer ' . $key;
        } else {
            // Custom header name (e.g. 'x-goog-api-key')
            $headers[] = $authHeader . ': ' . $key;
        }

        $ch = curl_init($requestUrl);

        // Set cURL options
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER => $headers,
            // InfinityFree compatibility
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        // Log for debugging (remove in production)
        error_log("Vanta API Request [Key " . ($index + 1) . "]: URL=$url, HTTP=$httpCode");

        // Handle cURL errors
        if ($curlError) {
            $lastError = "Connection error: $curlError";
            $lastHttpCode = 0;
            continue; // Try next key
        }

        // Success case
        if ($httpCode >= 200 && $httpCode < 300) {
            $data = json_decode($response, true);
            return [
                'success' => true,
                'data' => $data,
                'error' => null,
                'http_code' => $httpCode
            ];
        }

        // Rate limit or server error - try next key
        if ($httpCode === 429 || $httpCode >= 500) {
            $errorData = json_decode($response, true);
            $errorMsg = $errorData['error']['message'] ?? $errorData['message'] ?? "HTTP $httpCode error";
            
            // Check if it's a TPM (Tokens Per Minute) limit error
            if (strpos($errorMsg, 'tokens per minute') !== false || strpos($errorMsg, 'TPM') !== false) {
                error_log("Vanta: TPM limit hit with key " . ($index + 1) . ", trying next key...");
                // Wait a short moment before trying next key
                usleep(500000); // 500ms delay
            }
            
            $lastError = $errorMsg;
            $lastHttpCode = $httpCode;
            continue; // Try next key
        }

        // Client error (4xx except 429) - don't retry, return error
        if ($httpCode >= 400 && $httpCode < 500) {
            $errorData = json_decode($response, true);
            return [
                'success' => false,
                'data' => $errorData,
                'error' => $errorData['error']['message'] ?? $errorData['message'] ?? "HTTP $httpCode error",
                'http_code' => $httpCode
            ];
        }

        // Unknown status
        $lastError = "Unexpected response: HTTP $httpCode";
        $lastHttpCode = $httpCode;
    }

    // All keys exhausted
    return [
        'success' => false,
        'data' => null,
        'error' => "All API keys exhausted. Last error: $lastError",
        'http_code' => $lastHttpCode
    ];
}

/**
 * Perform a Tavily search with advanced depth
 * 
 * @param string $query Search query
 * @return array ['success' => bool, 'results' => array, 'error' => string|null]
 */
function performTavilySearch($query)
{
    global $tavilyKeys;

    $payload = [
        'query' => $query,
        'search_depth' => 'advanced',
        'include_answer' => true,
        'include_raw_content' => false,
        'max_results' => 8,
        'include_images' => true,
        'include_image_descriptions' => true
    ];

    $result = api_request_with_fallback(
        TAVILY_SEARCH_ENDPOINT,
        $tavilyKeys,
        $payload,
        'Bearer',
        20
    );

    if ($result['success']) {
        return [
            'success' => true,
            'results' => $result['data']['results'] ?? [],
            'answer' => $result['data']['answer'] ?? '',
            'images' => $result['data']['images'] ?? [],
            'error' => null
        ];
    }

    return [
        'success' => false,
        'results' => [],
        'answer' => '',
        'error' => $result['error']
    ];
}

/**
 * Perform Tavily deep research
 * 
 * @param string $query Research query
 * @return array ['success' => bool, 'research' => array, 'error' => string|null]
 */
function performTavilyResearch($query)
{
    global $tavilyKeys;

    $payload = [
        'query' => $query,
        'max_results' => 10,
        'include_raw_content' => false
    ];

    $result = api_request_with_fallback(
        TAVILY_RESEARCH_ENDPOINT,
        $tavilyKeys,
        $payload,
        'Bearer',
        28 // Longer timeout for research
    );

    if ($result['success']) {
        return [
            'success' => true,
            'research' => $result['data'],
            'error' => null
        ];
    }

    return [
        'success' => false,
        'research' => [],
        'error' => $result['error']
    ];
}

/**
 * Synthesize raw data using Groq Compound model
 * 
 * @param array|string $rawData Raw search/research data
 * @param string $query Original user query
 * @param bool $isResearch Whether this is research mode (vs search mode)
 * @return array ['success' => bool, 'synthesis' => string, 'error' => string|null]
 */
function synthesizeWithCompound($rawData, $query, $isResearch = false)
{
    global $groqKeys;

    $dataString = is_array($rawData) ? json_encode($rawData, JSON_PRETTY_PRINT) : $rawData;

    // Truncate if too long (context window safety)
    $maxDataLength = 12000;
    if (strlen($dataString) > $maxDataLength) {
        $dataString = substr($dataString, 0, $maxDataLength) . "\n[... data truncated for context limits ...]";
    }

    $modeLabel = $isResearch ? 'deep research' : 'search';

    $systemPrompt = "You are a research synthesizer. Your job is to analyze raw $modeLabel data and create a structured, factual briefing document. 
Rules:
- Extract key facts and findings
- Remove duplicates and contradictions
- Organize information logically
- Include source URLs as citations
- Be concise but comprehensive
- Output should be ready to use as grounding context for another AI";

    $userPrompt = "Analyze this raw $modeLabel data for the query: \"$query\"\n\n--- RAW DATA ---\n$dataString\n--- END DATA ---\n\nCreate a structured grounding document with key findings and citations.";

    $payload = [
        'model' => GROQ_COMPOUND_MODEL,
        'messages' => [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userPrompt]
        ],
        'temperature' => 0.3,
        'max_tokens' => 2000
    ];

    $result = api_request_with_fallback(
        GROQ_CHAT_ENDPOINT,
        $groqKeys,
        $payload,
        'Bearer',
        25
    );

    if ($result['success']) {
        $content = $result['data']['choices'][0]['message']['content'] ?? '';
        return [
            'success' => true,
            'synthesis' => $content,
            'error' => null
        ];
    }

    return [
        'success' => false,
        'synthesis' => '',
        'error' => $result['error']
    ];
}

/**
 * Execute the full agentic search/research pipeline
 * 
 * @param string $query User query (already optimized)
 * @param string $searchMode 'none', 'search', or 'research'
 * @param array $groqKeys Groq API keys for synthesis
 * @return array ['success' => bool, 'grounding' => string, 'sources' => array, 'error' => string|null]
 */
function executeAgenticPipeline($query, $searchMode, $groqKeys = [])
{
    // No search mode - return empty grounding
    if ($searchMode === 'none' || empty($searchMode)) {
        return [
            'success' => true,
            'grounding' => '',
            'sources' => [],
            'images' => [],
            'error' => null
        ];
    }

    $rawData = null;
    $sources = [];
    $images = [];

    // Phase 1: Data Retrieval
    if ($searchMode === 'research') {
        $researchResult = performTavilyResearch($query);
        if (!$researchResult['success']) {
            // Fallback to search if research fails
            error_log("Vanta: Research failed, falling back to search. Error: " . $researchResult['error']);
            $searchResult = performTavilySearch($query);
            if ($searchResult['success']) {
                $rawData = $searchResult;
                $sources = array_map(function ($r) {
                    return ['title' => $r['title'] ?? '', 'url' => $r['url'] ?? ''];
                }, $searchResult['results']);
                $images = $searchResult['images'] ?? [];
            } else {
                return [
                    'success' => false,
                    'grounding' => '',
                    'sources' => [],
                    'images' => [],
                    'error' => 'Search services unavailable: ' . $searchResult['error']
                ];
            }
        } else {
            $rawData = $researchResult['research'];
            // Extract sources from research data
            if (isset($rawData['sources'])) {
                $sources = $rawData['sources'];
            } elseif (isset($rawData['results'])) {
                $sources = array_map(function ($r) {
                    return ['title' => $r['title'] ?? '', 'url' => $r['url'] ?? ''];
                }, $rawData['results']);
            }
            // Extract images from research data
            $images = $rawData['images'] ?? [];
        }
    } else {
        // Search mode
        $searchResult = performTavilySearch($query);
        if (!$searchResult['success']) {
            return [
                'success' => false,
                'grounding' => '',
                'sources' => [],
                'images' => [],
                'error' => 'Search service unavailable: ' . $searchResult['error']
            ];
        }
        $rawData = $searchResult;
        $sources = array_map(function ($r) {
            return ['title' => $r['title'] ?? '', 'url' => $r['url'] ?? ''];
        }, $searchResult['results']);
        $images = $searchResult['images'] ?? [];
    }

    // Phase 2: Synthesis
    $synthResult = synthesizeWithCompound($rawData, $query, $searchMode === 'research');

    if (!$synthResult['success']) {
        // If synthesis fails, create a simple grounding from raw data
        error_log("Vanta: Synthesis failed, using raw data. Error: " . $synthResult['error']);
        $fallbackGrounding = "Research findings for: $query\n\n";
        if (isset($rawData['answer'])) {
            $fallbackGrounding .= "Summary: " . $rawData['answer'] . "\n\n";
        }
        if (isset($rawData['results'])) {
            foreach (array_slice($rawData['results'], 0, 5) as $r) {
                $fallbackGrounding .= "- " . ($r['title'] ?? 'Source') . ": " . ($r['content'] ?? $r['snippet'] ?? '') . "\n";
            }
        }

        return [
            'success' => true,
            'grounding' => $fallbackGrounding,
            'sources' => $sources,
            'images' => $images,
            'error' => null
        ];
    }

    return [
        'success' => true,
        'grounding' => $synthResult['synthesis'],
        'sources' => $sources,
        'images' => $images,
        'error' => null
    ];
}

/**
 * Check if Tavily keys are configured
 * @return bool
 */
function isTavilyConfigured()
{
    global $tavilyKeys;
    foreach ($tavilyKeys as $key) {
        if (!empty($key) && strpos($key, 'YOUR_') === false) {
            return true;
        }
    }
    return false;
}

/**
 * Summarize knowledge base when it gets too large
 * Uses Groq Compound to create a condensed version of knowledge
 * 
 * @param array $knowledgeBase Current knowledge base array
 * @param array $groqKeys Groq API keys
 * @return array Condensed knowledge base
 */
function summarizeKnowledgeBase($knowledgeBase, $groqKeys)
{
    // Only summarize if content is substantial
    $totalLength = strlen($knowledgeBase['doc_text'] ?? '') + 
                   strlen($knowledgeBase['vision_context'] ?? '');
    
    if ($totalLength < 5000) {
        return $knowledgeBase; // Not large enough to summarize
    }
    
    $contentToSummarize = '';
    if (!empty($knowledgeBase['doc_text'])) {
        $contentToSummarize .= "DOCUMENT CONTENT:\n" . $knowledgeBase['doc_text'] . "\n\n";
    }
    if (!empty($knowledgeBase['vision_context'])) {
        $contentToSummarize .= "VISION ANALYSIS:\n" . $knowledgeBase['vision_context'] . "\n\n";
    }
    
    $systemPrompt = "You are a knowledge summarizer. Create a condensed summary of the provided content that preserves:
- Key facts and data points
- Important entities (names, places, concepts)
- Main themes and topics
- Critical insights

Output should be concise but information-dense.";

    $userPrompt = "Summarize this content:\n\n$contentToSummarize";

    $payload = [
        'model' => GROQ_COMPOUND_MODEL,
        'messages' => [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userPrompt]
        ],
        'temperature' => 0.3,
        'max_tokens' => 1500
    ];

    $result = api_request_with_fallback(
        GROQ_CHAT_ENDPOINT,
        $groqKeys,
        $payload,
        'Bearer',
        20
    );

    if ($result['success']) {
        $summary = $result['data']['choices'][0]['message']['content'] ?? '';
        return [
            'last_updated' => time(),
            'doc_text' => '[SUMMARIZED] ' . $summary,
            'vision_context' => '',
            'was_summarized' => true,
            'original_length' => $totalLength,
            'summary_length' => strlen($summary)
        ];
    }

    // If summarization fails, truncate instead
    return [
        'last_updated' => time(),
        'doc_text' => substr($knowledgeBase['doc_text'] ?? '', 0, 3000) . "\n[... truncated ...]",
        'vision_context' => substr($knowledgeBase['vision_context'] ?? '', 0, 1500) . "\n[... truncated ...]",
        'was_truncated' => true
    ];
}

/**
 * Extract key facts from conversation for persistent knowledge
 * 
 * @param array $messages Thread messages
 * @param array $groqKeys Groq API keys
 * @return array Extracted key facts
 */
function extractKeyFacts($messages, $groqKeys)
{
    if (count($messages) < 4) {
        return []; // Not enough conversation to extract facts
    }

    // Get last few exchanges for context
    $recentMessages = array_slice($messages, -6);
    $conversationText = '';
    foreach ($recentMessages as $msg) {
        $role = $msg['role'] === 'user' ? 'User' : 'Assistant';
        $conversationText .= "$role: " . substr($msg['content'], 0, 500) . "\n\n";
    }

    $systemPrompt = "Extract key facts from this conversation that would be useful to remember for future interactions.
Focus on:
- User preferences (coding style, explanation depth)
- Important topics discussed
- Facts about the user's context
- Technical requirements or constraints mentioned

Return as a JSON object with descriptive keys.";

    $payload = [
        'model' => GROQ_COMPOUND_MODEL,
        'messages' => [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $conversationText]
        ],
        'temperature' => 0.3,
        'max_tokens' => 800,
        'response_format' => ['type' => 'json_object']
    ];

    $result = api_request_with_fallback(
        GROQ_CHAT_ENDPOINT,
        $groqKeys,
        $payload,
        'Bearer',
        15
    );

    if ($result['success']) {
        $content = $result['data']['choices'][0]['message']['content'] ?? '{}';
        $facts = json_decode($content, true);
        return is_array($facts) ? $facts : [];
    }

    return [];
}

/**
 * Get search capabilities status
 * @return array
 */
function getSearchCapabilities()
{
    return [
        'search_available' => isTavilyConfigured(),
        'research_available' => isTavilyConfigured(),
        'message' => isTavilyConfigured()
            ? 'Search and Research modes are available'
            : 'Search features require Tavily API keys. Add your keys in config/api_keys.php'
    ];
}

/**
 * Perform Vision Analysis using Gemma 3 27B via Google AI Studio
 *
 * @param string $imageData Base64 encoded image data (can include data URI prefix)
 * @param int $timeout Request timeout in seconds
 * @return array ['success' => bool, 'analysis' => string, 'error' => string|null]
 */
function performVisionAnalysis($imageData, $timeout = 25)
{
    global $geminiKeys; // Using geminiKeys variable for Google API keys

    // Detect MIME type from data URI if present (e.g., "data:image/png;base64,...")
    $mimeType = 'image/jpeg'; // Default fallback

    if (strpos($imageData, 'data:') === 0) {
        // Extract MIME type from data URI
        if (preg_match('/^data:([^;]+);base64,/', $imageData, $matches)) {
            $mimeType = $matches[1];
            error_log("[Vanta Debug] Detected MIME type from data URI: $mimeType");
        }
    }

    // Clean base64 string - remove data URI prefix if present
    if (strpos($imageData, 'base64,') !== false) {
        $imageData = substr($imageData, strpos($imageData, 'base64,') + 7);
    }

    // Build URL with API key (Google AI Studio format)
    $apiKey = $geminiKeys[0] ?? '';
    if (empty($apiKey) || strpos($apiKey, 'YOUR_') !== false) {
        return [
            'success' => false,
            'analysis' => '',
            'error' => 'Google API key not configured'
        ];
    }

    $url = GEMMA_API_ENDPOINT . '?key=' . $apiKey;

    // Prepare payload for Gemma 3 27B
    $payload = [
        'contents' => [
            [
                'parts' => [
                    ['text' => 'Analyze this image in detail. Describe key elements, text, objects, and context. Be thorough but concise.'],
                    [
                        'inline_data' => [
                            'mime_type' => $mimeType,
                            'data' => $imageData
                        ]
                    ]
                ]
            ]
        ],
        'generationConfig' => [
            'temperature' => 0.1,
            'maxOutputTokens' => 1024
        ]
    ];

    // Make API request
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json'
        ],
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    // Handle cURL errors
    if ($curlError) {
        return [
            'success' => false,
            'analysis' => '',
            'error' => 'Connection error: ' . $curlError
        ];
    }

    // Parse response
    $data = json_decode($response, true);

    // Check for API errors
    if ($httpCode !== 200) {
        $errorMsg = $data['error']['message'] ?? "HTTP $httpCode error";
        return [
            'success' => false,
            'analysis' => '',
            'error' => $errorMsg
        ];
    }

    // Extract analysis from Gemma response
    $analysisText = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';

    if (empty($analysisText)) {
        return [
            'success' => false,
            'analysis' => '',
            'error' => 'Empty analysis received from vision model'
        ];
    }

    return [
        'success' => true,
        'analysis' => $analysisText,
        'error' => null
    ];
}

?>
