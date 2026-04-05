<?php
// ============================================================
// search.php — Public Search Results (Student View)
// ============================================================

define('APP_ROOT', __DIR__);
require_once APP_ROOT . '/config/config.php';
require_once APP_ROOT . '/config/db.php';
require_once APP_ROOT . '/includes/functions.php';

$query     = trim($_GET['q'] ?? '');
$pageTitle = $query ? 'Search: ' . $query : 'Search';
$results   = ['folders' => [], 'files' => []];
$totalCount = 0;

if (strlen($query) >= 2) {
    $results    = searchContent($query);
    $totalCount = count($results['folders']) + count($results['files']);
}

require_once APP_ROOT . '/student/partials/header.php';
?>

<!-- Breadcrumb -->
<div class="breadcrumb-wrap">
  <nav class="breadcrumb">
    <a href="<?= APP_URL ?>">🏠 Home</a>
    <span class="sep">›</span>
    <span class="current">Search</span>
  </nav>
</div>

<div class="content-wrap">

  <!-- Search Bar (prominent on this page) -->
  <div style="max-width:600px;margin:0 auto 36px">
    <form id="search-form" action="<?= APP_URL ?>/search.php" method="GET" style="position:relative">
      <span style="position:absolute;left:18px;top:50%;transform:translateY(-50%);font-size:1.2rem">🔍</span>
      <input type="text" name="q" value="<?= sanitize($query) ?>"
             placeholder="Search videos, files, folders…"
             style="width:100%;padding:14px 18px 14px 48px;border-radius:50px;border:2px solid var(--border-dark);background:var(--bg-white);font-family:var(--font-body);font-size:1rem;color:var(--text-dark);transition:border-color 0.2s"
             onfocus="this.style.borderColor='var(--accent)'" onblur="this.style.borderColor='var(--border-dark)'"
             autofocus>
    </form>
  </div>

  <?php if (!$query): ?>
    <div class="empty-state">
      <div class="empty-state-icon">🔍</div>
      <h2>Search the Library</h2>
      <p>Enter a keyword to search across all folders and files.</p>
    </div>

  <?php elseif ($totalCount === 0): ?>
    <div class="empty-state">
      <div class="empty-state-icon">😕</div>
      <h2>No results for "<?= sanitize($query) ?>"</h2>
      <p>Try different keywords or browse the folders below.</p>
      <a href="<?= APP_URL ?>" style="display:inline-block;margin-top:16px;padding:10px 24px;background:var(--accent);color:#fff;border-radius:8px;font-weight:600;font-size:0.9rem">Browse Library</a>
    </div>

  <?php else: ?>

    <div class="search-results-header">
      <div class="search-query-label">
        Results for <span>"<?= sanitize($query) ?>"</span>
      </div>
      <div class="result-count"><?= $totalCount ?> result<?= $totalCount !== 1 ? 's' : '' ?> found</div>
    </div>

    <!-- Folder Results -->
    <?php if (!empty($results['folders'])): ?>
      <div class="section-header">
        <div class="section-title">📁 Folders (<?= count($results['folders']) ?>)</div>
      </div>
      <div class="folder-grid" style="margin-bottom:36px">
        <?php foreach ($results['folders'] as $f): ?>
          <a href="<?= APP_URL ?>/browse.php?id=<?= $f['id'] ?>" class="folder-card">
            <div class="folder-card-icon">📁</div>
            <div class="folder-card-name"><?= sanitize($f['name']) ?></div>
            <?php if ($f['description']): ?>
              <div class="folder-card-meta"><?= sanitize(mb_strimwidth($f['description'], 0, 60, '…')) ?></div>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <!-- File Results -->
    <?php if (!empty($results['files'])): ?>
      <div class="section-header">
        <div class="section-title">🗂 Files (<?= count($results['files']) ?>)</div>
      </div>
      <div class="files-grid">
        <?php foreach ($results['files'] as $file):
          $fileUrl     = APP_URL . '/uploads/' . $file['file_path'];
          $displayName = $file['title'] ?: $file['original_name'];
        ?>
          <div class="file-card">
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
            <div class="file-card-body">
              <div class="file-card-name"><?= sanitize($displayName) ?></div>
              <div style="font-size:0.78rem;color:var(--text-light);margin-top:4px">
                in <a href="<?= APP_URL ?>/browse.php?id=<?= $file['folder_id'] ?>"><?= sanitize($file['folder_name']) ?></a>
              </div>
              <div class="file-card-meta" style="margin-top:8px">
                <span class="file-type-pill pill-<?= $file['file_type'] ?>"><?= $file['file_type'] ?></span>
                <span class="file-size"><?= formatBytes((int)$file['file_size']) ?></span>
              </div>
            </div>
            <div class="file-actions">
              <?php if (in_array($file['file_type'], ['video','image','pdf'])): ?>
                <button class="btn-view"
                  onclick="openFile('<?= $file['file_type'] ?>','<?= $fileUrl ?>','<?= addslashes(sanitize($displayName)) ?>','<?= $file['mime_type'] ?>')">
                  <?= $file['file_type'] === 'video' ? '▶ Play' : '👁 View' ?>
                </button>
              <?php endif; ?>
              <a href="<?= APP_URL ?>/download.php?id=<?= $file['id'] ?>" class="btn-download">⬇ Download</a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  <?php endif; ?>
</div>

<?php require_once APP_ROOT . '/student/partials/footer.php'; ?>
