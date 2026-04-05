<?php
// ============================================================
// config/config.php — Application Configuration
// ============================================================

defined('APP_ROOT') || define('APP_ROOT', dirname(__DIR__));

// ── Database ────────────────────────────────────────────────
define('DB_HOST',    'localhost');
define('DB_PORT',    '3306');
define('DB_NAME',    'media_library');
define('DB_USER',    'root');         // ← change in production
define('DB_PASS',    '');             // ← change in production
define('DB_CHARSET', 'utf8mb4');

// ── Application ─────────────────────────────────────────────
define('APP_NAME',    'MediaVault');
define('APP_VERSION', '1.0.0');
define('APP_URL',     'http://localhost/media-library'); // ← change to your domain
define('APP_DEBUG',   true);  // set false in production

// ── Upload Settings ──────────────────────────────────────────
define('UPLOAD_DIR',      APP_ROOT . '/uploads/');
define('UPLOAD_URL',      APP_URL  . '/uploads/');
define('MAX_FILE_SIZE',   524288000); // 500 MB in bytes

define('ALLOWED_VIDEO_TYPES', ['video/mp4', 'video/webm', 'video/ogg', 'video/avi', 'video/mkv', 'video/mov', 'video/wmv']);
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml']);
define('ALLOWED_PDF_TYPES',   ['application/pdf']);
define('ALLOWED_DOC_TYPES',   [
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'application/vnd.ms-excel',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'application/vnd.ms-powerpoint',
    'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'text/plain',
]);

define('ALLOWED_EXTENSIONS', [
    'video'    => ['mp4', 'webm', 'ogg', 'avi', 'mkv', 'mov', 'wmv'],
    'image'    => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'],
    'pdf'      => ['pdf'],
    'document' => ['doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt'],
]);

// ── Session ──────────────────────────────────────────────────
define('SESSION_NAME',     'media_lib_sess');
define('SESSION_LIFETIME', 3600 * 8); // 8 hours

// ── Security ─────────────────────────────────────────────────
define('BCRYPT_COST', 12);

// ── Error Reporting ──────────────────────────────────────────
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Timezone
date_default_timezone_set('Asia/Kolkata');
