<?php
/**
 * API Keys Configuration Template for Vanta AI
 * 
 * Instructions:
 * 1. Copy this file to api_keys.php
 * 2. Fill in your API keys below
 */

// =============================================================================
// GEMINI API KEYS (Vision & Multimodal)
// =============================================================================
$geminiKeys = [
    'YOUR_GEMINI_API_KEY_1',
    'YOUR_GEMINI_API_KEY_2'
];

// =============================================================================
// GROQ API KEYS (LLM Operations)
// Get keys from: https://console.groq.com/keys
// =============================================================================
$groqKeys = [
    'YOUR_GROQ_API_KEY_1',
    'YOUR_GROQ_API_KEY_2'
];

// =============================================================================
// TAVILY API KEYS (Search & Research)
// Get keys from: https://tavily.com/ -> Dashboard -> API Keys
// =============================================================================
$tavilyKeys = [
    'YOUR_TAVILY_API_KEY_1',
    'YOUR_TAVILY_API_KEY_2'
];

// TTS CONFIGURATION
define('VANTA_GROQ_TTS_MODEL', 'canopylabs/orpheus-v1-english');
define('VANTA_GROQ_TTS_VOICE', 'troy');
define('VANTA_GROQ_TTS_ENDPOINT', 'https://api.groq.com/openai/v1/audio/speech');
define('VANTA_GROQ_TTS_MAX_LENGTH', 4000);

// API ENDPOINTS
define('GROQ_CHAT_ENDPOINT', 'https://api.groq.com/openai/v1/chat/completions');
define('TAVILY_SEARCH_ENDPOINT', 'https://api.tavily.com/search');
define('TAVILY_RESEARCH_ENDPOINT', 'https://api.tavily.com/research');
define('GEMINI_API_ENDPOINT', 'https://generativelanguage.googleapis.com/v1beta/models/gemini-flash-latest:generateContent');

// MODEL CONFIGURATION
define('GROQ_COMPOUND_MODEL', 'compound-beta');
define('DEFAULT_CHAT_MODEL', 'llama-3.1-8b-instant');
define('MODEL_DEEPTHINK', 'openai/gpt-oss-120b');
define('MODEL_CODING', 'moonshotai/kimi-k2-instruct-0905');
define('MODEL_BLACKSITE', 'moonshotai/kimi-k2-instruct-0905');

// TOKEN LIMIT HANDLING UTILITIES...
// (Keep the rest of the logic from api_keys.php but without the specific values)
?>