<?php
declare(strict_types=1);

use App\Helpers\Env;

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
define('STORAGE_PATH', BASE_PATH . '/storage');
define('PUBLIC_PATH', BASE_PATH . '/public');
define('TEMPLATE_PATH', BASE_PATH . '/templates');
define('DB_PATH', BASE_PATH . '/database');

require_once BASE_PATH . '/vendor/autoload.php';

Env::load(BASE_PATH . '/.env');

date_default_timezone_set('UTC');

$isDebug = Env::bool('APP_DEBUG', false);
if ($isDebug) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
}

ini_set('log_errors', '1');
ini_set('error_log', STORAGE_PATH . '/logs/php_errors.log');

// Global helper functions
if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}

if (!function_exists('base_url')) {
    function base_url(string $path = ''): string
    {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
        $scheme = $isHttps ? 'https' : 'http';

        // On Render or when current host is set, prefer current origin if APP_URL mismatches host
        $configured = rtrim((string)Env::get('APP_URL', ''), '/');
        if ($configured !== '' && ($host === '' || str_contains($configured, $host))) {
            return $configured . ($path !== '' ? '/' . ltrim($path, '/') : '');
        }
        if ($host !== '' && !str_contains($host, 'localhost') && !str_contains($host, '127.0.0.1')) {
            return $scheme . '://' . $host . ($path !== '' ? '/' . ltrim($path, '/') : '');
        }
        if ($configured !== '') {
            return $configured . ($path !== '' ? '/' . ltrim($path, '/') : '');
        }
        $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        return $scheme . '://' . ($host ?: 'localhost') . $scriptDir . ($path !== '' ? '/' . ltrim($path, '/') : '');
    }
}

if (!function_exists('redirect')) {
    function redirect(string $path): never
    {
        $url = str_starts_with($path, 'http') ? $path : base_url($path);
        header('Location: ' . $url);
        exit;
    }
}
