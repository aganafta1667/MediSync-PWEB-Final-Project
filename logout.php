<?php
require_once __DIR__ . '/includes/functions.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirect(user() ? 'dashboard.php' : 'login.php');
}

$token = $_POST['csrf'] ?? '';
if (!is_string($token) || !hash_equals(csrf(), $token)) {
    flash('danger', 'Permintaan logout tidak valid. Silakan coba lagi.');
    redirect(user() ? 'dashboard.php' : 'login.php');
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires'  => time() - 42000,
        'path'     => $params['path'] ?: '/',
        'domain'   => $params['domain'] ?? '',
        'secure'   => (bool)($params['secure'] ?? false),
        'httponly' => (bool)($params['httponly'] ?? true),
        'samesite' => $params['samesite'] ?: 'Lax',
    ]);
}
session_destroy();

session_start();
session_regenerate_id(true);
flash('success', 'Anda telah keluar dari sistem.');
redirect('login.php');
