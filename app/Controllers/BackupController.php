<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Auth;
use App\Helpers\Database;
use App\Helpers\Security;
use App\Helpers\View;
use App\Services\BackupService;
use PDO;

class BackupController
{
    public function index(): void
    {
        $backups = Database::getInstance()->query('SELECT b.*, u.name AS created_by_name FROM backup_logs b LEFT JOIN users u ON u.id = b.created_by ORDER BY b.id DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC);
        View::render('backups.index', ['title' => 'Backup & Restore', 'backups' => $backups]);
    }

    public function create(): void
    {
        $type = $_POST['backup_type'] ?? 'database';
        $svc = new BackupService();
        $res = match ($type) {
            'invoices' => $svc->createInvoicesBackup(Auth::id()),
            'config' => $svc->createConfigBackup(Auth::id()),
            default => $svc->createDatabaseBackup(Auth::id()),
        };
        Auth::audit('backup.create', 'backup_logs', $res['id']);
        View::flash('success', "Backup created: {$res['filename']} (SHA-256 verified).");
        redirect('/backups');
    }

    public function download(string $id): void
    {
        $stmt = Database::getInstance()->prepare('SELECT * FROM backup_logs WHERE id = ? LIMIT 1');
        $stmt->execute([(int)$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            http_response_code(404);
            exit('Backup not found.');
        }
        $path = Security::safePath(STORAGE_PATH . '/backups', $row['filename']);
        if (!$path || !is_file($path)) {
            http_response_code(404);
            exit('Backup file missing.');
        }
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($path) . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    }

    public function verify(string $id): void
    {
        $ok = (new BackupService())->verifyIntegrity((int)$id);
        View::flash($ok ? 'success' : 'danger', $ok ? 'SHA-256 integrity check PASSED.' : 'SHA-256 integrity check FAILED.');
        redirect('/backups');
    }

    public function restore(string $id): void
    {
        try {
            (new BackupService())->restoreDatabaseBackup((int)$id, Auth::id());
            Auth::audit('backup.restore', 'backup_logs', (int)$id);
            View::flash('success', 'Database restored successfully (pre-restore safety backup was created).');
        } catch (\Throwable $e) {
            View::flash('danger', 'Restore failed: ' . $e->getMessage());
        }
        redirect('/backups');
    }
}
