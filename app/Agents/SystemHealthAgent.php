<?php
declare(strict_types=1);

namespace App\Agents;

use App\Helpers\Database;
use App\Services\SettingsService;

class SystemHealthAgent extends BaseAgent
{
    public function getName(): string
    {
        return 'SystemHealthAgent';
    }

    public function getHealthReport(): array
    {
        $checks = [];

        // Database connectivity
        try {
            $pdo = Database::getInstance();
            $pdo->query('SELECT 1');
            $checks['database'] = ['status' => 'healthy', 'detail' => 'Connected to MySQL'];
        } catch (\Throwable $e) {
            $checks['database'] = ['status' => 'critical', 'detail' => 'Database unreachable'];
            return ['overall' => 'critical', 'checks' => $checks];
        }

        // Cron recency
        $lastCron = (string)SettingsService::get('last_cron_run_at', '');
        if ($lastCron === '') {
            $checks['cron'] = ['status' => 'warning', 'detail' => 'Cron has not executed yet'];
        } else {
            $ageSec = time() - strtotime($lastCron);
            if ($ageSec <= 180) {
                $checks['cron'] = ['status' => 'healthy', 'detail' => "Last run {$ageSec}s ago"];
            } elseif ($ageSec <= 900) {
                $checks['cron'] = ['status' => 'warning', 'detail' => "Delayed ({$ageSec}s ago)"];
            } else {
                $checks['cron'] = ['status' => 'critical', 'detail' => "Stale ({$ageSec}s ago)"];
            }
        }

        // Disk space
        $freeBytes = @disk_free_space(STORAGE_PATH);
        $totalBytes = @disk_total_space(STORAGE_PATH);
        if ($freeBytes !== false && $totalBytes > 0) {
            $freeMb = round($freeBytes / 1048576, 1);
            $pctFree = round(($freeBytes / $totalBytes) * 100, 1);
            $checks['disk'] = [
                'status' => ($freeMb < 500 || $pctFree < 2) ? 'critical' : (($freeMb < 2048 || $pctFree < 5) ? 'warning' : 'healthy'),
                'detail' => "{$freeMb} MB free ({$pctFree}%)",
            ];
        }

        // Queue status
        $pendingEmails = (int)$pdo->query('SELECT COUNT(*) FROM email_queue WHERE status = "pending"')->fetchColumn();
        $failedEmails = (int)$pdo->query('SELECT COUNT(*) FROM email_queue WHERE status IN ("failed", "uncertain")')->fetchColumn();
        $failedJobs = (int)$pdo->query('SELECT COUNT(*) FROM automation_jobs WHERE status = "failed"')->fetchColumn();

        $checks['queue'] = [
            'status' => ($failedEmails > 10 || $failedJobs > 5) ? 'warning' : 'healthy',
            'detail' => "{$pendingEmails} pending emails, {$failedEmails} failed/uncertain emails, {$failedJobs} failed jobs",
        ];

        // Storage writability
        $writable = is_writable(STORAGE_PATH . '/invoices') && is_writable(STORAGE_PATH . '/uploads') && is_writable(STORAGE_PATH . '/backups');
        $checks['storage'] = [
            'status' => $writable ? 'healthy' : 'critical',
            'detail' => $writable ? 'Storage directories writable' : 'One or more storage directories are not writable',
        ];

        $overall = 'healthy';
        foreach ($checks as $c) {
            if ($c['status'] === 'critical') {
                $overall = 'critical';
                break;
            }
            if ($c['status'] === 'warning') {
                $overall = 'warning';
            }
        }

        return ['overall' => $overall, 'checks' => $checks];
    }
}
