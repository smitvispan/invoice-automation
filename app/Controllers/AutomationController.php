<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Agents\CommunicationAgent;
use App\Agents\ErrorRecoveryAgent;
use App\Agents\PaymentReminderAgent;
use App\Agents\SchedulerAgent;
use App\Helpers\Auth;
use App\Helpers\Database;
use App\Helpers\DateHelper;
use App\Helpers\View;
use App\Services\SettingsService;
use PDO;

class AutomationController
{
    public function index(): void
    {
        $pdo = Database::getInstance();
        $enabled = (bool)SettingsService::get('automation_enabled', true);
        $testMode = (bool)SettingsService::get('test_mode', true);
        $testEmail = (string)SettingsService::get('test_recipient_email', '');
        $lastCron = (string)SettingsService::get('last_cron_run_at', '');
        $nextCron = $lastCron ? gmdate('Y-m-d H:i:s', strtotime($lastCron) + 60) : '';

        $jobStats = $pdo->query('SELECT status, COUNT(*) AS cnt FROM automation_jobs GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
        $jobs = $pdo->query('SELECT * FROM automation_jobs ORDER BY id DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC);
        $agentLogs = $pdo->query('SELECT * FROM automation_logs ORDER BY id DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC);

        View::render('automation.index', [
            'title' => 'Automation Control Center',
            'enabled' => $enabled,
            'testMode' => $testMode,
            'testEmail' => $testEmail,
            'lastCron' => $lastCron,
            'nextCron' => $nextCron,
            'jobStats' => $jobStats,
            'jobs' => $jobs,
            'agentLogs' => $agentLogs,
        ]);
    }

    public function toggleAutomation(): void
    {
        $current = (bool)SettingsService::get('automation_enabled', true);
        SettingsService::set('automation', 'automation_enabled', !$current, 'boolean');
        Auth::audit('automation.toggle', 'system_settings', null, ['enabled' => $current], ['enabled' => !$current]);
        View::flash('info', 'Automation is now ' . (!$current ? 'ENABLED' : 'PAUSED') . '.');
        redirect('/automation');
    }

    public function setMode(): void
    {
        $testMode = ($_POST['mode'] ?? 'test') === 'test';
        $testEmail = trim((string)($_POST['test_recipient_email'] ?? ''));
        SettingsService::set('automation', 'test_mode', $testMode, 'boolean');
        if ($testEmail !== '') {
            SettingsService::set('automation', 'test_recipient_email', $testEmail, 'string');
        }
        Auth::audit('automation.mode', 'system_settings', null, null, ['test_mode' => $testMode]);
        View::flash('success', 'Automation delivery mode updated to ' . ($testMode ? 'TEST MODE' : 'PRODUCTION MODE') . '.');
        redirect('/automation');
    }

    public function runNow(): void
    {
        $rec = (new ErrorRecoveryAgent())->recoverInterruptedJobs();
        $sched = (new SchedulerAgent())->run();
        $rem = (new PaymentReminderAgent())->processDueReminders();
        $mail = (new CommunicationAgent())->processQueue(25);

        View::flash('success', "Scheduler run complete: {$sched['invoices_generated']} invoice(s) generated, {$rem} reminder(s) queued, {$mail['sent']} email(s) sent.");
        redirect('/automation');
    }

    public function retryJob(string $id): void
    {
        $pdo = Database::getInstance();
        $pdo->prepare('UPDATE automation_jobs SET status = "pending", attempts = 0, last_error = NULL, updated_at = ? WHERE id = ?')
            ->execute([DateHelper::nowUtc(), (int)$id]);
        View::flash('info', 'Job reset to pending.');
        redirect('/automation');
    }
}
