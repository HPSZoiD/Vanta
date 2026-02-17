<?php
/**
 * Vanta Search API - Conversation History Search Endpoint
 * 
 * Provides full-text search across user's conversation history
 * with real-time results and highlighting.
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

// Get input
$input = json_decode(file_get_contents('php://input'), true);
$query = trim($input['query'] ?? '');
$limit = min((int)($input['limit'] ?? 10), 50); // Max 50 results

if (empty($query) || strlen($query) < 2) {
    echo json_encode(['results' => [], 'count' => 0]);
    exit;
}

$user = $_SESSION['vanta_user'];
$clean_user = preg_replace('/[^a-zA-Z0-9_-]/', '', $user);
$userDir = __DIR__ . "/data/users/$clean_user";

if (!is_dir($userDir)) {
    echo json_encode(['results' => [], 'count' => 0]);
    exit;
}

// Get all thread files
$threadFiles = glob($userDir . '/*.json');
$results = [];
$queryLower = strtolower($query);

foreach ($threadFiles as $threadFile) {
    $threadData = json_decode(file_get_contents($threadFile), true);
    if (!$threadData || empty($threadData['messages'])) {
        continue;
    }
    
    $threadId = basename($threadFile, '.json');
    $threadTitle = $threadData['title'] ?? 'Untitled Conversation';
    $messages = $threadData['messages'];
    
    // Check if thread title matches the query
    $titleLower = strtolower($threadTitle);
    $titleMatch = strpos($titleLower, $queryLower) !== false;
    
    // Search through messages
    foreach ($messages as $index => $msg) {
        $content = $msg['content'] ?? '';
        $contentLower = strtolower($content);
        
        $contentMatch = strpos($contentLower, $queryLower) !== false;
        
        if ($contentMatch || ($titleMatch && $index === 0)) {
            // For title matches, show first message content as snippet
            if ($titleMatch && !$contentMatch) {
                $snippet = substr($content, 0, 120);
                if (strlen($content) > 120) {
                    $snippet .= '...';
                }
                // Highlight the match in title context
                $snippet = htmlspecialchars($snippet);
            } else {
                // Find context around the match
                $matchPos = strpos($contentLower, $queryLower);
                $start = max(0, $matchPos - 60);
                $end = min(strlen($content), $matchPos + strlen($query) + 60);
                $snippet = substr($content, $start, $end - $start);
                
                // Add ellipsis if truncated
                if ($start > 0) {
                    $snippet = '...' . $snippet;
                }
                if ($end < strlen($content)) {
                    $snippet .= '...';
                }
                
                // Highlight the match
                $snippet = preg_replace(
                    '/(' . preg_quote($query, '/') . ')/i',
                    '<mark>$1</mark>',
                    htmlspecialchars($snippet)
                );
            }
            
            $results[] = [
                'thread_id' => $threadId,
                'thread_title' => $threadTitle,
                'message_index' => $index,
                'role' => $msg['role'],
                'snippet' => $snippet,
                'timestamp' => $msg['timestamp'] ?? null
            ];
            
            // Limit results per thread
            if (count($results) >= $limit) {
                break 2;
            }
        }
    }
}

// Sort by timestamp (newest first)
usort($results, function($a, $b) {
    return ($b['timestamp'] ?? 0) - ($a['timestamp'] ?? 0);
});

// Limit final results
$results = array_slice($results, 0, $limit);

echo json_encode([
    'success' => true,
    'query' => $query,
    'count' => count($results),
    'results' => $results
]);
exit;
