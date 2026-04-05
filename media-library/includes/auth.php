<?php
// ============================================================
// includes/auth.php — Authentication Helpers
// ============================================================

defined('APP_ROOT') || require_once __DIR__ . '/../config/config.php';
require_once APP_ROOT . '/config/db.php';

function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path'     => '/',
            'secure'   => isset($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function isAdminLoggedIn(): bool
{
    return !empty($_SESSION['admin_id']) && !empty($_SESSION['admin_username']);
}

function requireAdminLogin(): void
{
    if (!isAdminLoggedIn()) {
        redirect(APP_URL . '/admin/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    }
}

function adminLogin(string $username, string $password): array
{
    $user = Database::fetchOne(
        'SELECT * FROM admin_users WHERE (username = ? OR email = ?) AND is_active = 1',
        [$username, $username]
    );

    if (!$user || !password_verify($password, $user['password'])) {
        return ['success' => false, 'message' => 'Invalid credentials. Please try again.'];
    }

    // Regenerate session ID to prevent fixation
    session_regenerate_id(true);

    $_SESSION['admin_id']       = $user['id'];
    $_SESSION['admin_username'] = $user['username'];
    $_SESSION['admin_name']     = $user['full_name'];
    $_SESSION['admin_role']     = $user['role'];
    $_SESSION['csrf_token']     = generateToken();

    // Update last login
    Database::execute('UPDATE admin_users SET last_login = NOW() WHERE id = ?', [$user['id']]);

    return ['success' => true, 'user' => $user];
}

function adminLogout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}

function currentAdmin(): ?array
{
    if (!isAdminLoggedIn()) return null;
    return Database::fetchOne('SELECT * FROM admin_users WHERE id = ?', [$_SESSION['admin_id']]);
}

function isSuperAdmin(): bool
{
    return ($_SESSION['admin_role'] ?? '') === 'super_admin';
}
