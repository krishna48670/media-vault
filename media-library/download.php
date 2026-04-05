<?php
// ============================================================
// download.php — Secure File Download Handler
// ============================================================

define('APP_ROOT', __DIR__);
require_once APP_ROOT . '/config/config.php';
require_once APP_ROOT . '/config/db.php';
require_once APP_ROOT . '/includes/functions.php';

$fileId = (int)($_GET['id'] ?? 0);

if (!$fileId) {
    http_response_code(400);
    exit('Invalid file ID.');
}

$file = Database::fetchOne('SELECT * FROM files WHERE id = ? AND is_active = 1', [$fileId]);

if (!$file) {
    http_response_code(404);
    exit('File not found.');
}

$fullPath = UPLOAD_DIR . $file['file_path'];

if (!file_exists($fullPath)) {
    http_response_code(404);
    exit('File not found on disk.');
}

// Bump download counter
Database::execute('UPDATE files SET download_count = download_count + 1 WHERE id = ?', [$fileId]);

// Serve the file
$isDownload = isset($_GET['download']) || !in_array($file['file_type'], ['video', 'image', 'pdf']);

header('Content-Type: ' . $file['mime_type']);
header('Content-Length: ' . $file['file_size']);

if ($isDownload) {
    $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $file['original_name']);
    header('Content-Disposition: attachment; filename="' . $safeName . '"');
} else {
    header('Content-Disposition: inline; filename="' . $file['original_name'] . '"');
}

header('Cache-Control: public, max-age=86400');
header('X-Content-Type-Options: nosniff');

// Stream the file
$fp = fopen($fullPath, 'rb');
if ($fp) {
    fpassthru($fp);
    fclose($fp);
}
exit;
