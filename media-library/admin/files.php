<?php
// ============================================================
// admin/files.php — All Files View
// ============================================================

define('APP_ROOT', dirname(__DIR__));
$pageTitle  = 'All Files';
$activePage = 'files';
require_once __DIR__ . '/partials/header.php';

$typeFilter = $_GET['type'] ?? '';
$page       = max(1, (int)($_GET['page'] ?? 1));
$perPage    = 20;
$offset     = ($page - 1) * $perPage;

$whereClause = 'WHERE f.is_active = 1';
$params      = [];
if ($typeFilter && in_array($typeFilter, ['video','image','pdf','document','other'])) {
    $whereClause .= ' AND f.file_type = ?';
    $params[] = $typeFilter;
}

$total = (int)Database::fetchOne(
    "SELECT COUNT(*) AS c FROM files f $whereClause", $params
)['c'];

$files = Database::fetchAll(
    "SELECT f.*, fo.name AS folder_name, fo.id AS fid
     FROM files f JOIN folders fo ON fo.id = f.folder_id
     $whereClause ORDER BY f.created_at DESC LIMIT $perPage OFFSET $offset",
    $params
);

$totalPages = ceil($total / $perPage);
$types = ['','video','image','pdf','document','other'];
?>

<!-- Type Filter Tabs -->
<div class="flex gap-2 mb-6" style="flex-wrap:wrap">
  <?php foreach ($types as $t): ?>
    <a href="?type=<?= $t ?>" class="btn <?= $typeFilter === $t ? 'btn-primary' : 'btn-outline' ?> btn-sm">
      <?= $t ? (fileIcon($t) . ' ' . ucfirst($t) . 's') : '⊞ All Files' ?>
    </a>
  <?php endforeach; ?>
</div>

<div class="card">
  <div class="card-header">
    <span class="card-title">
      <?= $typeFilter ? ucfirst($typeFilter) . 's' : 'All Files' ?>
      <span class="text-muted text-sm" style="font-family:var(--font-body);font-weight:400">(<?= $total ?>)</span>
    </span>
  </div>

  <?php if (empty($files)): ?>
    <div class="empty-state">
      <div class="empty-state-icon">📭</div>
      <div class="empty-state-title">No files found</div>
    </div>
  <?php else: ?>
    <div style="overflow-x:auto">
      <table class="files-table">
        <thead>
          <tr>
            <th>File</th>
            <th>Type</th>
            <th>Folder</th>
            <th>Size</th>
            <th>Uploaded</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($files as $file): ?>
          <tr id="file-row-<?= $file['id'] ?>">
            <td>
              <div class="file-name-cell">
                <span><?= fileIcon($file['file_type']) ?></span>
                <div>
                  <div class="truncate" style="max-width:240px" title="<?= sanitize($file['original_name']) ?>">
                    <?= sanitize($file['title'] ?: $file['original_name']) ?>
                  </div>
                </div>
              </div>
            </td>
            <td><span class="file-type-badge badge-<?= $file['file_type'] ?>"><?= $file['file_type'] ?></span></td>
            <td>
              <a href="<?= APP_URL ?>/admin/folder.php?id=<?= $file['fid'] ?>">
                <?= sanitize($file['folder_name']) ?>
              </a>
            </td>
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

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div style="padding:16px 20px;border-top:1px solid var(--border);display:flex;justify-content:center;gap:6px">
      <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <a href="?type=<?= $typeFilter ?>&page=<?= $i ?>"
           class="btn btn-sm <?= $i === $page ? 'btn-primary' : 'btn-outline' ?>">
          <?= $i ?>
        </a>
      <?php endfor; ?>
    </div>
    <?php endif; ?>
  <?php endif; ?>
</div>

<script>
function doDeleteFile(id) {
  App.confirm('Delete this file permanently?', async () => {
    const res = await App.files.delete(id);
    if (res.success) {
      document.getElementById('file-row-' + id)?.remove();
      App.toast.show('File deleted', 'success');
    } else App.toast.show(res.message || 'Failed', 'error');
  });
}
</script>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
