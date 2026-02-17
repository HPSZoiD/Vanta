<?php
/**
 * Vanta Export API - Conversation Export Endpoint
 * 
 * Supports exporting conversations in multiple formats:
 * - Markdown (.md)
 * - HTML (.html)
 * - JSON (.json)
 * - PDF (via HTML conversion)
 */

session_set_cookie_params(0, '/');
session_name('VANTA_SESSION');
session_start();

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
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
$threadId = $input['thread_id'] ?? null;
$format = strtolower($input['format'] ?? 'markdown');

if (empty($threadId)) {
    echo json_encode(['error' => 'Thread ID is required.']);
    exit;
}

$user = $_SESSION['vanta_user'];
$clean_user = preg_replace('/[^a-zA-Z0-9_-]/', '', $user);
$clean_id = preg_replace('/[^a-zA-Z0-9_]/', '', $threadId);
$threadFile = __DIR__ . "/data/users/$clean_user/$clean_id.json";

if (!file_exists($threadFile)) {
    echo json_encode(['error' => 'Thread not found.']);
    exit;
}

$threadData = json_decode(file_get_contents($threadFile), true);
if (!$threadData) {
    echo json_encode(['error' => 'Failed to read thread data.']);
    exit;
}

$messages = $threadData['messages'] ?? [];
$title = $threadData['title'] ?? 'Vanta Conversation';
$exportedAt = date('Y-m-d H:i:s');

switch ($format) {
    case 'json':
        exportJSON($threadData, $title);
        break;
    case 'html':
        exportHTML($messages, $title, $exportedAt);
        break;
    case 'pdf':
        // PDF export uses HTML as base
        exportPDF($messages, $title, $exportedAt);
        break;
    case 'markdown':
    default:
        exportMarkdown($messages, $title, $exportedAt);
        break;
}

/**
 * Export conversation as Markdown
 */
function exportMarkdown($messages, $title, $exportedAt) {
    $content = "# $title\n\n";
    $content .= "*Exported from Vanta on $exportedAt*\n\n";
    $content .= "---\n\n";
    
    foreach ($messages as $msg) {
        $role = $msg['role'] === 'user' ? '**You**' : '**Vanta**';
        $timestamp = isset($msg['timestamp']) ? date('Y-m-d H:i', $msg['timestamp']) : '';
        $msgContent = $msg['content'] ?? '';
        
        // Clean up content for markdown
        $msgContent = preg_replace('/<thinking>[\s\S]*?<\/thinking>/', '', $msgContent);
        $msgContent = preg_replace('/<answer>([\s\S]*?)<\/answer>/', '$1', $msgContent);
        $msgContent = trim($msgContent);
        
        $content .= "## $role";
        if ($timestamp) {
            $content .= " *($timestamp)*";
        }
        $content .= "\n\n$msgContent\n\n---\n\n";
    }
    
    header('Content-Type: text/markdown');
    header('Content-Disposition: attachment; filename="' . sanitizeFilename($title) . '.md"');
    echo $content;
    exit;
}

/**
 * Export conversation as HTML
 */
