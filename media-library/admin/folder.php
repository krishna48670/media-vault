<?php
// ============================================================
// admin/folder.php — Folder Detail (View + Upload)
// ============================================================

define('APP_ROOT', dirname(__DIR__));
require_once APP_ROOT . '/config/config.php';
require_once APP_ROOT . '/config/db.php';
require_once APP_ROOT . '/includes/functions.php';
require_once APP_ROOT . '/includes/auth.php';

startSecureSession();
requireAdminLogin();

$folderId = (int)($_GET['id'] ?? 0);
$folder   = Database::fetchOne('SELECT * FROM folders WHERE id = ?', [$folderId]);

if (!$folder) {
    flash('error', 'Folder not found.');
    redirect(APP_URL . '/admin/dashboard.php');
}

$pageTitle  = sanitize($folder['name']);
$activePage = 'folders';
require_once __DIR__ . '/partials/header.php';

$subfolders  = getFolderChildren($folderId);
$files       = getFolderFiles($folderId);
$stats       = getFolderStats($folderId);
$breadcrumb  = getFolderBreadcrumb($folderId);

// Parent folders for dropdown (new subfolder)
$allFolders = Database::fetchAll('SELECT id, name, parent_id FROM folders ORDER BY name');
?>

<!-- Breadcrumb -->
<nav class="breadcrumb" style="margin-bottom:24px">
  <a href="<?= APP_URL ?>/admin/dashboard.php">🏠 Home</a>
  <?php foreach ($breadcrumb as $crumb): ?>
    <span class="sep">›</span>
    <?php if ($crumb['id'] === $folderId): ?>
      <span class="current"><?= sanitize($crumb['name']) ?></span>
    <?php else: ?>
      <a href="<?= APP_URL ?>/admin/folder.php?id=<?= $crumb['id'] ?>"><?= sanitize($crumb['name']) ?></a>
    <?php endif; ?>
  <?php endforeach; ?>
</nav>

<!-- Flash messages -->
<?php if ($flash = getFlash('success')): ?>
  <div class="alert alert-success">✓ <?= sanitize($flash) ?></div>
<?php endif; ?>
<?php if ($flash = getFlash('error')): ?>
  <div class="alert alert-danger">⚠ <?= sanitize($flash) ?></div>
<?php endif; ?>

<!-- Folder Stats Bar -->
<div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(140px,1fr));margin-bottom:24px">
  <div class="stat-card">
    <div class="stat-icon blue">🎬</div>
    <div><div class="stat-value"><?= (int)($stats['videos']??0) ?></div><div class="stat-label">Videos</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon green">🖼️</div>
    <div><div class="stat-value"><?= (int)($stats['images']??0) ?></div><div class="stat-label">Images</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon orange">📄</div>
    <div><div class="stat-value"><?= (int)($stats['pdfs']??0) ?></div><div class="stat-label">PDFs</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon purple">💾</div>
    <div><div class="stat-value"><?= formatBytes((int)($stats['total_size']??0)) ?></div><div class="stat-label">Total Size</div></div>
  </div>
</div>

<!-- ── Subfolders ── -->
<div class="flex justify-between items-center mb-4">
  <h2 class="font-head" style="font-size:1rem;font-weight:700">📁 Subfolders</h2>
  <button class="btn btn-outline btn-sm" onclick="App.modal.open('new-subfolder-modal')">+ New Subfolder</button>
</div>

<?php if (empty($subfolders)): ?>
  <p class="text-muted text-sm" style="margin-bottom:24px">No subfolders. <a href="#" onclick="App.modal.open('new-subfolder-modal');return false">Create one?</a></p>
<?php else: ?>
  <div class="folder-grid" style="margin-bottom:32px">
    <?php foreach ($subfolders as $sf): ?>
      <div class="folder-card" onclick="location.href='<?= APP_URL ?>/admin/folder.php?id=<?= $sf['id'] ?>'">
        <div class="folder-actions" onclick="event.stopPropagation()">
          <button class="action-btn edit" onclick="openRenameModal(<?= $sf['id'] ?>, '<?= addslashes(sanitize($sf['name'])) ?>')">✏</button>
          <button class="action-btn danger" onclick="doDeleteFolder(<?= $sf['id'] ?>, '<?= addslashes(sanitize($sf['name'])) ?>')">🗑</button>
        </div>
        <div class="folder-icon-wrap">📁</div>
        <div class="folder-name"><?= sanitize($sf['name']) ?></div>
        <div class="folder-meta"><?= $sf['subfolder_count'] ?> sub · <?= $sf['file_count'] ?> files</div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<!-- ── Upload Section ── -->
<div class="card" style="margin-bottom:28px">
  <div class="card-header">
    <span class="card-title">⬆ Upload Files</span>
    <span class="text-muted text-sm">Max <?= formatBytes(MAX_FILE_SIZE) ?> per file</span>
  </div>
  <div class="card-body">
    <div class="upload-zone" id="upload-zone">
      <input type="file" id="file-input" name="files[]" multiple
             accept="video/*,image/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt">
      <div class="upload-zone-icon">☁</div>
      <div class="upload-zone-title">Drag &amp; drop files here, or click to browse</div>
      <div class="upload-zone-sub">Supports video, images, PDFs, documents</div>
    </div>
    <div class="upload-queue" id="upload-queue"></div>
  </div>
