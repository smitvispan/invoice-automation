<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\DateHelper;
use App\Helpers\View;
use PDO;

class InstallController
{
    public function index(): void
    {
        if (is_file(BASE_PATH . '/.env')) {
            redirect('/login');
        }
        $checks = [
            'php_version' => version_compare(PHP_VERSION, '8.2.0', '>='),
            'pdo_mysql' => extension_loaded('pdo_mysql'),
            'mbstring' => extension_loaded('mbstring'),
            'openssl' => extension_loaded('openssl'),
            'zip' => extension_loaded('zip'),
            'gd' => extension_loaded('gd'),
            'storage_writable' => is_writable(STORAGE_PATH),
        ];
        View::render('install.index', ['title' => 'Setup Wizard', 'checks' => $checks], 'auth');
    }

    public function run(): void
    {
        if (is_file(BASE_PATH . '/.env')) {
            redirect('/login');
        }

        $dbHost = trim($_POST['db_host'] ?? '127.0.0.1');
        $dbPort = trim($_POST['db_port'] ?? '3306');
        $dbName = trim($_POST['db_name'] ?? 'invoiceflow_ai');
        $dbUser = trim($_POST['db_user'] ?? 'root');
        $dbPass = (string)($_POST['db_pass'] ?? '');
        $appUrl = rtrim(trim($_POST['app_url'] ?? base_url()), '/');

        $adminName = trim($_POST['admin_name'] ?? 'Administrator');
        $adminEmail = strtolower(trim($_POST['admin_email'] ?? ''));
        $adminPass = (string)($_POST['admin_pass'] ?? '');

        if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL) || strlen($adminPass) < 8) {
            View::flash('danger', 'Please provide a valid admin email and a password of at least 8 characters.');
            redirect('/install');
        }

        try {
            $pdo = new PDO(
                "mysql:host={$dbHost};port={$dbPort};charset=utf8mb4",
                $dbUser,
                $dbPass,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
            $safeDb = preg_replace('/[^a-zA-Z0-9_]/', '', $dbName);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$safeDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `{$safeDb}`");

            $schema = file_get_contents(DB_PATH . '/migrations/001_create_schema.sql');
            $waSchema = file_get_contents(DB_PATH . '/migrations/002_add_whatsapp.sql');
            $seed = file_get_contents(DB_PATH . '/seeders/001_seed_defaults.sql');
            $pdo->exec($schema);
            $pdo->exec($waSchema);
            $pdo->exec($seed);

            $hash = password_hash($adminPass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('
                INSERT INTO users (role_id, name, email, password_hash, status, created_at, updated_at)
                VALUES (1, ?, ?, ?, "active", ?, ?)
                ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), name = VALUES(name)
            ');
            $stmt->execute([$adminName, $adminEmail, $hash, DateHelper::nowUtc(), DateHelper::nowUtc()]);

            $appKey = 'base64:' . base64_encode(random_bytes(32));
            $envContent = "APP_NAME=\"InvoiceFlow AI\"\n"
                . "APP_ENV=local\n"
                . "APP_DEBUG=false\n"
                . "APP_URL={$appUrl}\n"
                . "APP_TIMEZONE=Asia/Kolkata\n"
                . "APP_CURRENCY=INR\n"
                . "APP_KEY={$appKey}\n\n"
                . "DB_CONNECTION=mysql\n"
                . "DB_HOST={$dbHost}\n"
                . "DB_PORT={$dbPort}\n"
                . "DB_DATABASE={$safeDb}\n"
                . "DB_USERNAME={$dbUser}\n"
                . "DB_PASSWORD=\"{$dbPass}\"\n\n"
                . "SESSION_LIFETIME=7200\n"
                . "AUTOMATION_ENABLED=true\n"
                . "AUTOMATION_TEST_MODE=true\n"
                . "AUTOMATION_TEST_EMAIL={$adminEmail}\n";

            file_put_contents(BASE_PATH . '/.env', $envContent);
            @chmod(BASE_PATH . '/.env', 0600);

            View::flash('success', 'InvoiceFlow AI installed successfully! Please sign in.');
            redirect('/login');
        } catch (\Throwable $e) {
            View::flash('danger', 'Installation failed: ' . $e->getMessage());
            redirect('/install');
        }
    }
}
