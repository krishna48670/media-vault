<?php
// ============================================================
// setup.php — One-time Installation Script
// DELETE THIS FILE after setup is complete!
// ============================================================

define('APP_ROOT', __DIR__);

// Prevent running in production if already set up
if (file_exists(__DIR__ . '/.installed')) {
    die('Setup already completed. Delete setup.php from your server.');
}

$step    = (int)($_POST['step'] ?? $_GET['step'] ?? 1);
$errors  = [];
$success = [];

// ── Step 1: Check Requirements ────────────────────────────────
$requirements = [
    'PHP >= 8.0'          => version_compare(PHP_VERSION, '8.0.0', '>='),
    'PDO Extension'       => extension_loaded('pdo'),
    'PDO MySQL'           => extension_loaded('pdo_mysql'),
    'FileInfo Extension'  => extension_loaded('fileinfo'),
    'mbstring Extension'  => extension_loaded('mbstring'),
    'GD Extension'        => extension_loaded('gd'),
    'uploads/ writable'   => is_writable(__DIR__ . '/uploads') || mkdir(__DIR__ . '/uploads', 0755, true),
    'config/ readable'    => is_readable(__DIR__ . '/config'),
];

// ── Step 2: Database Setup ────────────────────────────────────
$dbSuccess = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 2) {
    $dbHost = trim($_POST['db_host'] ?? 'localhost');
    $dbPort = trim($_POST['db_port'] ?? '3306');
    $dbName = trim($_POST['db_name'] ?? 'media_library');
    $dbUser = trim($_POST['db_user'] ?? '');
    $dbPass = $_POST['db_pass'] ?? '';

    if (!$dbUser) $errors[] = 'Database username is required.';

    if (empty($errors)) {
        try {
            $pdo = new PDO(
                "mysql:host={$dbHost};port={$dbPort};charset=utf8mb4",
                $dbUser, $dbPass,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
            // Create database
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `{$dbName}`");

            // Run SQL schema
            $sql = file_get_contents(__DIR__ . '/database.sql');
            // Remove CREATE DATABASE and USE statements (already done above)
            $sql = preg_replace('/^CREATE DATABASE.*?;/im', '', $sql);
            $sql = preg_replace('/^USE .*?;/im', '', $sql);

            foreach (array_filter(explode(';', $sql)) as $query) {
                $query = trim($query);
                if ($query) $pdo->exec($query);
            }

            // Write config
            $configContent = file_get_contents(__DIR__ . '/config/config.php');
            $configContent = str_replace("'localhost'", "'{$dbHost}'", $configContent);
            $configContent = str_replace("'3306'",     "'{$dbPort}'", $configContent);
            $configContent = str_replace("'media_library'", "'{$dbName}'", $configContent);
            $configContent = str_replace("'root'",     "'{$dbUser}'", $configContent);
            $configContent = str_replace("''",         "'{$dbPass}'", $configContent);
            file_put_contents(__DIR__ . '/config/config.php', $configContent);

            // Create admin user
            $adminUser = trim($_POST['admin_user'] ?? 'admin');
            $adminPass = $_POST['admin_pass'] ?? 'Admin@1234';
            $adminEmail = trim($_POST['admin_email'] ?? 'admin@example.com');
            $adminName = trim($_POST['admin_name'] ?? 'Administrator');
            $hash = password_hash($adminPass, PASSWORD_BCRYPT, ['cost' => 12]);

            $stmt = $pdo->prepare(
                "INSERT INTO admin_users (username, email, password, full_name, role)
                 VALUES (?, ?, ?, ?, 'super_admin')
                 ON DUPLICATE KEY UPDATE password = VALUES(password)"
            );
            $stmt->execute([$adminUser, $adminEmail, $hash, $adminName]);

            // Mark as installed
            file_put_contents(__DIR__ . '/.installed', date('Y-m-d H:i:s'));
            $dbSuccess = true;
            $step = 3;

        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>MediaVault Setup</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: system-ui, sans-serif; background: #0d0f14; color: #f0f2f8; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
    .setup-box { width: 100%; max-width: 560px; background: #1a1e28; border: 1px solid rgba(255,255,255,0.1); border-radius: 16px; padding: 40px; }
    h1 { font-size: 1.5rem; font-weight: 800; margin-bottom: 8px; }
    .step-label { font-size: 0.8rem; color: #6c63ff; font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 24px; }
    .req-item { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid rgba(255,255,255,0.07); font-size: 0.88rem; }
    .pass { color: #22c55e; } .fail { color: #ef4444; }
    .form-group { margin-bottom: 16px; }
    label { display: block; font-size: 0.82rem; color: #8892a4; margin-bottom: 6px; font-weight: 600; }
    input { width: 100%; background: #0d0f14; border: 1px solid rgba(255,255,255,0.12); border-radius: 8px; padding: 10px 14px; color: #f0f2f8; font-size: 0.9rem; }
    input:focus { outline: none; border-color: #6c63ff; }
    .btn { display: inline-block; padding: 12px 28px; background: #6c63ff; color: #fff; border: none; border-radius: 8px; font-size: 0.9rem; font-weight: 700; cursor: pointer; text-decoration: none; }
    .btn:hover { background: #5b53e8; }
    .error { background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.3); color: #ef4444; padding: 10px 14px; border-radius: 8px; font-size: 0.85rem; margin-bottom: 16px; }
    .success-box { text-align: center; }
    .success-icon { font-size: 4rem; margin-bottom: 16px; }
    p { color: #8892a4; font-size: 0.9rem; line-height: 1.6; margin-top: 12px; }
    .separator { border: none; border-top: 1px solid rgba(255,255,255,0.07); margin: 20px 0; }
  </style>
</head>
<body>
<div class="setup-box">
  <div class="step-label">📚 MediaVault — Installation</div>

  <?php if ($step === 1): ?>
    <h1>System Requirements</h1>
    <p>Checking your server environment…</p>
    <hr class="separator">
    <?php
    $allPass = true;
    foreach ($requirements as $label => $passes):
      if (!$passes) $allPass = false;
    ?>
      <div class="req-item">
        <span><?= $label ?></span>
        <span class="<?= $passes ? 'pass' : 'fail' ?>"><?= $passes ? '✓ OK' : '✗ Missing' ?></span>
      </div>
    <?php endforeach; ?>
    <hr class="separator">
    <?php if ($allPass): ?>
      <a href="?step=2" class="btn">Continue →</a>
    <?php else: ?>
      <div class="error">Please fix the issues above before continuing.</div>
    <?php endif; ?>

  <?php elseif ($step === 2): ?>
    <h1>Database Setup</h1>
    <p>Enter your database credentials and admin account details.</p>
    <hr class="separator">

    <?php foreach ($errors as $e): ?>
      <div class="error">⚠ <?= htmlspecialchars($e) ?></div>
    <?php endforeach; ?>

    <form method="POST" action="?step=2">
      <input type="hidden" name="step" value="2">
      <h3 style="font-size:0.85rem;text-transform:uppercase;letter-spacing:0.1em;color:#6c63ff;margin-bottom:12px">Database</h3>
      <div style="display:grid;grid-template-columns:2fr 1fr;gap:12px">
        <div class="form-group">
          <label>Host</label>
          <input type="text" name="db_host" value="localhost" required>
        </div>
        <div class="form-group">
          <label>Port</label>
          <input type="text" name="db_port" value="3306">
        </div>
      </div>
      <div class="form-group"><label>Database Name</label><input type="text" name="db_name" value="media_library" required></div>
      <div class="form-group"><label>Username</label><input type="text" name="db_user" value="root" required></div>
      <div class="form-group"><label>Password</label><input type="password" name="db_pass" placeholder="Leave blank if none"></div>

      <hr class="separator">
      <h3 style="font-size:0.85rem;text-transform:uppercase;letter-spacing:0.1em;color:#6c63ff;margin-bottom:12px">Admin Account</h3>
      <div class="form-group"><label>Full Name</label><input type="text" name="admin_name" value="System Administrator" required></div>
      <div class="form-group"><label>Username</label><input type="text" name="admin_user" value="admin" required></div>
      <div class="form-group"><label>Email</label><input type="email" name="admin_email" value="admin@example.com" required></div>
      <div class="form-group"><label>Password</label><input type="password" name="admin_pass" placeholder="Min 8 characters" required></div>

      <button type="submit" class="btn">Install →</button>
    </form>

  <?php elseif ($step === 3): ?>
    <div class="success-box">
      <div class="success-icon">🎉</div>
      <h1>Installation Complete!</h1>
      <p>MediaVault has been successfully installed. You can now log into the admin panel.</p>
      <hr class="separator">
      <p style="color:#ef4444;font-weight:600">⚠ IMPORTANT: Delete <code>setup.php</code> from your server immediately for security!</p>
      <hr class="separator">
      <a href="admin/login.php" class="btn" style="margin-right:12px">Go to Admin →</a>
      <a href="index.php" class="btn" style="background:#1a1e28;border:1px solid rgba(255,255,255,0.15)">View Library</a>
    </div>
  <?php endif; ?>

</div>
</body>
</html>
