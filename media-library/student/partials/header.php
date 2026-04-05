<?php
// ============================================================
// student/partials/header.php — Student View Header
// ============================================================

defined('APP_ROOT') || define('APP_ROOT', dirname(dirname(__DIR__)));
require_once APP_ROOT . '/config/config.php';
require_once APP_ROOT . '/config/db.php';
require_once APP_ROOT . '/includes/functions.php';

$searchQuery = trim($_GET['q'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= sanitize($pageTitle ?? APP_NAME) ?> — <?= APP_NAME ?></title>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/student.css">
</head>
<body>

<!-- Site Header -->
<header class="site-header">
  <div class="header-inner">
    <a href="<?= APP_URL ?>" class="site-logo">
      <div class="logo-icon">📚</div>
      <span><?= APP_NAME ?></span>
    </a>

    <form class="header-search" id="search-form" action="<?= APP_URL ?>/search.php" method="GET">
      <span class="search-icon">🔍</span>
      <input
        type="text"
        name="q"
        placeholder="Search videos, files, folders…"
        value="<?= sanitize($searchQuery) ?>"
        autocomplete="off"
      >
    </form>
  </div>
</header>
