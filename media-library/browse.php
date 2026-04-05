<?php
// ============================================================
// browse.php — Folder Browse Page (Student View)
// ============================================================

define('APP_ROOT', __DIR__);
require_once APP_ROOT . '/config/config.php';
require_once APP_ROOT . '/config/db.php';
require_once APP_ROOT . '/includes/functions.php';

$folderId = (int)($_GET['id'] ?? 0);

if (!$folderId) {
    redirect(APP_URL);
}

$folder = Database::fetchOne('SELECT * FROM folders WHERE id = ?', [$folderId]);

if (!$folder) {
    http_response_code(404);
    $pageTitle = 'Not Found';
    require_once APP_ROOT . '/student/partials/header.php';
    echo '<div class="content-wrap"><div class="empty-state"><div class="empty-state-icon">🔍</div><h2>Folder not found</h2><p><a href="' . APP_URL . '">← Go back home</a></p></div></div>';
    require_once APP_ROOT . '/student/partials/footer.php';
    exit;
}

$pageTitle  = sanitize($folder['name']);
$subfolders = getFolderChildren($folderId);
$files      = getFolderFiles($folderId);
$breadcrumb = getFolderBreadcrumb($folderId);
$stats      = getFolderStats($folderId);

require_once APP_ROOT . '/student/partials/header.php';
?>

<!-- Breadcrumb -->
<div class="breadcrumb-wrap">
  <nav class="breadcrumb">
    <a href="<?= APP_URL ?>">🏠 Home</a>
    <?php foreach ($breadcrumb as $crumb): ?>
      <span class="sep">›</span>
      <?php if ($crumb['id'] === $folderId): ?>
        <span class="current"><?= sanitize($crumb['name']) ?></span>
      <?php else: ?>
        <a href="<?= APP_URL ?>/browse.php?id=<?= $crumb['id'] ?>"><?= sanitize($crumb['name']) ?></a>
      <?php endif; ?>
    <?php endforeach; ?>
  </nav>
</div>

<!-- Folder Hero Banner -->
<div style="background:linear-gradient(135deg,#1b4332,#2d6a4f);color:#fff;padding:32px 24px">
  <div style="max-width:1200px;margin:0 auto;display:flex;align-items:center;gap:20px">
    <div style="width:60px;height:60px;background:rgba(255,255,255,0.15);border-radius:16px;display:flex;align-items:center;justify-content:center;font-size:2rem;flex-shrink:0">📁</div>
    <div>
      <h1 style="font-family:var(--font-head);font-size:1.6rem;font-weight:800;margin-bottom:6px"><?= sanitize($folder['name']) ?></h1>
      <?php if ($folder['description']): ?>
        <p style="opacity:0.8;font-size:0.9rem"><?= sanitize($folder['description']) ?></p>
      <?php endif; ?>
      <div style="display:flex;gap:20px;margin-top:10px;font-size:0.82rem;opacity:0.75">
        <?php if ($stats['total_files']): ?>
          <span>📄 <?= $stats['total_files'] ?> files</span>
        <?php endif; ?>
        <?php if ($stats['videos']): ?>
          <span>🎬 <?= $stats['videos'] ?> videos</span>
        <?php endif; ?>
        <?php if ($stats['images']): ?>
          <span>🖼️ <?= $stats['images'] ?> images</span>
        <?php endif; ?>
        <?php if ($stats['pdfs']): ?>
          <span>📄 <?= $stats['pdfs'] ?> PDFs</span>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Main Content -->
