<?php
// threads_api.php
session_set_cookie_params(0, '/');
session_name('VANTA_SESSION');
session_start();

header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');

if (!isset($_SESSION['vanta_user'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user = $_SESSION['vanta_user'];
// Safe user directory
$clean_user = preg_replace('/[^a-zA-Z0-9_-]/', '', $user);
$userDir = __DIR__ . "/data/users/$clean_user";

if (!is_dir($userDir)) {
    mkdir($userDir, 0755, true);
    // Protect user dir just in case
    file_put_contents("$userDir/index.php", "<?php header('HTTP/1.0 403 Forbidden'); ?>");
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

switch ($action) {
    case 'list':
        $files = glob("$userDir/*.json");
        $threads = [];
        foreach ($files as $file) {
            $data = json_decode(file_get_contents($file), true);
            $threads[] = [
                'id' => basename($file, '.json'),
                'title' => $data['title'] ?? 'New Thread',
                'updated' => filemtime($file)
            ];
        }
        // Sort by updated desc
        usort($threads, function ($a, $b) {
            return $b['updated'] - $a['updated'];
        });
        echo json_encode(['threads' => $threads]);
        break;

    case 'create':
        $id = time() . '_' . rand(1000, 9999);
        $file = "$userDir/$id.json";
        $initialData = [
            'id' => $id,
            'title' => 'New Thread',
            'created' => time(),
            'messages' => []
        ];
        file_put_contents($file, json_encode($initialData));
        echo json_encode(['success' => true, 'id' => $id, 'thread' => $initialData]);
        break;

    case 'delete':
        $id = preg_replace('/[^a-zA-Z0-9_]/', '', $input['id'] ?? '');
        $file = "$userDir/$id.json";
        if (file_exists($file)) {
            unlink($file);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['error' => 'Not found']);
        }
        break;

    case 'get':
        $id = preg_replace('/[^a-zA-Z0-9_]/', '', $input['id'] ?? '');
        $file = "$userDir/$id.json";
        if (file_exists($file)) {
            $data = json_decode(file_get_contents($file), true);
            echo json_encode(['success' => true, 'thread' => $data]);
        } else {
            echo json_encode(['error' => 'Not found']);
        }
        break;

    default:
        echo json_encode(['error' => 'Invalid action']);
}
?>