function exportHTML($messages, $title, $exportedAt) {
    $html = '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>' . htmlspecialchars($title) . ' - Vanta Export</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #0a0a0a;
            color: #e8e8e8;
            line-height: 1.7;
            padding: 40px 20px;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
        }
        .header {
            text-align: center;
            margin-bottom: 40px;
            padding-bottom: 30px;
            border-bottom: 1px solid #252525;
        }
        .header h1 {
            font-size: 28px;
            margin-bottom: 10px;
            color: #d4a574;
        }
        .header .meta {
            color: #888;
            font-size: 14px;
        }
        .message {
            margin-bottom: 30px;
            padding: 20px;
            background: #141414;
            border-radius: 12px;
            border: 1px solid #252525;
        }
        .message.user {
            background: #1a1a1a;
        }
        .message-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #252525;
        }
        .message-author {
            font-weight: 600;
            color: #d4a574;
        }
        .message.user .message-author {
            color: #888;
        }
        .message-time {
            font-size: 12px;
            color: #555;
        }
        .message-content {
            white-space: pre-wrap;
            word-wrap: break-word;
        }
        .message-content code {
            background: #1a1a1a;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: "JetBrains Mono", monospace;
            font-size: 0.9em;
        }
        .message-content pre {
            background: #0a0a0a;
            padding: 15px;
            border-radius: 8px;
            overflow-x: auto;
            margin: 15px 0;
        }
        .message-content pre code {
            background: none;
            padding: 0;
        }
        .footer {
            text-align: center;
            margin-top: 40px;
            padding-top: 30px;
            border-top: 1px solid #252525;
            color: #555;
            font-size: 12px;
        }
        @media print {
            body { background: white; color: black; }
            .message { background: #f5f5f5; border: 1px solid #ddd; }
            .message.user { background: #fff; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>' . htmlspecialchars($title) . '</h1>
            <div class="meta">Exported from Vanta on ' . $exportedAt . '</div>
        </div>
        <div class="messages">';
    
    foreach ($messages as $msg) {
        $role = $msg['role'] === 'user' ? 'user' : 'assistant';
        $author = $msg['role'] === 'user' ? 'You' : 'Vanta';
        $timestamp = isset($msg['timestamp']) ? date('Y-m-d H:i', $msg['timestamp']) : '';
        $content = $msg['content'] ?? '';
        
        // Clean up content
        $content = preg_replace('/<thinking>[\s\S]*?<\/thinking>/', '', $content);
        $content = preg_replace('/<answer>([\s\S]*?)<\/answer>/', '$1', $content);
        $content = htmlspecialchars(trim($content));
        
        // Convert newlines to <br> for HTML
        $content = nl2br($content);
        
        $html .= '
            <div class="message ' . $role . '">
                <div class="message-header">
                    <span class="message-author">' . $author . '</span>
                    <span class="message-time">' . $timestamp . '</span>
                </div>
                <div class="message-content">' . $content . '</div>
            </div>';
    }
    
    $html .= '
        </div>
        <div class="footer">
            Exported from Vanta by HPS Labs
        </div>
    </div>
</body>
</html>';
    
    header('Content-Type: text/html');
    header('Content-Disposition: attachment; filename="' . sanitizeFilename($title) . '.html"');
    echo $html;
    exit;
}

/**
 * Export conversation as JSON
 */
function exportJSON($threadData, $title) {
    $export = [
        'title' => $title,
        'exported_at' => date('c'),
        'application' => 'Vanta by HPS Labs',
        'version' => '2.0',
        'data' => $threadData
    ];
    
    header('Content-Type: application/json');
    header('Content-Disposition: attachment; filename="' . sanitizeFilename($title) . '.json"');
    echo json_encode($export, JSON_PRETTY_PRINT);
    exit;
}

/**
 * Export conversation as PDF (uses HTML as base with print-optimized styles)
 * Returns HTML with special PDF-optimized CSS that looks great when printed/saved as PDF
 */
function exportPDF($messages, $title, $exportedAt) {
    $html = '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>' . htmlspecialchars($title) . ' - Vanta Export</title>
    <style>
        @page {
            size: A4;
            margin: 20mm;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #ffffff;
            color: #333333;
            line-height: 1.7;
            padding: 20px;
            max-width: 210mm;
            margin: 0 auto;
        }
        .container {
            max-width: 100%;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #d4a574;
            page-break-after: avoid;
        }
        .header h1 {
            font-size: 24px;
            margin-bottom: 8px;
            color: #1a1a1a;
            font-weight: 600;
        }
        .header .meta {
            color: #666666;
            font-size: 12px;
        }
        .message {
            margin-bottom: 20px;
            padding: 15px;
            background: #f9f9f9;
            border-radius: 8px;
            border-left: 3px solid #d4a574;
            page-break-inside: avoid;
        }
        .message.user {
            background: #f0f0f0;
            border-left-color: #666666;
        }
        .message-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            padding-bottom: 8px;
            border-bottom: 1px solid #e0e0e0;
        }
        .message-author {
            font-weight: 600;
            color: #d4a574;
            font-size: 14px;
        }
        .message.user .message-author {
            color: #666666;
        }
        .message-time {
            font-size: 11px;
            color: #999999;
        }
        .message-content {
            white-space: pre-wrap;
            word-wrap: break-word;
            font-size: 13px;
            line-height: 1.6;
            color: #333333;
        }
        .message-content code {
            background: #f0f0f0;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: "JetBrains Mono", monospace;
            font-size: 0.9em;
            color: #d4a574;
        }
        .message-content pre {
            background: #f5f5f5;
            padding: 12px;
            border-radius: 6px;
            overflow-x: auto;
            margin: 10px 0;
            border: 1px solid #e0e0e0;
        }
        .message-content pre code {
            background: none;
            padding: 0;
            color: #333333;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e0e0e0;
            color: #999999;
            font-size: 11px;
            page-break-before: avoid;
        }
        @media print {
            body { 
                background: white !important; 
                color: black !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .message { 
                background: #f9f9f9 !important;
                border: 1px solid #e0e0e0 !important;
                box-shadow: none !important;
            }
            .message.user { 
                background: #f0f0f0 !important; 
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>' . htmlspecialchars($title) . '</h1>
            <div class="meta">Exported from Vanta on ' . $exportedAt . '</div>
        </div>
        <div class="messages">';
    
    foreach ($messages as $msg) {
        $role = $msg['role'] === 'user' ? 'user' : 'assistant';
        $author = $msg['role'] === 'user' ? 'You' : 'Vanta';
        $timestamp = isset($msg['timestamp']) ? date('Y-m-d H:i', $msg['timestamp']) : '';
        $content = $msg['content'] ?? '';
        
        // Clean up content
        $content = preg_replace('/<thinking>[\s\S]*?<\/thinking>/', '', $content);
        $content = preg_replace('/<answer>([\s\S]*?)<\/answer>/', '$1', $content);
        $content = htmlspecialchars(trim($content));
        
        // Convert newlines to <br> for HTML
        $content = nl2br($content);
        
        $html .= '
            <div class="message ' . $role . '">
                <div class="message-header">
                    <span class="message-author">' . $author . '</span>
                    <span class="message-time">' . $timestamp . '</span>
                </div>
                <div class="message-content">' . $content . '</div>
            </div>';
    }
    
    $html .= '
        </div>
        <div class="footer">
            Exported from Vanta by HPS Labs
        </div>
    </div>
</body>
</html>';
    
    header('Content-Type: text/html');
    header('Content-Disposition: attachment; filename="' . sanitizeFilename($title) . '.pdf.html"');
    echo $html;
    exit;
}

/**
 * Sanitize filename for safe download
 */
function sanitizeFilename($filename) {
    // Remove any character that isn't alphanumeric, space, dash, or underscore
    $filename = preg_replace('/[^a-zA-Z0-9\s-_]/', '', $filename);
    // Replace spaces with underscores
    $filename = str_replace(' ', '_', $filename);
    // Limit length
    $filename = substr($filename, 0, 50);
    return $filename ?: 'vanta_conversation';
}
