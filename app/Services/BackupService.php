<?php
declare(strict_types=1);

namespace App\Services;

use App\Helpers\Database;
use App\Helpers\DateHelper;
use App\Helpers\Security;
use PDO;
use ZipArchive;

class BackupService
{
    public function createDatabaseBackup(?int $userId = null, string $notes = 'Manual database backup'): array
    {
        $pdo = Database::getInstance();
        $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

        $sql = "-- InvoiceFlow AI Database Backup\n-- Generated UTC: " . DateHelper::nowUtc() . "\n\n";
        $sql .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

        foreach ($tables as $table) {
            $createRow = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_ASSOC);
            $sql .= "DROP TABLE IF EXISTS `{$table}`;\n";
            $sql .= ($createRow['Create Table'] ?? '') . ";\n\n";

            $rows = $pdo->query("SELECT * FROM `{$table}`")->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($rows)) {
                $cols = array_map(static fn($c) => "`{$c}`", array_keys($rows[0]));
                $colList = implode(', ', $cols);
                foreach ($rows as $row) {
                    $vals = array_map(static function ($v) use ($pdo) {
                        if ($v === null) {
                            return 'NULL';
                        }
                        return $pdo->quote((string)$v);
                    }, array_values($row));
                    $sql .= "INSERT INTO `{$table}` ({$colList}) VALUES (" . implode(', ', $vals) . ");\n";
                }
                $sql .= "\n";
            }
        }
        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";

        $filename = 'db_backup_' . date('Ymd_His') . '.sql';
        $absPath = STORAGE_PATH . '/backups/' . $filename;
        file_put_contents($absPath, $sql);

        return $this->recordBackup('database', $filename, $absPath, $userId, $notes);
    }

    public function createInvoicesBackup(?int $userId = null): array
    {
        $filename = 'invoices_backup_' . date('Ymd_His') . '.zip';
        $absPath = STORAGE_PATH . '/backups/' . $filename;

        $zip = new ZipArchive();
        if ($zip->open($absPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Could not create zip archive.');
        }

        $invDir = STORAGE_PATH . '/invoices';
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($invDir, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if ($file->isFile() && strtolower($file->getExtension()) === 'pdf') {
                $localName = substr($file->getPathname(), strlen($invDir) + 1);
                $zip->addFile($file->getPathname(), $localName);
            }
        }
        $zip->close();

        return $this->recordBackup('invoices', $filename, $absPath, $userId, 'Invoice PDFs archive');
    }

    public function createConfigBackup(?int $userId = null): array
    {
        $pdo = Database::getInstance();
        $settings = $pdo->query('SELECT setting_group, setting_key, setting_value, value_type FROM system_settings')->fetchAll(PDO::FETCH_ASSOC);
        $company = $pdo->query('SELECT * FROM companies')->fetchAll(PDO::FETCH_ASSOC);

        $payload = [
            'exported_at_utc' => DateHelper::nowUtc(),
            'note' => 'Secrets such as APP_KEY, DB_PASSWORD, and SMTP passwords are excluded.',
            'system_settings' => $settings,
            'companies' => $company,
        ];

        $filename = 'config_backup_' . date('Ymd_His') . '.json';
        $absPath = STORAGE_PATH . '/backups/' . $filename;
        file_put_contents($absPath, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return $this->recordBackup('config', $filename, $absPath, $userId, 'Configuration backup (secrets excluded)');
    }

    private function recordBackup(string $type, string $filename, string $absPath, ?int $userId, string $notes): array
    {
        $hash = hash_file('sha256', $absPath) ?: '';
        $size = filesize($absPath) ?: 0;
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('
            INSERT INTO backup_logs (backup_type, filename, file_path, file_size_bytes, sha256_hash, status, created_by, notes, created_at)
            VALUES (?, ?, ?, ?, ?, "completed", ?, ?, ?)
        ');
        $stmt->execute([$type, $filename, $filename, $size, $hash, $userId, $notes, DateHelper::nowUtc()]);

        $this->enforceRetention();

        return [
            'id' => (int)$pdo->lastInsertId(),
            'filename' => $filename,
            'sha256' => $hash,
            'size' => $size,
        ];
    }

    public function verifyIntegrity(int $backupId): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT * FROM backup_logs WHERE id = ? LIMIT 1');
        $stmt->execute([$backupId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return false;
        }
        $path = Security::safePath(STORAGE_PATH . '/backups', $row['filename']);
        if (!$path || !is_file($path)) {
            return false;
        }
        $actual = hash_file('sha256', $path);
        return hash_equals((string)$row['sha256_hash'], (string)$actual);
    }

    public function restoreDatabaseBackup(int $backupId, ?int $userId = null): void
    {
        if (!$this->verifyIntegrity($backupId)) {
            throw new \RuntimeException('Backup integrity verification (SHA-256) failed or file missing.');
        }

        // Pre-restore safety backup
        $this->createDatabaseBackup($userId, "Pre-restore automatic backup before restoring #{$backupId}");

        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT * FROM backup_logs WHERE id = ? AND backup_type = "database" LIMIT 1');
        $stmt->execute([$backupId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new \RuntimeException('Database backup record not found.');
        }

        $path = Security::safePath(STORAGE_PATH . '/backups', $row['filename']);
        $sql = file_get_contents($path);
        if ($sql === false) {
            throw new \RuntimeException('Unable to read backup file.');
        }

        $pdo->exec($sql);
        $pdo->prepare('UPDATE backup_logs SET status = "restored" WHERE id = ?')->execute([$backupId]);
    }

    private function enforceRetention(): void
    {
        $days = (int)SettingsService::get('backup_retention_days', 30);
        if ($days <= 0) {
            return;
        }
        $cutoff = gmdate('Y-m-d H:i:s', time() - ($days * 86400));
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT id, filename FROM backup_logs WHERE created_at < ?');
        $stmt->execute([$cutoff]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $old) {
            $path = Security::safePath(STORAGE_PATH . '/backups', $old['filename']);
            if ($path && is_file($path)) {
                @unlink($path);
            }
            $pdo->prepare('DELETE FROM backup_logs WHERE id = ?')->execute([$old['id']]);
        }
    }
}
