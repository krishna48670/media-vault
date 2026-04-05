<?php
// ============================================================
// admin/logout.php
// ============================================================

define('APP_ROOT', dirname(__DIR__));
require_once APP_ROOT . '/config/config.php';
require_once APP_ROOT . '/includes/functions.php';
require_once APP_ROOT . '/includes/auth.php';

startSecureSession();
adminLogout();
redirect(APP_URL . '/admin/login.php');
