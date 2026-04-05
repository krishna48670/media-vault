<?php
// ============================================================
// admin/folders.php — All Folders View
// ============================================================

define('APP_ROOT', dirname(__DIR__));
$pageTitle  = 'Folders';
$activePage = 'folders';
require_once __DIR__ . '/partials/header.php';

// Build recursive folder tree
function buildFolderTree(array $folders, ?int $parentId = null, int $depth = 0): string
{
    $html = '';
    foreach ($folders as $f) {
        if ($f['parent_id'] != $parentId) continue;
        $indent = str_repeat('&nbsp;&nbsp;&nbsp;&nbsp;', $depth);
        $html .= '<tr>';
        $html .= '<td><div class="file-name-cell">' . $indent . '📁 <a href="' . APP_URL . '/admin/folder.php?id=' . $f['id'] . '">' . sanitize($f['name']) . '</a></div></td>';
        $html .= '<td class="text-sm text-muted">' . ($f['parent_name'] ?? '—') . '</td>';
        $html .= '<td class="text-sm">' . (int)$f['file_count'] . '</td>';
        $html .= '<td class="text-sm text-muted">' . (new DateTime($f['created_at']))->format('M j, Y') . '</td>';
        $html .= '<td><div class="flex gap-2">
            <a href="' . APP_URL . '/admin/folder.php?id=' . $f['id'] . '" class="action-btn" title="Open">→</a>
            <button class="action-btn danger" onclick="doDeleteFolder(' . $f['id'] . ', \'' . addslashes(sanitize($f['name'])) . '\')">🗑</button>
          </div></td>';
        $html .= '</tr>';
        // Recurse
        $html .= buildFolderTree($folders, $f['id'], $depth + 1);
    }
    return $html;
}

$allFolders = Database::fetchAll('
    SELECT f.*, p.name AS parent_name, COUNT(fi.id) AS file_count
    FROM folders f
    LEFT JOIN folders p ON p.id = f.parent_id
    LEFT JOIN files fi ON fi.folder_id = f.id AND fi.is_active = 1
    GROUP BY f.id
    ORDER BY f.parent_id, f.name
');
?>

<div class="flex justify-between items-center mb-6">
  <div></div>
  <button class="btn btn-primary" onclick="App.modal.open('new-folder-modal')">+ New Root Folder</button>
</div>

<?php if ($flash = getFlash('success')): ?>
  <div class="alert alert-success">✓ <?= sanitize($flash) ?></div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <span class="card-title">All Folders (<?= count($allFolders) ?>)</span>
  </div>
  <div style="overflow-x:auto">
    <table class="files-table">
      <thead>
        <tr>
          <th>Folder Name</th>
          <th>Parent</th>
          <th>Files</th>
          <th>Created</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($allFolders)): ?>
          <tr><td colspan="5" style="text-align:center;padding:40px;color:var(--text-muted)">No folders yet. Create your first folder!</td></tr>
        <?php else: ?>
          <?= buildFolderTree($allFolders) ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- New Folder Modal -->
<div class="modal-overlay" id="new-folder-modal">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">📁 New Root Folder</span>
      <button class="modal-close" onclick="App.modal.close('new-folder-modal')">✕</button>
    </div>
    <div class="modal-body">
      <div class="form-group">
        <label class="form-label">Folder Name *</label>
        <input type="text" id="new-folder-name" class="form-control" placeholder="e.g. PPE">
      </div>
      <div class="form-group">
        <label class="form-label">Description</label>
        <input type="text" id="new-folder-desc" class="form-control" placeholder="Optional description">
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline btn-sm" onclick="App.modal.close('new-folder-modal')">Cancel</button>
      <button class="btn btn-primary btn-sm" id="create-folder-btn">Create</button>
    </div>
  </div>
</div>

<script>
document.getElementById('create-folder-btn').addEventListener('click', async () => {
  const name = document.getElementById('new-folder-name').value.trim();
  const desc = document.getElementById('new-folder-desc').value.trim();
  if (!name) { App.toast.show('Name required', 'warning'); return; }
  const res = await App.folders.create(name, null, desc);
  if (res.success) {
    App.toast.show('Created!', 'success');
    App.modal.close('new-folder-modal');
    setTimeout(() => location.reload(), 600);
  } else App.toast.show(res.message || 'Failed', 'error');
});

function doDeleteFolder(id, name) {
  App.confirm(`Delete "${name}" and all its contents?`, async () => {
    const res = await App.folders.delete(id);
    if (res.success) { App.toast.show('Deleted!', 'success'); setTimeout(() => location.reload(), 600); }
    else App.toast.show(res.message || 'Failed', 'error');
  });
}
</script>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
