<?php
// ============================================================
// admin/settings.php — Admin Settings
// ============================================================

define('APP_ROOT', dirname(__DIR__));
$pageTitle  = 'Settings';
$activePage = 'settings';
require_once __DIR__ . '/partials/header.php';

$admin  = currentAdmin();
$error  = '';
$success = '';

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    if (!verifyToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $current  = $_POST['current_password'] ?? '';
        $new      = $_POST['new_password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        if (!$current || !$new || !$confirm) {
            $error = 'All fields are required.';
        } elseif (strlen($new) < 8) {
            $error = 'New password must be at least 8 characters.';
        } elseif ($new !== $confirm) {
            $error = 'Passwords do not match.';
        } elseif (!password_verify($current, $admin['password'])) {
            $error = 'Current password is incorrect.';
        } else {
            $hash = password_hash($new, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
            Database::execute('UPDATE admin_users SET password = ? WHERE id = ?', [$hash, $admin['id']]);
            $success = 'Password updated successfully.';
            logActivity('change_password', 'admin_user', $admin['id']);
        }
    }
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    if (!verifyToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        if (!$fullName || !$email) {
            $error = 'Name and email are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email address.';
        } else {
            Database::execute(
                'UPDATE admin_users SET full_name = ?, email = ? WHERE id = ?',
                [$fullName, $email, $admin['id']]
            );
            $_SESSION['admin_name'] = $fullName;
            $success = 'Profile updated.';
            $admin   = currentAdmin(); // refresh
        }
    }
}

// Storage stats
$storageUsed = Database::fetchOne('SELECT COALESCE(SUM(file_size),0) AS total FROM files WHERE is_active=1')['total'] ?? 0;
$fileCount   = Database::fetchOne('SELECT COUNT(*) AS c FROM files WHERE is_active=1')['c'] ?? 0;
?>

<?php if ($error): ?>
  <div class="alert alert-danger">⚠ <?= sanitize($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
  <div class="alert alert-success">✓ <?= sanitize($success) ?></div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:24px">

  <!-- Profile -->
  <div class="card">
    <div class="card-header"><span class="card-title">👤 Profile</span></div>
    <div class="card-body">
      <form method="POST" novalidate>
        <?= csrfField() ?>
        <input type="hidden" name="update_profile" value="1">
        <div class="form-group">
          <label class="form-label">Full Name</label>
          <input type="text" name="full_name" class="form-control" value="<?= sanitize($admin['full_name']) ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" value="<?= sanitize($admin['email']) ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Username</label>
          <input type="text" class="form-control" value="<?= sanitize($admin['username']) ?>" disabled style="opacity:.6">
        </div>
        <div class="form-group">
          <label class="form-label">Role</label>
          <input type="text" class="form-control" value="<?= sanitize(str_replace('_',' ',ucwords($admin['role'],'_'))) ?>" disabled style="opacity:.6">
        </div>
        <button type="submit" class="btn btn-primary">Save Profile</button>
      </form>
    </div>
  </div>

  <!-- Password -->
  <div class="card">
    <div class="card-header"><span class="card-title">🔒 Change Password</span></div>
    <div class="card-body">
      <form method="POST" novalidate>
        <?= csrfField() ?>
        <input type="hidden" name="change_password" value="1">
        <div class="form-group">
          <label class="form-label">Current Password</label>
          <input type="password" name="current_password" class="form-control" autocomplete="current-password">
        </div>
        <div class="form-group">
          <label class="form-label">New Password</label>
          <input type="password" name="new_password" class="form-control" autocomplete="new-password">
        </div>
        <div class="form-group">
          <label class="form-label">Confirm New Password</label>
          <input type="password" name="confirm_password" class="form-control" autocomplete="new-password">
        </div>
        <button type="submit" class="btn btn-primary">Update Password</button>
      </form>
    </div>
  </div>

  <!-- Storage Info -->
  <div class="card">
    <div class="card-header"><span class="card-title">💾 Storage</span></div>
    <div class="card-body">
      <div style="margin-bottom:16px">
        <div class="flex justify-between text-sm mb-4">
          <span class="text-muted">Used</span>
          <span class="fw-bold"><?= formatBytes((int)$storageUsed) ?></span>
        </div>
        <div class="flex justify-between text-sm mb-4">
          <span class="text-muted">Total Files</span>
          <span class="fw-bold"><?= $fileCount ?></span>
        </div>
        <div class="flex justify-between text-sm mb-4">
          <span class="text-muted">Max Upload Size</span>
          <span class="fw-bold"><?= formatBytes(MAX_FILE_SIZE) ?></span>
        </div>
        <div class="flex justify-between text-sm">
          <span class="text-muted">Upload Path</span>
          <span class="fw-bold text-sm" style="font-family:monospace;font-size:0.75rem">uploads/</span>
        </div>
      </div>
    </div>
  </div>

  <!-- App Info -->
  <div class="card">
    <div class="card-header"><span class="card-title">ℹ Application Info</span></div>
    <div class="card-body">
      <div class="flex justify-between text-sm mb-4">
        <span class="text-muted">App Name</span>
        <span class="fw-bold"><?= APP_NAME ?></span>
      </div>
      <div class="flex justify-between text-sm mb-4">
        <span class="text-muted">Version</span>
        <span class="fw-bold"><?= APP_VERSION ?></span>
      </div>
      <div class="flex justify-between text-sm mb-4">
        <span class="text-muted">PHP Version</span>
        <span class="fw-bold"><?= PHP_VERSION ?></span>
      </div>
      <div class="flex justify-between text-sm mb-4">
        <span class="text-muted">Database</span>
        <span class="fw-bold"><?= DB_NAME ?></span>
      </div>
      <div class="flex justify-between text-sm">
        <span class="text-muted">Last Login</span>
        <span class="fw-bold text-sm"><?= $admin['last_login'] ? (new DateTime($admin['last_login']))->format('M j, Y g:i A') : 'N/A' ?></span>
      </div>
    </div>
  </div>

</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
