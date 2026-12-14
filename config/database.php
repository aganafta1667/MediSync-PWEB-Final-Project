<?php
/**
 * Konfigurasi koneksi database dan BASE_URL.
 * Untuk menimpa pengaturan lokal tanpa mengubah file ini, buat config/database.local.php
 * yang mengembalikan array (['host' => ..., 'username' => ..., 'password' => ..., 'database' => ..., 'base_url' => ...])
 * atau mendefinisikan variabel ($host, $username, $password, $database, $base_url) / konstanta BASE_URL.
 */
$dbConfig = (static function (): array {
    $config = [
        'host'     => 'localhost',
        'username' => 'root',
        'password' => '',
        'database' => 'db_klinik',
        'base_url' => null,
    ];

    $localFile = __DIR__ . '/database.local.php';
    if (file_exists($localFile)) {
        $returned = require $localFile;
        if (is_array($returned)) {
            $config = array_merge($config, $returned);
        }

        foreach (['host', 'username', 'password', 'database', 'base_url'] as $key) {
            if (isset($$key)) {
                $config[$key] = $$key;
            }
        }
    }

    return $config;
})();

if (!defined('BASE_URL')) {
    if ($dbConfig['base_url'] !== null) {
        define('BASE_URL', rtrim((string)$dbConfig['base_url'], '/'));
    } else {
        $detectedBaseUrl = '';
        $docRootRaw = $_SERVER['DOCUMENT_ROOT'] ?? '';
        if ($docRootRaw !== '') {
            $appRoot = realpath(dirname(__DIR__));
            $docRoot = realpath($docRootRaw);
            if ($appRoot !== false && $docRoot !== false) {
                $appRoot = rtrim(str_replace('\\', '/', $appRoot), '/');
                $docRoot = rtrim(str_replace('\\', '/', $docRoot), '/');
                $prefix = $docRoot . '/';
                $isWindows = (DIRECTORY_SEPARATOR === '\\');

                $isSameRoot = $isWindows
                    ? (strcasecmp($appRoot, $docRoot) === 0)
                    : ($appRoot === $docRoot);
                $isInsideDocRoot = $isWindows
                    ? (strncasecmp($appRoot, $prefix, strlen($prefix)) === 0)
                    : (strncmp($appRoot, $prefix, strlen($prefix)) === 0);

                if ($isSameRoot) {
                    $detectedBaseUrl = '';
                } elseif ($isInsideDocRoot) {
                    $detectedBaseUrl = rtrim(substr($appRoot, strlen($docRoot)), '/');
                }
            }
        }
        define('BASE_URL', $detectedBaseUrl);
        unset($detectedBaseUrl, $docRootRaw, $appRoot, $docRoot, $prefix, $isWindows, $isSameRoot, $isInsideDocRoot);
    }
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $db = new mysqli(
        $dbConfig['host'],
        $dbConfig['username'],
        $dbConfig['password'],
        $dbConfig['database']
    );
    $db->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    die('Koneksi database gagal. Pastikan MySQL aktif dan database.sql sudah di-import.');
}
unset($dbConfig);
