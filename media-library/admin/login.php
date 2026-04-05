<?php
// ============================================================
// admin/login.php — Admin Login Page
// ============================================================

define('APP_ROOT', dirname(__DIR__));
require_once APP_ROOT . '/config/config.php';
require_once APP_ROOT . '/config/db.php';
require_once APP_ROOT . '/includes/functions.php';
require_once APP_ROOT . '/includes/auth.php';

startSecureSession();

// Already logged in
if (isAdminLoggedIn()) {
    redirect(APP_URL . '/admin/dashboard.php');
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!$username || !$password) {
            $error = 'Please fill in all fields.';
        } else {
            $result = adminLogin($username, $password);
            if ($result['success']) {
                $redirect = $_GET['redirect'] ?? APP_URL . '/admin/dashboard.php';
                redirect($redirect);
            } else {
                $error = $result['message'];
            }
        }
    }
}

ensureToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login — <?= APP_NAME ?></title>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/admin.css">
</head>
<body>
<div class="login-page">
  <div class="login-box">

    <div class="login-logo">
      <div class="logo-icon">📚</div>
      <h1><?= APP_NAME ?></h1>
      <p>Admin Panel — Sign in to continue</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-danger">⚠ <?= sanitize($error) ?></div>
    <?php endif; ?>

    <?php if ($flash = getFlash('success')): ?>
      <div class="alert alert-success">✓ <?= sanitize($flash) ?></div>
    <?php endif; ?>

    <form method="POST" action="" novalidate>
      <?= csrfField() ?>

      <div class="form-group">
        <label class="form-label" for="username">Username or Email</label>
        <input type="text" id="username" name="username" class="form-control"
               placeholder="admin" value="<?= sanitize($_POST['username'] ?? '') ?>"
               autocomplete="username" required autofocus>
      </div>

      <div class="form-group">
        <label class="form-label" for="password">Password</label>
        <input type="password" id="password" name="password" class="form-control"
               placeholder="••••••••" autocomplete="current-password" required>
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%;margin-top:8px;justify-content:center;padding:12px">
        Sign In →
      </button>
    </form>

    <p style="text-align:center;margin-top:20px;font-size:0.8rem;color:var(--text-muted)">
      <a href="<?= APP_URL ?>">← Back to Library</a>
    </p>

  </div>
</div>
</body>
</html>
