<?php
/**
 * GROQ TTS Handler for Vanta AI
 * Uses Groq's OpenAI-compatible Audio Speech API
 * Compatible with InfinityFree hosting
 */

include __DIR__ . '/groq_keys.php';

/**
 * Fetch TTS audio from Groq API
 * 
 * @param string $text The text to convert to speech
 * @param array $keys Array of API keys to try
 * @return string|null Base64-encoded audio or null on failure
 */
function fetchTTSFromGroq($text, $keys) {
    if (empty($text) || empty($keys)) {
        error_log("GROQ TTS: Empty text or keys provided");
        return null;
    }

    // Correct Groq TTS endpoint
    $endpoint = "https://api.groq.com/openai/v1/audio/speech";
    
    // Model and voice configuration for canopylabs/orpheus-v1-english
    // NOTE: orpheus model currently only supports WAV format
    $model = "canopylabs/orpheus-v1-english";
    $voice = "troy";

    // Prepare the payload according to Groq API specification
    $payload = [
        'model' => $model,
        'input' => $text,
        'voice' => $voice,
        'response_format' => 'wav'  // orpheus model requires WAV format
    ];

    // Try each key until one succeeds
    foreach ($keys as $key) {
        $key = trim($key);
        if (empty($key)) continue;

        $ch = curl_init($endpoint);
        
        // Configure cURL for InfinityFree compatibility
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $key,
                'Content-Type: application/json',
                'Accept: audio/wav'
            ],
            CURLOPT_TIMEOUT => 60,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        $curlError = curl_error($ch);
        
        curl_close($ch);

        // Success case
        if ($httpCode === 200 && !empty($response)) {
            // Verify we got audio data, not an error response
            // Accept both audio/wav and audio/mpeg content types
            if ($contentType && (strpos($contentType, 'audio') !== false)) {
                $audioBase64 = base64_encode($response);
                error_log("GROQ TTS: Successfully generated audio using key ending in " . substr($key, -4));
                return $audioBase64;
            } else {
                // Response might be JSON error even with 200 status
                $data = json_decode($response, true);
                if (isset($data['error'])) {
                    error_log("GROQ TTS API Error: " . $data['error']['message']);
                    continue; // Try next key
                }
            }
        }
        
        // Log failure for debugging
        if ($httpCode !== 200) {
            $errorMsg = "GROQ TTS: HTTP $httpCode";
            if (!empty($response)) {
                $errorData = json_decode($response, true);
                if (isset($errorData['error'])) {
                    $errorMsg .= " - " . $errorData['error']['message'];
                }
            }
            if (!empty($curlError)) {
                $errorMsg .= " (cURL: $curlError)";
            }
            error_log($errorMsg);
        }
    }

    error_log("GROQ TTS: All keys failed");
    return null;
}

/**
 * Alternative TTS using direct cURL with streaming support
 * More reliable for long texts on shared hosting
 * 
 * @param string $text The text to convert to speech
 * @param string $apiKey The API key to use
 * @return string|null Base64-encoded audio or null on failure
 */
function fetchTTSStream($text, $apiKey) {
    if (empty($text) || empty($apiKey)) {
        return null;
    }

    $endpoint = "https://api.groq.com/openai/v1/audio/speech";
    
    $payload = json_encode([
        'model' => 'canopylabs/orpheus-v1-english',
        'input' => $text,
        'voice' => 'troy',
        'response_format' => 'wav'  // orpheus model requires WAV format
    ]);

    $ch = curl_init($endpoint);
    
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . trim($apiKey),
            'Content-Type: application/json',
            'Accept: audio/wav'
        ],
        CURLOPT_TIMEOUT => 90,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    $curlError = curl_error($ch);
    
    curl_close($ch);

    if ($httpCode === 200 && !empty($response)) {
        // Verify audio content type or WAV file signature
        // WAV files start with "RIFF" header
        if (strpos($contentType, 'audio') !== false || 
            strpos($response, 'RIFF') === 0 ||
            strpos($response, 'ID3') === 0 || 
            strpos($response, "\xFF\xFB") === 0 ||
            strpos($response, "\xFF\xFA") === 0) {
            return base64_encode($response);
        }
    }

    error_log("GROQ TTS Stream Error: HTTP $httpCode, Type: $contentType, cURL: $curlError");
    return null;
}

/**
 * Validate and sanitize text before sending to TTS
 * 
 * @param string $text The input text
 * @return string Sanitized text
 */
function sanitizeTTSInput($text) {
    // Remove thinking tags if present
    $text = preg_replace('/<thinking>[\s\S]*?<\/thinking>/', '', $text);
    
    // Remove extra whitespace
    $text = preg_replace('/\s+/', ' ', $text);
    
    // Trim
    $text = trim($text);
    
    // Limit length for InfinityFree timeout prevention
    // Groq's orpheus model has reasonable limits, but we should be safe
    $maxLength = 4000;
    if (strlen($text) > $maxLength) {
        $text = substr($text, 0, $maxLength);
        // Try to cut at a sentence boundary
        $lastPeriod = strrpos($text, '.');
        $lastQuestion = strrpos($text, '?');
        $lastExclaim = strrpos($text, '!');
        $cutPoint = max($lastPeriod, $lastQuestion, $lastExclaim);
        if ($cutPoint > 100) { // Only cut at sentence if it's not too early
            $text = substr($text, 0, $cutPoint + 1);
        }
    }
    
    return $text;
}

/**
 * Check API connectivity (useful for debugging)
 * 
 * @param string $apiKey The API key to test
 * @return array Status information
 */
function checkGroqConnectivity($apiKey) {
    $testEndpoint = "https://api.groq.com/openai/v1/models";
    
    $ch = curl_init($testEndpoint);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . trim($apiKey),
            'Content-Type: application/json'
        ],
        CURLOPT_TIMEOUT => 10,
        CURLOPT_CONNECTTIMEOUT => 5,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    return [
        'success' => $httpCode === 200,
        'http_code' => $httpCode,
        'error' => $curlError,
        'response' => json_decode($response, true)
    ];
}
?>
