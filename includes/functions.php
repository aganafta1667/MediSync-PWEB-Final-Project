<?php
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
require_once __DIR__ . '/../config/database.php';

const HARI = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
const HARI_SQL = "'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'";

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url($p = '') { return BASE_URL . '/' . ltrim($p, '/'); }
function redirect($p) { header('Location: ' . url($p)); exit; }
function user() { return $_SESSION['user'] ?? null; }
function jam($t) { return substr((string)$t, 0, 5); }
function tgl($d) { return $d ? date('d-m-Y', strtotime($d)) : '-'; }

function flash($type = null, $msg = null) {
    if ($type) { $_SESSION['flash'] = [$type, $msg]; return null; }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function csrf() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf() . '">'; }
function csrf_check() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(403);
        die('Token CSRF tidak valid.');
    }
}

function require_login($role = null) {
    if (!user()) redirect('login.php');
    if ($role && user()['role'] !== $role) {
        http_response_code(403);
        die('Akses ditolak.');
    }
}

// ---- Helper prepared statement ----
function q($sql, $types = '', $params = []) {
    global $db;
    $st = $db->prepare($sql);
    if ($types !== '') $st->bind_param($types, ...$params);
    $st->execute();
    return $st;
}
function all($sql, $types = '', $params = []) {
    return q($sql, $types, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
}
function one($sql, $types = '', $params = []) {
    $r = all($sql, $types, $params);
    return $r[0] ?? null;
}

function badge($s) {
    $c = ['Menunggu' => 'menunggu', 'Selesai' => 'selesai', 'Batal' => 'batal'];
    return '<span class="status status-' . ($c[$s] ?? 'menunggu') . '">' . e($s) . '</span>';
}

function valid_username(string $username): bool {
    return preg_match('/^[A-Za-z0-9_.]{4,30}$/', $username) === 1;
}

function exceeds_max(string $value, int $max): bool {
    return mb_strlen($value, 'UTF-8') > $max;
}

function handle_db_exception(mysqli_sql_exception $e, string $fallbackMessage = 'Terjadi kesalahan pada database. Silakan coba lagi.'): string {
    error_log('Database error [' . $e->getCode() . ']: ' . $e->getMessage());
    if ((int)$e->getCode() === 1062) {
        return 'Data sudah terdaftar (duplikat). Silakan gunakan nilai lain.';
    }
    return $fallbackMessage;
}

if (PHP_SAPI !== 'cli') {
    set_exception_handler(static function (Throwable $e): void {
        if ($e instanceof mysqli_sql_exception) {
            error_log('Uncaught mysqli_sql_exception [' . $e->getCode() . ']: ' . $e->getMessage());
            if (!headers_sent()) {
                http_response_code(500);
                header('Content-Type: text/html; charset=UTF-8');
            }
            echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Kesalahan Server</title></head><body><h1>500 - Kesalahan Server</h1><p>Terjadi kesalahan pada database. Silakan coba lagi nanti.</p></body></html>';
            exit;
        }
        throw $e;
    });
}
