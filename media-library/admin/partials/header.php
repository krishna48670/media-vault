<?php
// ============================================================
// admin/partials/header.php — Shared Admin Header
// ============================================================

// Variables expected from including page:
// $pageTitle (string)
// $activePage (string): 'dashboard' | 'folders' | 'files' | 'settings'

defined('APP_ROOT') || define('APP_ROOT', dirname(dirname(__DIR__)));
require_once APP_ROOT . '/config/config.php';
require_once APP_ROOT . '/config/db.php';
require_once APP_ROOT . '/includes/functions.php';
require_once APP_ROOT . '/includes/auth.php';

startSecureSession();
requireAdminLogin();
ensureToken();

$adminName   = $_SESSION['admin_name'] ?? 'Admin';
$adminRole   = $_SESSION['admin_role'] ?? 'admin';
$adminInitial = strtoupper(substr($adminName, 0, 1));

// Quick stats for sidebar
$totalFolders = Database::fetchOne('SELECT COUNT(*) AS c FROM folders')['c'] ?? 0;
$totalFiles   = Database::fetchOne('SELECT COUNT(*) AS c FROM files WHERE is_active=1')['c'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= sanitize($pageTitle ?? 'Dashboard') ?> — <?= APP_NAME ?> Admin</title>
  <?= csrfMeta() ?>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/admin.css">
  <script>window.APP_URL = '<?= APP_URL ?>';</script>
</head>
<body>
<div class="admin-layout">

  <!-- Sidebar -->
  <aside class="sidebar">
    <div class="sidebar-logo">
      <div class="logo-icon">📚</div>
      <span class="logo-text"><?= APP_NAME ?></span>
    </div>

    <nav class="sidebar-nav">
      <div class="nav-section-label">Main</div>

      <a href="<?= APP_URL ?>/admin/dashboard.php" class="nav-item <?= ($activePage??'') === 'dashboard' ? 'active' : '' ?>">
        <span class="nav-icon">⊞</span> Dashboard
      </a>
      <a href="<?= APP_URL ?>/admin/folders.php" class="nav-item <?= ($activePage??'') === 'folders' ? 'active' : '' ?>">
        <span class="nav-icon">📁</span> Folders
        <span class="nav-badge"><?= $totalFolders ?></span>
      </a>
      <a href="<?= APP_URL ?>/admin/files.php" class="nav-item <?= ($activePage??'') === 'files' ? 'active' : '' ?>">
        <span class="nav-icon">🗂</span> All Files
        <span class="nav-badge"><?= $totalFiles ?></span>
      </a>

      <div class="nav-section-label" style="margin-top:12px">System</div>
      <a href="<?= APP_URL ?>" target="_blank" class="nav-item">
        <span class="nav-icon">👁</span> Student View
      </a>
      <a href="<?= APP_URL ?>/admin/settings.php" class="nav-item <?= ($activePage??'') === 'settings' ? 'active' : '' ?>">
        <span class="nav-icon">⚙</span> Settings
      </a>
    </nav>

    <div class="sidebar-footer">
      <div class="admin-info">
        <div class="admin-avatar"><?= $adminInitial ?></div>
        <div class="admin-details">
          <div class="admin-name"><?= sanitize($adminName) ?></div>
          <div class="admin-role"><?= sanitize(str_replace('_',' ', $adminRole)) ?></div>
        </div>
        <a href="<?= APP_URL ?>/admin/logout.php" class="logout-btn" title="Logout">⏻</a>
      </div>
    </div>
  </aside>

  <!-- Main Content -->
  <main class="main-content">
    <!-- Topbar -->
    <div class="topbar">
      <button id="sidebar-toggle" style="background:none;border:none;color:var(--text-secondary);font-size:1.2rem;display:none;padding:4px 8px" class="mobile-only">☰</button>
      <div class="topbar-title"><?= sanitize($pageTitle ?? 'Dashboard') ?></div>

      <div class="topbar-search" style="position:relative">
        <span class="search-icon">🔍</span>
        <input type="text" id="search-input" placeholder="Search folders &amp; files…">
        <div class="search-dropdown" id="search-dropdown"></div>
      </div>
    </div>

    <!-- Page Body starts here — included file continues below -->
    <div class="page-body">
