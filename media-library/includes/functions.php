<?php
// ============================================================
// includes/functions.php — Shared Helper Functions
// ============================================================

defined('APP_ROOT') || require_once __DIR__ . '/../config/config.php';
require_once APP_ROOT . '/config/db.php';

// ── Security ─────────────────────────────────────────────────

function sanitize(string $str): string
{
    return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
}

function generateToken(): string
{
    return bin2hex(random_bytes(32));
}

function verifyToken(string $token): bool
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function ensureToken(): void
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = generateToken();
    }
}

function csrfField(): string
{
    ensureToken();
    return '<input type="hidden" name="csrf_token" value="' . $_SESSION['csrf_token'] . '">';
}

function csrfMeta(): string
{
    ensureToken();
    return '<meta name="csrf-token" content="' . $_SESSION['csrf_token'] . '">';
}

// ── String / Slug Helpers ─────────────────────────────────────

function slugify(string $text): string
{
    $text = mb_strtolower(trim($text));
    $text = preg_replace('/[^\p{L}\p{N}\s-]/u', '', $text);
    $text = preg_replace('/[\s-]+/', '-', $text);
    return trim($text, '-');
}

function uniqueSlug(string $name, ?int $parentId, ?int $excludeId = null): string
{
    $base = slugify($name);
    $slug = $base;
    $i    = 1;
    while (true) {
        $sql    = 'SELECT id FROM folders WHERE slug = ? AND parent_id ' . ($parentId === null ? 'IS NULL' : '= ?');
        $params = $parentId === null ? [$slug] : [$slug, $parentId];
        if ($excludeId) {
            $sql    .= ' AND id != ?';
            $params[] = $excludeId;
        }
        $row = Database::fetchOne($sql, $params);
        if (!$row) break;
        $slug = $base . '-' . $i++;
    }
    return $slug;
}

function formatBytes(int $bytes, int $precision = 2): string
{
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow   = $bytes ? floor(log($bytes) / log(1024)) : 0;
    $pow   = min($pow, count($units) - 1);
    return round($bytes / (1024 ** $pow), $precision) . ' ' . $units[$pow];
}

function timeAgo(\DateTime $dt): string
{
    $diff = time() - $dt->getTimestamp();
    if ($diff < 60)     return 'Just now';
    if ($diff < 3600)   return floor($diff / 60) . 'm ago';
    if ($diff < 86400)  return floor($diff / 3600) . 'h ago';
    if ($diff < 604800) return floor($diff / 86400) . 'd ago';
    return $dt->format('M j, Y');
}

// ── File Helpers ──────────────────────────────────────────────

function detectFileType(string $mimeType, string $extension): string
{
    if (in_array($mimeType, ALLOWED_VIDEO_TYPES) || in_array($extension, ALLOWED_EXTENSIONS['video'])) return 'video';
    if (in_array($mimeType, ALLOWED_IMAGE_TYPES) || in_array($extension, ALLOWED_EXTENSIONS['image'])) return 'image';
    if (in_array($mimeType, ALLOWED_PDF_TYPES)   || $extension === 'pdf')                              return 'pdf';
    if (in_array($mimeType, ALLOWED_DOC_TYPES)   || in_array($extension, ALLOWED_EXTENSIONS['document'])) return 'document';
    return 'other';
}

function isAllowedFile(string $mimeType, string $extension): bool
{
    $allMimes = array_merge(ALLOWED_VIDEO_TYPES, ALLOWED_IMAGE_TYPES, ALLOWED_PDF_TYPES, ALLOWED_DOC_TYPES);
    $allExts  = array_merge(...array_values(ALLOWED_EXTENSIONS));
    return in_array($mimeType, $allMimes) || in_array(strtolower($extension), $allExts);
}

function buildUploadPath(int $folderId): string
{
    $path = UPLOAD_DIR . 'folders/' . $folderId . '/';
    if (!is_dir($path)) {
        mkdir($path, 0755, true);
    }
    return $path;
}

function fileIcon(string $type): string
{
    return match($type) {
        'video'    => '🎬',
        'image'    => '🖼️',
        'pdf'      => '📄',
        'document' => '📝',
        default    => '📎',
    };
}

function fileIconClass(string $type): string
{
    return match($type) {
        'video'    => 'icon-video',
        'image'    => 'icon-image',
        'pdf'      => 'icon-pdf',
        'document' => 'icon-doc',
        default    => 'icon-file',
    };
}

// ── Folder Helpers ────────────────────────────────────────────

function getFolderBreadcrumb(int $folderId): array
{
    $breadcrumb = [];
    $current    = $folderId;
    $maxDepth   = 10; // prevent infinite loops
    while ($current && $maxDepth-- > 0) {
        $folder = Database::fetchOne('SELECT id, name, parent_id FROM folders WHERE id = ?', [$current]);
        if (!$folder) break;
        array_unshift($breadcrumb, $folder);
        $current = $folder['parent_id'];
    }
    return $breadcrumb;
}

