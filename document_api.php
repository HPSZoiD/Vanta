<?php
// document_api.php
// Document upload and text extraction API

session_set_cookie_params(0, '/');
session_name('VANTA_SESSION');
session_start();

header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');
header('X-Robots-Tag: noindex');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Methods: POST');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

if (!isset($_SESSION['vanta_user'])) {
    echo json_encode(['error' => 'Session expired. Please log in again.']);
    exit;
}

$user = $_SESSION['vanta_user'];
$clean_user = preg_replace('/[^a-zA-Z0-9_-]/', '', $user);
$userDir = __DIR__ . "/data/users/$clean_user";
$documentsDir = $userDir . "/documents";

if (!is_dir($userDir)) {
    mkdir($userDir, 0755, true);
}
if (!is_dir($documentsDir)) {
    mkdir($documentsDir, 0755, true);
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? $_POST['action'] ?? '';

try {
    if ($action === 'upload') {
        $uploadedFile = $_FILES['document'] ?? null;

        if (!$uploadedFile || $uploadedFile['error'] !== UPLOAD_ERR_OK) {
            $errorMsg = $uploadedFile ? upload_error_message($uploadedFile['error']) : 'No file uploaded';
            echo json_encode(['error' => 'Upload failed: ' . $errorMsg]);
            exit;
        }

        $fileName = basename($uploadedFile['name']);
        $fileSize = $uploadedFile['size'];
        $tmpPath = $uploadedFile['tmp_name'];
        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        $maxSize = 10 * 1024 * 1024;
        if ($fileSize > $maxSize) {
            echo json_encode(['error' => 'File too large. Maximum size is 10MB.']);
            exit;
        }

        $allowedTypes = ['pdf', 'png', 'jpg', 'jpeg'];
        if (!in_array($extension, $allowedTypes)) {
            echo json_encode(['error' => 'Invalid file type. Allowed: PDF, PNG, JPG, JPEG']);
            exit;
        }

        $safeFileName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $fileName);
        $uniqueName = uniqid() . '_' . $safeFileName;
        $destPath = $documentsDir . '/' . $uniqueName;

        if (!move_uploaded_file($tmpPath, $destPath)) {
            echo json_encode(['error' => 'Failed to save file.']);
            exit;
        }

        $docId = uniqid('doc_');
        $documentData = [
            'id' => $docId,
            'name' => $fileName,
            'path' => $uniqueName,
            'type' => $extension,
            'size' => $fileSize,
            'created' => time(),
            'extracted_text' => null,
            'status' => 'pending'
        ];

        $metaFile = $documentsDir . '/' . $uniqueName . '.json';
        file_put_contents($metaFile, json_encode($documentData, JSON_PRETTY_PRINT));

        echo json_encode([
            'success' => true,
            'document' => [
                'id' => $docId,
                'name' => $fileName,
                'type' => $extension,
                'size' => format_file_size($fileSize),
                'path' => $uniqueName,
                'url' => "document_api.php?action=serve&document_id=$docId"
            ]
        ]);
        exit;
    }



    if ($action === 'list') {
        $documents = [];

        if (is_dir($documentsDir)) {
            $files = glob($documentsDir . '/*.json');
            foreach ($files as $metaFile) {
                $data = json_decode(file_get_contents($metaFile), true);
                if ($data && isset($data['id'])) {
                    $documents[] = [
                        'id' => $data['id'],
                        'name' => $data['name'],
                        'type' => $data['type'],
                        'size' => format_file_size($data['size']),
                        'status' => $data['status'],
                        'created' => date('M j, Y', $data['created']),
                        'path' => $data['path'],
                        'url' => "document_api.php?action=serve&document_id=" . $data['id']
                    ];
                }
            }
        }

        usort($documents, function ($a, $b) {
            return $b['created'] <=> $a['created'];
        });

        echo json_encode(['documents' => $documents]);
        exit;
    }

    if ($action === 'delete') {
        $docId = $input['document_id'] ?? '';

        if (empty($docId)) {
            echo json_encode(['error' => 'Document ID required']);
            exit;
        }

        $documents = glob($documentsDir . '/*.json');
        foreach ($documents as $metaFile) {
            $data = json_decode(file_get_contents($metaFile), true);
            if ($data && isset($data['id']) && $data['id'] === $docId) {
                $docPath = $documentsDir . '/' . $data['path'];
                if (file_exists($docPath)) {
                    unlink($docPath);
                }
                unlink($metaFile);
                echo json_encode(['success' => true]);
                exit;
            }
        }

        echo json_encode(['error' => 'Document not found']);
        exit;
    }

    if ($action === 'serve') {
        // GET request usually doesn't have JSON body, so check $_GET
        $docId = $_GET['document_id'] ?? $input['document_id'] ?? '';

        if (empty($docId)) {
            header("HTTP/1.1 400 Bad Request");
            exit;
        }

        $documents = glob($documentsDir . '/*.json');
        foreach ($documents as $metaFile) {
            $data = json_decode(file_get_contents($metaFile), true);
            if ($data && isset($data['id']) && $data['id'] === $docId) {
                $file = $documentsDir . '/' . $data['path'];

                if (file_exists($file)) {
                    // Serve file
                    // 1. Aggressively clean ALL output buffers to remove any text/warnings
                    while (ob_get_level()) {
                        ob_end_clean();
                    }

                    // 2. Disable Apache GZIP compression for this binary file
                    if (function_exists('apache_setenv')) {
                        apache_setenv('no-gzip', '1');
                    }
                    ini_set('zlib.output_compression', '0');

                    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                    $mime = 'application/octet-stream';

                    if ($ext === 'pdf')
                        $mime = 'application/pdf';
                    elseif ($ext === 'png')
                        $mime = 'image/png';
                    elseif ($ext === 'jpg' || $ext === 'jpeg')
                        $mime = 'image/jpeg';
                    elseif (function_exists('mime_content_type')) {
                        $mime = mime_content_type($file);
                    }

                    header('Content-Type: ' . $mime);
                    header('Content-Length: ' . filesize($file));
                    header('Content-Disposition: inline; filename="' . basename($data['name']) . '"');
                    header('Cache-Control: private, max-age=0, must-revalidate');
                    header('Pragma: public');
                    header('Content-Transfer-Encoding: binary');
                    readfile($file);
                    exit;
                }
            }
        }

        header("HTTP/1.1 404 Not Found");
        exit;
    }

    echo json_encode(['error' => 'Invalid action']);

} catch (Throwable $e) {
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}



function upload_error_message($errorCode)
{
    $errors = [
        UPLOAD_ERR_INI_SIZE => 'File exceeds server limit',
        UPLOAD_ERR_FORM_SIZE => 'File exceeds form limit',
        UPLOAD_ERR_PARTIAL => 'Upload was interrupted',
        UPLOAD_ERR_NO_FILE => 'No file was uploaded',
        UPLOAD_ERR_NO_TMP_DIR => 'Server configuration error',
        UPLOAD_ERR_CANT_WRITE => 'Cannot write to server',
        UPLOAD_ERR_EXTENSION => 'Upload blocked by extension'
    ];
    return $errors[$errorCode] ?? 'Unknown upload error';
}

function format_file_size($bytes)
{
    if ($bytes < 1024)
        return $bytes . ' B';
    if ($bytes < 1024 * 1024)
        return round($bytes / 1024, 1) . ' KB';
    return round($bytes / (1024 * 1024), 1) . ' MB';
}