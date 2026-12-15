
<?php
/**
 * Konfigurasi dasar aplikasi SiBata.
 */

$__root = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
$__doc  = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));

$__base = '';

if ($__doc !== '' && stripos($__root, $__doc) === 0) {
    $__base = rtrim(substr($__root, strlen($__doc)), '/');
}

define('BASE_URL', $__base);

unset($__root, $__doc, $__base);

date_default_timezone_set('Asia/Jakarta');

define('STOK_MENIPIS', 100);

// Mode produksi
define('APP_DEBUG', false);

if (APP_DEBUG) {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
    ini_set('log_errors', 1);
    error_reporting(E_ALL);
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}
