<?php
/**
 * Vanta Status API
 * Returns system capabilities and status
 */

session_set_cookie_params(0, '/');
session_name('VANTA_SESSION');
session_start();

header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');

// Include utilities
require_once __DIR__ . '/config/api_utils.php';

$response = [
    'status' => 'online',
    'version' => '2.1',
    'capabilities' => getSearchCapabilities(),
    'modes' => [
        'chat' => [
            'available' => true,
            'model' => 'llama-3.1-8b-instant'
        ],
        'coding' => [
            'available' => true,
            'model' => 'gpt-oss-120b'
        ],
        'thinking' => [
            'available' => true,
            'model' => 'llama-3.3-70b-versatile'
        ]
    ],
    'search_modes' => [
        'none' => ['available' => true, 'description' => 'Standard chat without web search'],
        'search' => ['available' => isTavilyConfigured(), 'description' => 'Quick web search with advanced depth'],
        'research' => ['available' => isTavilyConfigured(), 'description' => 'Deep multi-step research analysis']
    ]
];

echo json_encode($response, JSON_PRETTY_PRINT);
?>