</div>

<!-- ── Files in This Folder ── -->
<div class="card">
  <div class="card-header">
    <span class="card-title">🗂 Files in this Folder (<?= count($files) ?>)</span>
  </div>

  <div id="files-list-wrap" data-folder-id="<?= $folderId ?>">
    <?php if (empty($files)): ?>
      <div class="empty-state" style="padding:40px">
        <div class="empty-state-icon">📭</div>
        <div class="empty-state-title">No files yet</div>
        <p class="empty-state-text">Upload files using the uploader above.</p>
      </div>
    <?php else: ?>
      <div style="overflow-x:auto">
        <table class="files-table">
          <thead>
            <tr>
              <th>File</th>
              <th>Type</th>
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
                    <div class="truncate" style="max-width:280px" title="<?= sanitize($file['original_name']) ?>">
                      <?= sanitize($file['title'] ?: $file['original_name']) ?>
                    </div>
                    <div class="text-sm text-muted"><?= sanitize($file['original_name']) ?></div>
                  </div>
                </div>
              </td>
              <td><span class="file-type-badge badge-<?= $file['file_type'] ?>"><?= $file['file_type'] ?></span></td>
              <td class="text-sm text-muted"><?= formatBytes((int)$file['file_size']) ?></td>
              <td class="text-sm text-muted"><?= (new DateTime($file['created_at']))->format('M j, Y') ?></td>
              <td>
                <div class="flex gap-2">
                  <a href="<?= APP_URL ?>/uploads/<?= $file['file_path'] ?>" target="_blank"
                     class="action-btn" title="View/Download" onclick="event.stopPropagation()">👁</a>
                  <button class="action-btn danger" title="Delete"
                    onclick="doDeleteFile(<?= $file['id'] ?>)">🗑</button>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- New Subfolder Modal -->
<div class="modal-overlay" id="new-subfolder-modal">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">📁 New Subfolder</span>
      <button class="modal-close" onclick="App.modal.close('new-subfolder-modal')">✕</button>
    </div>
    <div class="modal-body">
      <div class="form-group">
        <label class="form-label">Subfolder Name *</label>
        <input type="text" id="new-subfolder-name" class="form-control" placeholder="e.g. Lecture 1">
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline btn-sm" onclick="App.modal.close('new-subfolder-modal')">Cancel</button>
      <button class="btn btn-primary btn-sm" id="create-subfolder-btn">Create</button>
    </div>
  </div>
</div>

<!-- Rename Modal -->
<div class="modal-overlay" id="rename-folder-modal">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">✏ Rename Folder</span>
      <button class="modal-close" onclick="App.modal.close('rename-folder-modal')">✕</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="rename-folder-id">
      <div class="form-group">
        <label class="form-label">New Name *</label>
        <input type="text" id="rename-folder-name" class="form-control">
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline btn-sm" onclick="App.modal.close('rename-folder-modal')">Cancel</button>
      <button class="btn btn-primary btn-sm" id="rename-folder-btn">Rename</button>
    </div>
  </div>
</div>

<script>
// Init uploader for this folder
App.uploader.init(<?= $folderId ?>);

// Create subfolder
document.getElementById('create-subfolder-btn').addEventListener('click', async () => {
  const name = document.getElementById('new-subfolder-name').value.trim();
  if (!name) { App.toast.show('Please enter a name', 'warning'); return; }
  const res = await App.folders.create(name, <?= $folderId ?>);
  if (res.success) {
    App.toast.show('Subfolder created!', 'success');
    App.modal.close('new-subfolder-modal');
    setTimeout(() => location.reload(), 600);
  } else App.toast.show(res.message || 'Failed', 'error');
});

document.getElementById('new-subfolder-name').addEventListener('keydown', e => {
  if (e.key === 'Enter') document.getElementById('create-subfolder-btn').click();
});

// Rename
function openRenameModal(id, name) {
  document.getElementById('rename-folder-id').value = id;
  document.getElementById('rename-folder-name').value = name;
  App.modal.open('rename-folder-modal');
}
document.getElementById('rename-folder-btn').addEventListener('click', async () => {
  const id   = document.getElementById('rename-folder-id').value;
  const name = document.getElementById('rename-folder-name').value.trim();
  if (!name) return;
  const res = await App.folders.rename(id, name);
  if (res.success) { App.toast.show('Renamed!', 'success'); App.modal.close('rename-folder-modal'); setTimeout(() => location.reload(), 600); }
  else App.toast.show(res.message || 'Failed', 'error');
});

// Delete folder
function doDeleteFolder(id, name) {
  App.confirm(`Delete "${name}" and all its contents? This cannot be undone.`, async () => {
    const res = await App.folders.delete(id);
    if (res.success) { App.toast.show('Deleted!', 'success'); setTimeout(() => location.reload(), 600); }
    else App.toast.show(res.message || 'Failed', 'error');
  });
}

// Delete file
function doDeleteFile(id) {
  App.confirm('Delete this file permanently?', async () => {
    const res = await App.files.delete(id);
    if (res.success) {
      const row = document.getElementById('file-row-' + id);
      if (row) row.remove();
      App.toast.show('File deleted', 'success');
    } else App.toast.show(res.message || 'Failed', 'error');
  });
}
</script>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
