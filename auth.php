<?php
// auth.php (Formerly api/login.php)
// Moved to root to avoid hosting directory permission issues.

session_set_cookie_params(0, '/');
session_name('VANTA_SESSION');
session_start();

header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);
$username = $data['username'] ?? '';
$password = $data['password'] ?? '';

// Load credentials
// Note: Adjusted path since we are now in root
$config = require __DIR__ . '/config/credentials.php';
$valid_users = $config['users'];

// Validate
if (isset($valid_users[$username]) && $valid_users[$username] === $password) {
    $_SESSION['vanta_user'] = $username;
    echo json_encode(['success' => true]);
} else {
    // Return 200 OK with success:false to avoid 403 pages
    echo json_encode(['success' => false, 'message' => 'Invalid credentials']);
}
?>