<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';

use App\Helpers\Auth;
use App\Helpers\Router;
use App\Helpers\Security;

Security::sendSecurityHeaders();
Auth::startSession();

$uriPath = '/';
if (isset($_GET['url'])) {
    $uriPath = '/' . ltrim((string)$_GET['url'], '/');
} else {
    $reqUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    if ($scriptDir !== '' && $scriptDir !== '/' && str_starts_with($reqUri, $scriptDir)) {
        $reqUri = substr($reqUri, strlen($scriptDir));
    }
    $uriPath = $reqUri ?: '/';
}

// Redirect to installer if neither .env nor container DB_DATABASE env var is configured
if (!is_file(BASE_PATH . '/.env') && !\App\Helpers\Env::get('DB_DATABASE') && !str_starts_with($uriPath, '/install')) {
    redirect('/install');
}

$router = new Router();
require_once BASE_PATH . '/routes/web.php';

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $uriPath);
