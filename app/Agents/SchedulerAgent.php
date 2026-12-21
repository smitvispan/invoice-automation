<?php
declare(strict_types=1);

namespace App\Agents;

use App\Helpers\Database;
use App\Helpers\DateHelper;
use App\Services\SettingsService;
use PDO;

class SchedulerAgent extends BaseAgent
{
    public function getName(): string
    {
        return 'SchedulerAgent';
    }

    public function run(): array
    {
        $summary = [
            'schedules_processed' => 0,
            'invoices_generated' => 0,
            'missed_detected' => 0,
            'errors' => 0,
        ];

        if (!SettingsService::get('automation_enabled', true)) {
            $this->log('skip_run', 'info', 'Automation is currently paused.');
            return $summary;
        }

        $pdo = Database::getInstance();
        $nowUtc = DateHelper::nowUtc();
        SettingsService::set('automation', 'last_cron_run_at', $nowUtc, 'string');

        // Detect missed schedules (older than 1 hour past next_run_at)
        $missedCutoff = gmdate('Y-m-d H:i:s', time() - 3600);
        $missedStmt = $pdo->prepare('
            SELECT COUNT(*) FROM billing_schedules
            WHERE status = "active" AND next_run_at < ? AND (is_past_dated = 0 OR past_date_approved = 1)
        ');
        $missedStmt->execute([$missedCutoff]);
        $missedCount = (int)$missedStmt->fetchColumn();
        if ($missedCount > 0) {
            $summary['missed_detected'] = $missedCount;
            $this->log('missed_schedules', 'warning', "Detected {$missedCount} missed schedule(s) due to downtime; recovering now.");
        }

        // Fetch due active schedules
        $stmt = $pdo->prepare('
            SELECT bs.*, c.billing_paused, c.status AS client_status
            FROM billing_schedules bs
            JOIN clients c ON c.id = bs.client_id
            WHERE bs.status = "active"
              AND bs.next_run_at <= ?
              AND (bs.is_past_dated = 0 OR bs.past_date_approved = 1)
            ORDER BY bs.next_run_at ASC
            LIMIT 50
        ');
        $stmt->execute([$nowUtc]);
        $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $invAgent = new InvoiceGenerationAgent();
        $commAgent = new CommunicationAgent();
        $reminderAgent = new PaymentReminderAgent();

        foreach ($schedules as $sched) {
            if ((int)$sched['billing_paused'] === 1 || $sched['client_status'] !== 'active') {
                continue;
            }

            $runKey = 'sched_' . $sched['id'] . '_' . $sched['invoice_date'];

            try {
                // Claim job in automation_jobs table for concurrency safety
                $claim = $pdo->prepare('
                    INSERT IGNORE INTO automation_jobs (job_type, reference_type, reference_id, status, scheduled_at, started_at, locked_by, locked_at, idempotency_key, created_at, updated_at)
                    VALUES ("generate_invoice", "billing_schedules", ?, "running", ?, ?, ?, ?, ?, ?, ?)
                ');
                $workerId = gethostname() . ':' . getmypid();
                $claim->execute([$sched['id'], $sched['next_run_at'], $nowUtc, $workerId, $nowUtc, $runKey, $nowUtc, $nowUtc]);
                if ($claim->rowCount() === 0) {
                    continue; // Already claimed or processed
                }

                $items = json_decode((string)$sched['items_json'], true) ?: [];
                $invoice = $invAgent->createInvoice([
                    'company_id' => $sched['company_id'],
                    'client_id' => $sched['client_id'],
                    'schedule_id' => $sched['id'],
                    'invoice_date' => $sched['invoice_date'],
                    'due_date' => $sched['due_date'],
                    'payment_terms' => $sched['payment_terms'],
                    'notes' => $sched['notes'],
                    'items' => $items,
                    'idempotency_key' => $runKey,
                ], null, true);

                // Queue invoice email
                $commAgent->queueInvoiceEmail((int)$invoice['id'], $sched['next_run_at']);

                // Optional auto-send WhatsApp notification if enabled
                $waService = new \App\Services\WhatsAppService();
                $waSettings = $waService->getSettings();
                if ($waSettings && (int)$waSettings['auto_send_on_invoice'] === 1) {
                    $waService->sendInvoiceNotification((int)$invoice['id']);
                }

                // Schedule payment reminders
                $reminderAgent->scheduleForInvoice((int)$invoice['id']);

                // Rollover recurring or complete one-time
                $this->advanceSchedule($pdo, $sched, $nowUtc);

                $pdo->prepare('UPDATE automation_jobs SET status = "completed", completed_at = ?, updated_at = ? WHERE idempotency_key = ?')
                    ->execute([DateHelper::nowUtc(), DateHelper::nowUtc(), $runKey]);

                $summary['schedules_processed']++;
                $summary['invoices_generated']++;
            } catch (\Throwable $e) {
                $summary['errors']++;
                $pdo->prepare('UPDATE automation_jobs SET status = "failed", last_error = ?, updated_at = ? WHERE idempotency_key = ?')
                    ->execute([$e->getMessage(), DateHelper::nowUtc(), $runKey]);
                $this->log('process_schedule', 'error', 'Schedule #' . $sched['id'] . ' failed: ' . $e->getMessage(), 'billing_schedules', (int)$sched['id']);
            }
        }

        return $summary;
    }

    private function advanceSchedule(PDO $pdo, array $sched, string $nowUtc): void
    {
        if ($sched['frequency'] === 'one_time') {
            $pdo->prepare('UPDATE billing_schedules SET status = "completed", last_run_at = ?, updated_at = ? WHERE id = ?')
                ->execute([$nowUtc, $nowUtc, $sched['id']]);
            return;
        }

        $nextInvoiceDate = DateHelper::nextRecurringDate(
            $sched['invoice_date'],
            $sched['frequency'],
            $sched['custom_interval_days'] ? (int)$sched['custom_interval_days'] : null,
            $sched['month_end_rule'] ?? 'exact_or_last'
        );

        $diffDays = (int)round((strtotime($sched['due_date']) - strtotime($sched['invoice_date'])) / 86400);
        $nextDueDate = date('Y-m-d', strtotime($nextInvoiceDate . " +{$diffDays} days"));
        $nextRunUtc = DateHelper::localToUtc($nextInvoiceDate . ' ' . $sched['send_time']);

        $pdo->prepare('
            UPDATE billing_schedules
            SET invoice_date = ?, due_date = ?, next_run_at = ?, last_run_at = ?, updated_at = ?
            WHERE id = ?
        ')->execute([$nextInvoiceDate, $nextDueDate, $nextRunUtc, $nowUtc, $nowUtc, $sched['id']]);
    }
}