function getFolderChildren(int $parentId): array
{
    return Database::fetchAll(
        'SELECT f.*, COUNT(DISTINCT sf.id) AS subfolder_count, COUNT(DISTINCT fi.id) AS file_count
         FROM folders f
         LEFT JOIN folders sf ON sf.parent_id = f.id
         LEFT JOIN files fi ON fi.folder_id = f.id AND fi.is_active = 1
         WHERE f.parent_id = ?
         GROUP BY f.id
         ORDER BY f.sort_order, f.name',
        [$parentId]
    );
}

function getRootFolders(): array
{
    return Database::fetchAll(
        'SELECT f.*, COUNT(DISTINCT sf.id) AS subfolder_count, COUNT(DISTINCT fi.id) AS file_count
         FROM folders f
         LEFT JOIN folders sf ON sf.parent_id = f.id
         LEFT JOIN files fi ON fi.folder_id = f.id AND fi.is_active = 1
         WHERE f.parent_id IS NULL
         GROUP BY f.id
         ORDER BY f.sort_order, f.name'
    );
}

function getFolderFiles(int $folderId): array
{
    return Database::fetchAll(
        'SELECT * FROM files WHERE folder_id = ? AND is_active = 1 ORDER BY created_at DESC',
        [$folderId]
    );
}

function getFolderStats(int $folderId): array
{
    return Database::fetchOne(
        'SELECT COUNT(*) AS total_files,
                SUM(file_size) AS total_size,
                SUM(file_type = "video") AS videos,
                SUM(file_type = "image") AS images,
                SUM(file_type = "pdf") AS pdfs,
                SUM(file_type = "document") AS documents
         FROM files WHERE folder_id = ? AND is_active = 1',
        [$folderId]
    ) ?? [];
}

function deleteFolder(int $folderId): bool
{
    // Get all files in this folder (recursive via DB cascade)
    $files = Database::fetchAll(
        'SELECT file_path FROM files WHERE folder_id = ? AND is_active = 1',
        [$folderId]
    );
    foreach ($files as $file) {
        $fullPath = UPLOAD_DIR . $file['file_path'];
        if (file_exists($fullPath)) @unlink($fullPath);
    }

    // Delete folder (cascades to subfolders+files via FK)
    Database::execute('DELETE FROM folders WHERE id = ?', [$folderId]);

    // Clean upload dir
    $dir = UPLOAD_DIR . 'folders/' . $folderId;
    if (is_dir($dir)) @rmdir($dir);

    return true;
}

function deleteFile(int $fileId): bool
{
    $file = Database::fetchOne('SELECT * FROM files WHERE id = ?', [$fileId]);
    if (!$file) return false;

    $fullPath = UPLOAD_DIR . $file['file_path'];
    if (file_exists($fullPath)) @unlink($fullPath);

    Database::execute('DELETE FROM files WHERE id = ?', [$fileId]);
    return true;
}

// ── Search ───────────────────────────────────────────────────

function searchContent(string $query): array
{
    $like = '%' . $query . '%';
    $folders = Database::fetchAll(
        'SELECT *, "folder" AS result_type FROM folders WHERE name LIKE ? OR description LIKE ? ORDER BY name LIMIT 20',
        [$like, $like]
    );
    $files = Database::fetchAll(
        'SELECT f.*, fo.name AS folder_name, "file" AS result_type
         FROM files f
         JOIN folders fo ON fo.id = f.folder_id
         WHERE (f.original_name LIKE ? OR f.title LIKE ? OR f.description LIKE ?)
           AND f.is_active = 1
         ORDER BY f.created_at DESC LIMIT 30',
        [$like, $like, $like]
    );
    return ['folders' => $folders, 'files' => $files];
}

// ── Response Helpers ──────────────────────────────────────────

function jsonResponse(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function flash(string $key, string $message): void
{
    $_SESSION['flash'][$key] = $message;
}

function getFlash(string $key): ?string
{
    $msg = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $msg;
}

// ── Logging ───────────────────────────────────────────────────

function logActivity(string $action, string $entityType = '', int $entityId = 0, string $details = ''): void
{
    $adminId = $_SESSION['admin_id'] ?? null;
    Database::insert(
        'INSERT INTO activity_log (admin_id, action, entity_type, entity_id, details, ip_address)
         VALUES (?, ?, ?, ?, ?, ?)',
        [$adminId, $action, $entityType ?: null, $entityId ?: null, $details ?: null, $_SERVER['REMOTE_ADDR'] ?? null]
    );
}
