#!/usr/bin/env php
<?php
declare(strict_types=1);

/**
 * InvoiceFlow AI - Server Cron Scheduler
 * Recommended crontab entry (every minute):
 * * * * * * /usr/bin/php /absolute/path/to/invoiceflow-ai/cron/scheduler.php >> /dev/null 2>&1
 */

require_once dirname(__DIR__) . '/config/app.php';

use App\Agents\CommunicationAgent;
use App\Agents\ErrorRecoveryAgent;
use App\Agents\PaymentReminderAgent;
use App\Agents\SchedulerAgent;
use App\Agents\SystemHealthAgent;

$lockFile = STORAGE_PATH . '/cache/scheduler.lock';
$fp = fopen($lockFile, 'c+');
if (!$fp || !flock($fp, LOCK_EX | LOCK_NB)) {
    // Another cron instance is running; exit cleanly
    exit(0);
}

try {
    $recovery = (new ErrorRecoveryAgent())->recoverInterruptedJobs();
    $schedResult = (new SchedulerAgent())->run();
    $remCount = (new PaymentReminderAgent())->processDueReminders();
    $mailResult = (new CommunicationAgent())->processQueue(25);
    $health = (new SystemHealthAgent())->getHealthReport();

    if (php_sapi_name() === 'cli') {
        echo json_encode([
            'timestamp_utc' => gmdate('Y-m-d H:i:s'),
            'recovery' => $recovery,
            'scheduler' => $schedResult,
            'reminders_queued' => $remCount,
            'email_queue' => $mailResult,
            'health' => $health['overall'],
        ], JSON_PRETTY_PRINT) . PHP_EOL;
    }
} catch (\Throwable $e) {
    error_log('[InvoiceFlow Cron Error] ' . $e->getMessage());
    exit(1);
} finally {
    flock($fp, LOCK_UN);
    fclose($fp);
}
