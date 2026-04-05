<?php
// ============================================================
// admin/api.php — AJAX API Endpoint
// ============================================================

define('APP_ROOT', dirname(__DIR__));
require_once APP_ROOT . '/config/config.php';
require_once APP_ROOT . '/config/db.php';
require_once APP_ROOT . '/includes/functions.php';
require_once APP_ROOT . '/includes/auth.php';
require_once APP_ROOT . '/includes/uploader.php';

startSecureSession();

// Must be logged in + AJAX
if (!isAdminLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
}

if (empty($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest') {
    jsonResponse(['success' => false, 'message' => 'AJAX only'], 400);
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_REQUEST['action'] ?? '';

// ── CSRF check for write operations ──────────────────────────
$writeMethods = ['create_folder', 'rename_folder', 'delete_folder', 'upload_file', 'delete_file'];
if (in_array($action, $writeMethods)) {
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_Csrf_Token'] ?? '';
    if (!verifyToken($token)) {
        jsonResponse(['success' => false, 'message' => 'Invalid CSRF token'], 403);
    }
}

// ── Router ────────────────────────────────────────────────────
switch ($action) {

    // ── CREATE FOLDER ────────────────────────────────────────
    case 'create_folder':
        $name     = trim($_POST['name'] ?? '');
        $parentId = (int)($_POST['parent_id'] ?? 0) ?: null;
        $desc     = trim($_POST['description'] ?? '');

        if (!$name) jsonResponse(['success' => false, 'message' => 'Folder name is required']);
        if (mb_strlen($name) > 255) jsonResponse(['success' => false, 'message' => 'Name too long']);

        // Check for duplicate at same level
        $existing = Database::fetchOne(
            'SELECT id FROM folders WHERE name = ? AND parent_id ' . ($parentId ? '= ?' : 'IS NULL'),
            $parentId ? [$name, $parentId] : [$name]
        );
        if ($existing) jsonResponse(['success' => false, 'message' => 'A folder with this name already exists here']);

        $slug = uniqueSlug($name, $parentId);
        $id   = Database::insert(
            'INSERT INTO folders (name, slug, parent_id, description, created_by) VALUES (?,?,?,?,?)',
            [$name, $slug, $parentId, $desc ?: null, $_SESSION['admin_id']]
        );

        logActivity('create_folder', 'folder', $id, "Created: {$name}");
        jsonResponse(['success' => true, 'message' => 'Folder created', 'folder_id' => $id]);

    // ── RENAME FOLDER ────────────────────────────────────────
    case 'rename_folder':
        $id   = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');

        if (!$id || !$name) jsonResponse(['success' => false, 'message' => 'Invalid input']);

        $folder = Database::fetchOne('SELECT * FROM folders WHERE id = ?', [$id]);
        if (!$folder) jsonResponse(['success' => false, 'message' => 'Folder not found']);

        $slug = uniqueSlug($name, $folder['parent_id'], $id);
        Database::execute('UPDATE folders SET name = ?, slug = ? WHERE id = ?', [$name, $slug, $id]);
        logActivity('rename_folder', 'folder', $id, "Renamed to: {$name}");
        jsonResponse(['success' => true, 'message' => 'Folder renamed']);

    // ── DELETE FOLDER ────────────────────────────────────────
    case 'delete_folder':
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) jsonResponse(['success' => false, 'message' => 'Invalid folder ID']);

        $folder = Database::fetchOne('SELECT * FROM folders WHERE id = ?', [$id]);
        if (!$folder) jsonResponse(['success' => false, 'message' => 'Folder not found']);

        deleteFolder($id);
        logActivity('delete_folder', 'folder', $id, "Deleted: {$folder['name']}");
        jsonResponse(['success' => true, 'message' => 'Folder deleted']);

    // ── UPLOAD FILE ──────────────────────────────────────────
    case 'upload_file':
        $folderId = (int)($_POST['folder_id'] ?? 0);
        if (!$folderId) jsonResponse(['success' => false, 'message' => 'Folder ID required']);

        $folder = Database::fetchOne('SELECT id FROM folders WHERE id = ?', [$folderId]);
        if (!$folder) jsonResponse(['success' => false, 'message' => 'Folder not found']);

        if (empty($_FILES['files'])) jsonResponse(['success' => false, 'message' => 'No file received']);

        $uploader = new FileUploader();
        $results  = $uploader->uploadMultiple($_FILES['files'], $folderId, $_SESSION['admin_id']);

        $allOk  = array_filter($results, fn($r) => $r['success']);
        $failed = array_filter($results, fn($r) => !$r['success']);

        if (!empty($allOk)) {
            jsonResponse(['success' => true, 'message' => count($allOk) . ' file(s) uploaded', 'results' => $results]);
        } else {
            jsonResponse(['success' => false, 'message' => $failed[0]['message'] ?? 'Upload failed', 'results' => $results]);
        }

    // ── DELETE FILE ──────────────────────────────────────────
    case 'delete_file':
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) jsonResponse(['success' => false, 'message' => 'Invalid file ID']);

        $file = Database::fetchOne('SELECT * FROM files WHERE id = ?', [$id]);
        if (!$file) jsonResponse(['success' => false, 'message' => 'File not found']);

        deleteFile($id);
        logActivity('delete_file', 'file', $id, "Deleted: {$file['original_name']}");
        jsonResponse(['success' => true, 'message' => 'File deleted']);

    // ── GET FILES (for refresh) ──────────────────────────────
    case 'get_files':
        $folderId = (int)($_GET['folder_id'] ?? 0);
        if (!$folderId) jsonResponse(['success' => false, 'message' => 'Folder ID required']);

        $files = getFolderFiles($folderId);
        ob_start();
        if (empty($files)): ?>
          <div class="empty-state" style="padding:40px">
            <div class="empty-state-icon">📭</div>
            <div class="empty-state-title">No files yet</div>
          </div>
        <?php else: ?>
          <div style="overflow-x:auto">
            <table class="files-table">
              <thead><tr><th>File</th><th>Type</th><th>Size</th><th>Uploaded</th><th>Actions</th></tr></thead>
              <tbody>
              <?php foreach ($files as $file): ?>
                <tr id="file-row-<?= $file['id'] ?>">
                  <td>
                    <div class="file-name-cell">
                      <span><?= fileIcon($file['file_type']) ?></span>
                      <span class="truncate" style="max-width:260px"><?= sanitize($file['title'] ?: $file['original_name']) ?></span>
                    </div>
                  </td>
                  <td><span class="file-type-badge badge-<?= $file['file_type'] ?>"><?= $file['file_type'] ?></span></td>
                  <td class="text-sm text-muted"><?= formatBytes((int)$file['file_size']) ?></td>
                  <td class="text-sm text-muted"><?= (new DateTime($file['created_at']))->format('M j, Y') ?></td>
                  <td>
                    <div class="flex gap-2">
                      <a href="<?= APP_URL ?>/uploads/<?= $file['file_path'] ?>" target="_blank" class="action-btn">👁</a>
                      <button class="action-btn danger" onclick="doDeleteFile(<?= $file['id'] ?>)">🗑</button>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif;
        $html = ob_get_clean();
        jsonResponse(['success' => true, 'html' => $html]);
        break;

    // ── SEARCH ──────────────────────────────────────────────
    case 'search':
        $q = trim($_GET['q'] ?? '');
        if (strlen($q) < 2) jsonResponse(['success' => true, 'data' => ['folders' => [], 'files' => []]]);
        $results = searchContent($q);
        jsonResponse(['success' => true, 'data' => $results]);

    default:
        jsonResponse(['success' => false, 'message' => 'Unknown action'], 400);
}
