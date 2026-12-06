<?php
/**
 * PPDB MA Subhanah Subah — Keluar dari admin
 */
session_start();
require_once __DIR__ . '/../config.php';

if (!empty($_SESSION['admin_username'])) {
    log_admin('Logout', 'Logout.');
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']);
}
session_destroy();
header('Location: login.php');
exit;
