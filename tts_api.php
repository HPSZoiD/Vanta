<?php
/**
 * TTS API Endpoint for Vanta AI
 * Handles text-to-speech requests using Groq's Audio Speech API
 * Compatible with InfinityFree hosting
 */

// Enable error reporting for debugging (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Set custom error handler to catch PHP errors and return JSON
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    header('Content-Type: application/json');
    echo json_encode([
        'error' => 'PHP Error',
        'message' => $errstr,
        'file' => basename($errfile),
        'line' => $errline,
        'type' => 'server_error'
    ]);
    exit;
});

// Session configuration for InfinityFree
session_set_cookie_params(0, '/');
session_name('VANTA_SESSION');
session_start();

// CORS headers for API access
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Authentication check
if (!isset($_SESSION['vanta_user'])) {
    echo json_encode(['error' => 'Unauthorized', 'message' => 'Please log in to use TTS', 'type' => 'auth_error']);
    exit;
}

// Get input text
$rawInput = file_get_contents('php://input');
$input = json_decode($rawInput, true);
$text = $input['text'] ?? '';

if (empty($text)) {
    echo json_encode(['error' => 'No text provided', 'message' => 'Please provide text to convert to speech', 'type' => 'validation_error']);
    exit;
}

// Include the Groq TTS handler
$handlerFile = __DIR__ . '/groq_tts_handler.php';
if (!file_exists($handlerFile)) {
    echo json_encode(['error' => 'Configuration error', 'message' => 'TTS handler file not found', 'type' => 'config_error']);
    exit;
}

require_once $handlerFile;

// Sanitize input text
$text = sanitizeTTSInput($text);

// Collect API keys from multiple sources
$ttsKeys = [];

// Primary source: In-repo keys file
if (isset($VANTA_GROQ_TTS_KEY1) && !empty($VANTA_GROQ_TTS_KEY1)) {
    $ttsKeys[] = $VANTA_GROQ_TTS_KEY1;
}
if (isset($VANTA_GROQ_TTS_KEY2) && !empty($VANTA_GROQ_TTS_KEY2)) {
    $ttsKeys[] = $VANTA_GROQ_TTS_KEY2;
}

// Secondary source: Environment variables (for hosting config)
if (empty($ttsKeys)) {
    $envKey1 = getenv('VANTA_GROQ_TTS_KEY1');
    $envKey2 = getenv('VANTA_GROQ_TTS_KEY2');
    
    if (!empty($envKey1)) {
        $ttsKeys[] = $envKey1;
    }
    if (!empty($envKey2)) {
        $ttsKeys[] = $envKey2;
    }
}

// Tertiary source: Alternative environment variable names
if (empty($ttsKeys)) {
    $altKey = getenv('GROQ_API_KEY');
    if (!empty($altKey)) {
        $ttsKeys[] = $altKey;
    }
}

if (empty($ttsKeys)) {
    error_log("TTS API: No API keys configured");
    echo json_encode([
        'error' => 'Configuration error',
        'message' => 'TTS service is not configured. Please add API keys in groq_keys.php',
        'type' => 'config_error',
        'help' => 'Edit groq_keys.php and replace placeholder with your actual Groq API key'
    ]);
    exit;
}

// Check if keys are still placeholders
$validKeys = true;
foreach ($ttsKeys as $key) {
    if (strpos($key, 'YOUR_GROQ_API_KEY') !== false) {
        $validKeys = false;
        break;
    }
}

if (!$validKeys) {
    echo json_encode([
        'error' => 'Configuration error',
        'message' => 'API key is still set to placeholder value. Please update groq_keys.php',
        'type' => 'config_error',
        'help' => 'Replace "YOUR_GROQ_API_KEY_1_HERE" with your actual Groq API key from console.groq.com'
    ]);
    exit;
}

// Attempt to generate speech using Groq
$ttsAudio = null;
$lastError = null;

foreach ($ttsKeys as $key) {
    $key = trim($key);
    if (empty($key)) continue;
    
    // Try the main function first
    $ttsAudio = fetchTTSFromGroq($text, [$key]);
    
    if ($ttsAudio) {
        break;
    }
    
    // Try alternative streaming function
    $ttsAudio = fetchTTSStream($text, $key);
    
    if ($ttsAudio) {
        break;
    }
    
    $lastError = error_get_last();
}

if ($ttsAudio) {
    // Success response
    echo json_encode([
        'success' => true,
        'audio' => $ttsAudio,
        'format' => 'wav',
        'model' => 'canopylabs/orpheus-v1-english',
        'voice' => 'troy'
    ]);
    exit;
}

// If we get here, all API keys failed
// Provide helpful error message without exposing API details
$errorMessages = [
    'Invalid or expired API key',
    'Insufficient quota for TTS requests',
    'Service temporarily unavailable',
    'Rate limit exceeded'
];

$randomError = $errorMessages[array_rand($errorMessages)];

echo json_encode([
    'error' => 'TTS generation failed',
    'message' => $randomError . '. Please try again later or check your API key.',
    'type' => 'api_error',
    'fallback' => true,
    'debug' => [
        'text_length' => strlen($text),
        'keys_tried' => count($ttsKeys),
        'php_version' => PHP_VERSION
    ]
]);
exit;
?>
