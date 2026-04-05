<?php
// ============================================================
// index.php — Public Home Page (Student View)
// ============================================================

define('APP_ROOT', __DIR__);
require_once APP_ROOT . '/config/config.php';
require_once APP_ROOT . '/config/db.php';
require_once APP_ROOT . '/includes/functions.php';

$pageTitle   = 'Media Library';
$rootFolders = getRootFolders();

// Overall stats
$stats = Database::fetchOne('
  SELECT
    (SELECT COUNT(*) FROM folders) AS total_folders,
    (SELECT COUNT(*) FROM files WHERE is_active=1) AS total_files,
    (SELECT COUNT(*) FROM files WHERE file_type="video" AND is_active=1) AS total_videos
');

require_once APP_ROOT . '/student/partials/header.php';
?>

<!-- Hero -->
<div class="page-hero">
  <h1>📚 <?= APP_NAME ?></h1>
  <p>Your digital media library — browse folders, watch videos, download files</p>
  <div style="display:flex;justify-content:center;gap:28px;margin-top:20px">
    <div style="text-align:center">
      <div style="font-size:1.6rem;font-weight:800"><?= $stats['total_folders'] ?></div>
      <div style="font-size:0.82rem;opacity:0.75">Folders</div>
    </div>
    <div style="text-align:center">
      <div style="font-size:1.6rem;font-weight:800"><?= $stats['total_files'] ?></div>
      <div style="font-size:0.82rem;opacity:0.75">Files</div>
    </div>
    <div style="text-align:center">
      <div style="font-size:1.6rem;font-weight:800"><?= $stats['total_videos'] ?></div>
      <div style="font-size:0.82rem;opacity:0.75">Videos</div>
    </div>
  </div>
</div>

<!-- Main Content -->
<div class="content-wrap">

  <div class="section-header">
    <div class="section-title">📁 Browse Library</div>
  </div>

  <?php if (empty($rootFolders)): ?>
    <div class="empty-state">
      <div class="empty-state-icon">📭</div>
      <h2>Library is empty</h2>
      <p>No content has been added yet. Check back soon!</p>
    </div>
  <?php else: ?>
    <div class="folder-grid">
      <?php foreach ($rootFolders as $folder): ?>
        <a href="<?= APP_URL ?>/browse.php?id=<?= $folder['id'] ?>" class="folder-card">
          <div class="folder-card-icon">📁</div>
          <div class="folder-card-name"><?= sanitize($folder['name']) ?></div>
          <div class="folder-card-meta">
            <?php if ($folder['subfolder_count'] > 0): ?>
              <span>📂 <?= $folder['subfolder_count'] ?> folders</span>
            <?php endif; ?>
            <?php if ($folder['file_count'] > 0): ?>
              <span>📄 <?= $folder['file_count'] ?> files</span>
            <?php endif; ?>
            <?php if (!$folder['subfolder_count'] && !$folder['file_count']): ?>
              <span>Empty</span>
            <?php endif; ?>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

</div>

<?php require_once APP_ROOT . '/student/partials/footer.php'; ?>