<div class="content-wrap">

  <!-- Subfolders -->
  <?php if (!empty($subfolders)): ?>
    <div class="section-header">
      <div class="section-title">📂 Subfolders</div>
    </div>
    <div class="folder-grid">
      <?php foreach ($subfolders as $sf): ?>
        <a href="<?= APP_URL ?>/browse.php?id=<?= $sf['id'] ?>" class="folder-card">
          <div class="folder-card-icon">📁</div>
          <div class="folder-card-name"><?= sanitize($sf['name']) ?></div>
          <div class="folder-card-meta">
            <?php if ($sf['subfolder_count'] > 0): ?>
              <span>📂 <?= $sf['subfolder_count'] ?> folders</span>
            <?php endif; ?>
            <?php if ($sf['file_count'] > 0): ?>
              <span>📄 <?= $sf['file_count'] ?> files</span>
            <?php endif; ?>
            <?php if (!$sf['subfolder_count'] && !$sf['file_count']): ?>
              <span style="opacity:0.5">Empty</span>
            <?php endif; ?>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <!-- Files -->
  <?php if (!empty($files)): ?>
    <div class="section-header" style="margin-top: <?= !empty($subfolders) ? '16px' : '0' ?>">
      <div class="section-title">🗂 Files</div>
      <div style="font-size:0.82rem;color:var(--text-light)"><?= count($files) ?> item<?= count($files) !== 1 ? 's' : '' ?></div>
    </div>
    <div class="files-grid">
      <?php foreach ($files as $file):
        $fileUrl = APP_URL . '/uploads/' . $file['file_path'];
        $displayName = $file['title'] ?: $file['original_name'];
      ?>
        <div class="file-card">

          <!-- Preview -->
          <div class="file-card-preview">
            <?php if ($file['file_type'] === 'image'): ?>
              <img src="<?= $fileUrl ?>" alt="<?= sanitize($displayName) ?>" loading="lazy">
              <div class="play-overlay">
                <div class="play-btn" onclick="openFile('image','<?= $fileUrl ?>','<?= addslashes(sanitize($displayName)) ?>','<?= $file['mime_type'] ?>')">🔍</div>
              </div>

            <?php elseif ($file['file_type'] === 'video'): ?>
              <div style="background:#111;width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:3rem">🎬</div>
              <div class="play-overlay">
                <div class="play-btn" onclick="openFile('video','<?= $fileUrl ?>','<?= addslashes(sanitize($displayName)) ?>','<?= $file['mime_type'] ?>')">▶</div>
              </div>

            <?php elseif ($file['file_type'] === 'pdf'): ?>
              <div style="background:#fee2e2;width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:3rem">📄</div>
              <div class="play-overlay">
                <div class="play-btn" onclick="openFile('pdf','<?= $fileUrl ?>','<?= addslashes(sanitize($displayName)) ?>','<?= $file['mime_type'] ?>')">👁</div>
              </div>

            <?php else: ?>
              <div style="background:#ede9fe;width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:3rem"><?= fileIcon($file['file_type']) ?></div>
            <?php endif; ?>
          </div>

          <!-- Info -->
          <div class="file-card-body">
            <div class="file-card-name" title="<?= sanitize($displayName) ?>"><?= sanitize($displayName) ?></div>
            <div class="file-card-meta">
              <span class="file-type-pill pill-<?= $file['file_type'] ?>">
                <?= fileIcon($file['file_type']) ?> <?= $file['file_type'] ?>
              </span>
              <span class="file-size"><?= formatBytes((int)$file['file_size']) ?></span>
            </div>
          </div>

          <!-- Actions -->
          <div class="file-actions">
            <?php if (in_array($file['file_type'], ['video','image','pdf'])): ?>
              <button class="btn-view"
                onclick="openFile('<?= $file['file_type'] ?>','<?= $fileUrl ?>','<?= addslashes(sanitize($displayName)) ?>','<?= $file['mime_type'] ?>')">
                <?= $file['file_type'] === 'video' ? '▶ Play' : ($file['file_type'] === 'image' ? '🔍 View' : '👁 Open') ?>
              </button>
            <?php endif; ?>
            <a href="<?= APP_URL ?>/download.php?id=<?= $file['id'] ?>" class="btn-download">⬇ Download</a>
          </div>

        </div>
      <?php endforeach; ?>
    </div>

  <?php elseif (empty($subfolders)): ?>
    <div class="empty-state">
      <div class="empty-state-icon">📭</div>
      <h2>This folder is empty</h2>
      <p>No content has been added yet. Check back soon!</p>
    </div>
  <?php endif; ?>

</div>

<?php require_once APP_ROOT . '/student/partials/footer.php'; ?>
