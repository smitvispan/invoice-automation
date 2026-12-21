<?php
declare(strict_types=1);

namespace App\Agents;

use App\Helpers\Database;
use App\Helpers\DateHelper;
use App\Helpers\Env;

class ErrorRecoveryAgent extends BaseAgent
{
    public function getName(): string
    {
        return 'ErrorRecoveryAgent';
    }

    public function recoverInterruptedJobs(): array
    {
        $pdo = Database::getInstance();
        $timeout = Env::int('CRON_LOCK_TIMEOUT', 300);
        $cutoff = gmdate('Y-m-d H:i:s', time() - $timeout);
        $now = DateHelper::nowUtc();

        // Recover stuck automation_jobs
        $stmt1 = $pdo->prepare('
            UPDATE automation_jobs
            SET status = IF(attempts + 1 < max_attempts, "pending", "failed"),
                attempts = attempts + 1,
                locked_by = NULL,
                locked_at = NULL,
                last_error = "Recovered from interrupted execution timeout",
                updated_at = ?
            WHERE status = "running" AND locked_at < ?
        ');
        $stmt1->execute([$now, $cutoff]);
        $recoveredJobs = $stmt1->rowCount();

        // Recover stuck email_queue
        $stmt2 = $pdo->prepare('
            UPDATE email_queue
            SET status = IF(attempts + 1 < max_attempts, "pending", "uncertain"),
                attempts = attempts + 1,
                locked_by = NULL,
                locked_at = NULL,
                last_error = "Recovered from interrupted SMTP lock",
                updated_at = ?
            WHERE status = "processing" AND locked_at < ?
        ');
        $stmt2->execute([$now, $cutoff]);
        $recoveredEmails = $stmt2->rowCount();

        if ($recoveredJobs > 0 || $recoveredEmails > 0) {
            $this->log('recover_jobs', 'warning', "Recovered {$recoveredJobs} automation jobs and {$recoveredEmails} email jobs.");
        }

        return ['recovered_jobs' => $recoveredJobs, 'recovered_emails' => $recoveredEmails];
    }
}
