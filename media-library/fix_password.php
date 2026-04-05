<?php
// ============================================================
// fix_password.php
// Is file ko media-library/ folder mein rakho
// Browser mein kholo: http://localhost/media-library/fix_password.php
// USE HONE KE BAAD IS FILE KO DELETE KARO!
// ============================================================

// Direct DB connection (no dependencies)
$host   = 'localhost';
$dbname = 'media_library';
$user   = 'root';
$pass   = '';  // XAMPP default = blank

// Naya password set karna hai
$newPassword = 'Admin@1234';

echo '<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Password Fix — MediaVault</title>
<style>
  body { font-family: monospace; background: #0d0f14; color: #f0f2f8; padding: 40px; max-width: 600px; margin: 0 auto; }
  h2   { color: #6c63ff; margin-bottom: 20px; }
  .box { background: #1a1e28; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; padding: 24px; margin-bottom: 16px; }
  .ok  { color: #22c55e; }
  .err { color: #ef4444; }
  .info{ color: #38bdf8; }
  pre  { background: #0d0f14; padding: 12px; border-radius: 8px; overflow-x:auto; font-size:0.85rem; margin-top:10px; }
  .btn { display:inline-block; margin-top:20px; padding:12px 28px; background:#6c63ff; color:#fff; text-decoration:none; border-radius:8px; font-weight:700; }
</style>
</head>
<body>
<h2>🔧 MediaVault — Password Fix Utility</h2>';

// ── Step 1: PHP Version ──────────────────────────────────────
echo '<div class="box">';
echo '<b class="info">Step 1: PHP Version Check</b>';
echo '<pre>PHP Version: ' . PHP_VERSION . '</pre>';
if (version_compare(PHP_VERSION, '8.0.0', '>=')) {
    echo '<span class="ok">✓ PHP 8.0+ — Good</span>';
} else {
    echo '<span class="err">⚠ PHP ' . PHP_VERSION . ' — Consider upgrading</span>';
}
echo '</div>';

// ── Step 2: Generate Hash ────────────────────────────────────
$hash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 10]);
echo '<div class="box">';
echo '<b class="info">Step 2: Generate Fresh Hash</b>';
echo '<pre>Password : ' . $newPassword . '
Hash     : ' . $hash . '</pre>';

// Verify the hash immediately
if (password_verify($newPassword, $hash)) {
    echo '<span class="ok">✓ Hash verified successfully — password_verify() works correctly</span>';
} else {
    echo '<span class="err">✗ Hash verification failed — PHP issue</span>';
}
echo '</div>';

// ── Step 3: Database Update ──────────────────────────────────
echo '<div class="box">';
echo '<b class="info">Step 3: Update Database</b>';

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
        $user, $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    echo '<pre>✓ Database connected successfully</pre>';

    // Check existing user
    $existing = $pdo->query("SELECT id, username, email, role, is_active, password FROM admin_users WHERE username = 'admin'")->fetch(PDO::FETCH_ASSOC);
    
    if ($existing) {
        echo '<pre>Found user:
  ID       : ' . $existing['id'] . '
  Username : ' . $existing['username'] . '
  Email    : ' . $existing['email'] . '
  Role     : ' . $existing['role'] . '
  Active   : ' . ($existing['is_active'] ? 'Yes' : 'No') . '
  Old Hash : ' . substr($existing['password'], 0, 30) . '...</pre>';

        // Update password
        $stmt = $pdo->prepare("UPDATE admin_users SET password = ?, is_active = 1 WHERE username = 'admin'");
        $stmt->execute([$hash]);
        
        $affected = $stmt->rowCount();
        echo '<span class="ok">✓ Password updated! Rows affected: ' . $affected . '</span>';

        // Double-check: re-fetch and verify
        $updated = $pdo->query("SELECT password FROM admin_users WHERE username = 'admin'")->fetch(PDO::FETCH_ASSOC);
        
        echo '<pre>New Hash in DB: ' . substr($updated['password'], 0, 30) . '...</pre>';
        
        if (password_verify($newPassword, $updated['password'])) {
            echo '<span class="ok">✓ VERIFIED: Password in DB matches "' . $newPassword . '"</span>';
        } else {
            echo '<span class="err">✗ Verification failed after update — something went wrong</span>';
        }

    } else {
        // User doesn't exist — INSERT fresh
        echo '<pre>⚠ Admin user not found — Creating fresh admin user...</pre>';
        
        $pdo->prepare("
            INSERT INTO admin_users (username, email, password, full_name, role, is_active)
            VALUES ('admin', 'admin@medialibrary.com', ?, 'System Administrator', 'super_admin', 1)
        ")->execute([$hash]);
        
        echo '<span class="ok">✓ Fresh admin user created!</span>';
    }

} catch (PDOException $e) {
    echo '<span class="err">✗ DB Error: ' . $e->getMessage() . '</span>';
    echo '<pre>Check:
1. XAMPP MySQL is running (green in control panel)
2. Database "media_library" exists in phpMyAdmin
3. DB_USER = root, DB_PASS = (blank) for XAMPP</pre>';
}
echo '</div>';

// ── Step 4: Instructions ─────────────────────────────────────
echo '<div class="box">';
echo '<b class="info">Step 4: Login Now</b>';
echo '<pre>URL      : http://localhost/media-library/admin/login.php
Username : admin
Password : Admin@1234</pre>';
echo '<a href="http://localhost/media-library/admin/login.php" class="btn">→ Go to Login</a>';
echo '</div>';

echo '<div class="box">';
echo '<b style="color:#f59e0b">⚠ SECURITY: Delete this file after use!</b>';
echo '<pre>Delete: C:\\xampp\\htdocs\\media-library\\fix_password.php</pre>';
echo '</div>';

echo '</body></html>';