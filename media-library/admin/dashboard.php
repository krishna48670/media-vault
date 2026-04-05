<?php
// ============================================================
// admin/dashboard.php — Admin Dashboard
// ============================================================

define('APP_ROOT', dirname(__DIR__));
$pageTitle  = 'Dashboard';
$activePage = 'dashboard';
require_once __DIR__ . '/partials/header.php';

// Stats
$stats = Database::fetchOne('
  SELECT
    (SELECT COUNT(*) FROM folders) AS total_folders,
    (SELECT COUNT(*) FROM files WHERE is_active=1) AS total_files,
    (SELECT COALESCE(SUM(file_size),0) FROM files WHERE is_active=1) AS total_size,
    (SELECT COUNT(*) FROM files WHERE file_type="video" AND is_active=1) AS total_videos,
    (SELECT COUNT(*) FROM files WHERE file_type="image" AND is_active=1) AS total_images,
    (SELECT COUNT(*) FROM files WHERE file_type="pdf" AND is_active=1) AS total_pdfs
');

// Root folders
$rootFolders = getRootFolders();

// Recent files
$recentFiles = Database::fetchAll('
  SELECT f.*, fo.name AS folder_name
  FROM files f JOIN folders fo ON fo.id = f.folder_id
  WHERE f.is_active = 1
  ORDER BY f.created_at DESC LIMIT 10
');
?>

<!-- Stats -->
<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon blue">📁</div>
    <div>
      <div class="stat-value"><?= $stats['total_folders'] ?></div>
      <div class="stat-label">Total Folders</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon purple">📄</div>
    <div>
      <div class="stat-value"><?= $stats['total_files'] ?></div>
      <div class="stat-label">Total Files</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon green">🎬</div>
    <div>
      <div class="stat-value"><?= $stats['total_videos'] ?></div>
      <div class="stat-label">Videos</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon orange">💾</div>
    <div>
      <div class="stat-value"><?= formatBytes((int)$stats['total_size']) ?></div>
      <div class="stat-label">Storage Used</div>
    </div>
  </div>
</div>

<!-- Quick Action -->
<div class="flex justify-between items-center mb-4">
  <h2 class="font-head" style="font-size:1rem;font-weight:700">Root Folders</h2>
  <button class="btn btn-primary btn-sm" onclick="App.modal.open('new-folder-modal')">
    + New Folder
  </button>
</div>

<!-- Flash messages -->
<?php if ($flash = getFlash('success')): ?>
  <div class="alert alert-success">✓ <?= sanitize($flash) ?></div>
<?php endif; ?>
<?php if ($flash = getFlash('error')): ?>
  <div class="alert alert-danger">⚠ <?= sanitize($flash) ?></div>
<?php endif; ?>

<!-- Folder Grid -->
<?php if (empty($rootFolders)): ?>
  <div class="empty-state">
    <div class="empty-state-icon">📁</div>
    <div class="empty-state-title">No folders yet</div>
    <p class="empty-state-text">Create your first folder to organize your media library.</p>
    <button class="btn btn-primary" onclick="App.modal.open('new-folder-modal')">+ Create Folder</button>
  </div>
<?php else: ?>
  <div class="folder-grid" id="root-folder-grid">
    <?php foreach ($rootFolders as $folder): ?>
      <div class="folder-card" onclick="location.href='<?= APP_URL ?>/admin/folder.php?id=<?= $folder['id'] ?>'">
        <div class="folder-actions" onclick="event.stopPropagation()">
          <button class="action-btn edit" title="Rename"
            onclick="openRenameModal(<?= $folder['id'] ?>, '<?= addslashes(sanitize($folder['name'])) ?>')">✏</button>
          <button class="action-btn danger" title="Delete"
            onclick="doDeleteFolder(<?= $folder['id'] ?>, '<?= addslashes(sanitize($folder['name'])) ?>')">🗑</button>
        </div>
        <div class="folder-icon-wrap">📁</div>
        <div class="folder-name"><?= sanitize($folder['name']) ?></div>
        <div class="folder-meta">
          <?= $folder['subfolder_count'] ?> subfolders · <?= $folder['file_count'] ?> files
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<!-- Recent Files -->
<?php if (!empty($recentFiles)): ?>
<div class="card" style="margin-top:28px">
  <div class="card-header">
    <span class="card-title">Recently Uploaded</span>
    <a href="<?= APP_URL ?>/admin/files.php" class="btn btn-outline btn-sm">View All</a>
  </div>
  <div style="overflow-x:auto">
    <table class="files-table">
      <thead>
        <tr>
          <th>File</th>
          <th>Type</th>
          <th>Folder</th>
          <th>Size</th>
          <th>Uploaded</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($recentFiles as $file): ?>
        <tr>
          <td>
            <div class="file-name-cell">
              <span><?= fileIcon($file['file_type']) ?></span>
              <span class="truncate" style="max-width:200px" title="<?= sanitize($file['original_name']) ?>">
                <?= sanitize($file['title'] ?: $file['original_name']) ?>
              </span>
            </div>
          </td>
          <td><span class="file-type-badge badge-<?= $file['file_type'] ?>"><?= $file['file_type'] ?></span></td>
          <td><a href="<?= APP_URL ?>/admin/folder.php?id=<?= $file['folder_id'] ?>"><?= sanitize($file['folder_name']) ?></a></td>
          <td><?= formatBytes((int)$file['file_size']) ?></td>
          <td class="text-muted text-sm"><?= (new DateTime($file['created_at']))->format('M j, Y') ?></td>
          <td>
            <button class="action-btn danger" onclick="doDeleteFile(<?= $file['id'] ?>, this)">🗑</button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<!-- New Folder Modal -->
<div class="modal-overlay" id="new-folder-modal">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">📁 New Folder</span>
      <button class="modal-close" onclick="App.modal.close('new-folder-modal')">✕</button>
    </div>
    <div class="modal-body">
      <div class="form-group">
        <label class="form-label">Folder Name *</label>
        <input type="text" id="new-folder-name" class="form-control" placeholder="e.g. PPE Module 1">
      </div>
      <div class="form-group">
        <label class="form-label">Description (optional)</label>
        <input type="text" id="new-folder-desc" class="form-control" placeholder="Brief description…">
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline btn-sm" onclick="App.modal.close('new-folder-modal')">Cancel</button>
      <button class="btn btn-primary btn-sm" id="create-folder-btn">Create Folder</button>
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
// Create folder
document.getElementById('create-folder-btn').addEventListener('click', async () => {
  const name = document.getElementById('new-folder-name').value.trim();
  const desc = document.getElementById('new-folder-desc').value.trim();
  if (!name) { App.toast.show('Please enter a folder name', 'warning'); return; }
  const btn = document.getElementById('create-folder-btn');
  btn.disabled = true; btn.textContent = 'Creating…';
  try {
    const res = await App.folders.create(name, null, desc);
    if (res.success) {
      App.toast.show('Folder created!', 'success');
      App.modal.close('new-folder-modal');
      setTimeout(() => location.reload(), 600);
    } else {
      App.toast.show(res.message || 'Failed to create folder', 'error');
    }
  } catch { App.toast.show('Request failed', 'error'); }
  finally { btn.disabled = false; btn.textContent = 'Create Folder'; }
});

// Enter key
document.getElementById('new-folder-name').addEventListener('keydown', e => {
  if (e.key === 'Enter') document.getElementById('create-folder-btn').click();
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
  if (!name) { App.toast.show('Please enter a name', 'warning'); return; }
  const res = await App.folders.rename(id, name);
  if (res.success) {
    App.toast.show('Renamed!', 'success');
    App.modal.close('rename-folder-modal');
    setTimeout(() => location.reload(), 600);
  } else App.toast.show(res.message || 'Failed', 'error');
});

// Delete folder
function doDeleteFolder(id, name) {
  App.confirm(`Delete folder "${name}" and all its contents? This cannot be undone.`, async () => {
    const res = await App.folders.delete(id);
    if (res.success) {
      App.toast.show('Folder deleted', 'success');
      setTimeout(() => location.reload(), 600);
    } else App.toast.show(res.message || 'Failed', 'error');
  });
}

// Delete file
function doDeleteFile(id, btn) {
  App.confirm('Delete this file permanently?', async () => {
    const res = await App.files.delete(id);
    if (res.success) {
      btn.closest('tr').remove();
      App.toast.show('File deleted', 'success');
    } else App.toast.show(res.message || 'Failed', 'error');
  });
}
</script>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
