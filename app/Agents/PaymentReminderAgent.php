<?php
declare(strict_types=1);

namespace App\Agents;

use App\Helpers\Database;
use App\Helpers\DateHelper;
use App\Helpers\Money;
use App\Services\SettingsService;
use PDO;

class PaymentReminderAgent extends BaseAgent
{
    public function getName(): string
    {
        return 'PaymentReminderAgent';
    }

    public function scheduleForInvoice(int $invoiceId): void
    {
        if (!SettingsService::get('reminders_enabled', true)) {
            return;
        }
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('
            SELECT i.*, c.reminders_enabled
            FROM invoices i
            JOIN clients c ON c.id = i.client_id
            WHERE i.id = ? LIMIT 1
        ');
        $stmt->execute([$invoiceId]);
        $inv = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$inv || (int)$inv['reminders_enabled'] === 0 || in_array($inv['payment_status'], ['paid', 'cancelled'], true)) {
            return;
        }

        $offsets = SettingsService::get('reminder_offsets', [-3, 0, 3, 7, 15]);
        if (!is_array($offsets)) {
            $offsets = [-3, 0, 3, 7, 15];
        }

        $now = DateHelper::nowUtc();
        $ins = $pdo->prepare('
            INSERT IGNORE INTO payment_reminders (invoice_id, client_id, reminder_type, days_offset, scheduled_for, status, idempotency_key, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, "pending", ?, ?, ?)
        ');

        foreach ($offsets as $offset) {
            $offsetInt = (int)$offset;
            $type = $offsetInt < 0 ? 'before_due' : ($offsetInt === 0 ? 'on_due' : 'after_due');
            $targetDate = date('Y-m-d', strtotime($inv['due_date'] . " {$offsetInt} days"));
            $schedUtc = DateHelper::localToUtc($targetDate . ' 09:30:00');
            if ($schedUtc < $now) {
                continue;
            }
            $idempKey = "rem_{$invoiceId}_{$offsetInt}";
            $ins->execute([$invoiceId, $inv['client_id'], $type, $offsetInt, $schedUtc, $idempKey, $now, $now]);
        }
    }

    public function cancelForInvoice(int $invoiceId): void
    {
        $pdo = Database::getInstance();
        $pdo->prepare('UPDATE payment_reminders SET status = "cancelled", updated_at = ? WHERE invoice_id = ? AND status IN ("pending", "paused")')
            ->execute([DateHelper::nowUtc(), $invoiceId]);
    }

    public function processDueReminders(): int
    {
        if (!SettingsService::get('reminders_enabled', true)) {
            return 0;
        }

        $pdo = Database::getInstance();
        $now = DateHelper::nowUtc();

        // Mark overdue invoices automatically
        $todayLocal = (new \DateTimeImmutable('now', new \DateTimeZone(DateHelper::localTimezone())))->format('Y-m-d');
        $pdo->prepare('
            UPDATE invoices
            SET payment_status = "overdue", updated_at = ?
            WHERE due_date < ? AND payment_status IN ("unpaid", "partially_paid") AND status != "cancelled"
        ')->execute([$now, $todayLocal]);

        $stmt = $pdo->prepare('
            SELECT pr.*, i.invoice_number, i.invoice_date, i.due_date, i.balance_due, i.currency, i.payment_status, i.status AS inv_status,
                   c.client_name, c.email AS client_email, c.reminders_enabled,
                   comp.legal_name AS comp_name, comp.trade_name AS comp_trade_name
            FROM payment_reminders pr
            JOIN invoices i ON i.id = pr.invoice_id
            JOIN clients c ON c.id = pr.client_id
            JOIN companies comp ON comp.id = i.company_id
            WHERE pr.status = "pending" AND pr.scheduled_for <= ?
            ORDER BY pr.scheduled_for ASC
            LIMIT 30
        ');
        $stmt->execute([$now]);
        $due = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $sentCount = 0;
        foreach ($due as $rem) {
            if (in_array($rem['payment_status'], ['paid', 'cancelled'], true) || $rem['inv_status'] === 'cancelled' || (int)$rem['reminders_enabled'] === 0) {
                $pdo->prepare('UPDATE payment_reminders SET status = "cancelled", updated_at = ? WHERE id = ?')->execute([$now, $rem['id']]);
                continue;
            }

            $slug = $rem['reminder_type'] === 'after_due' ? 'reminder-overdue' : 'reminder-before-due';
            $tStmt = $pdo->prepare('SELECT * FROM email_templates WHERE slug = ? LIMIT 1');
            $tStmt->execute([$slug]);
            $tpl = $tStmt->fetch(PDO::FETCH_ASSOC);

            $companyName = $rem['comp_trade_name'] ?: $rem['comp_name'];
            $vars = [
                '{{client_name}}' => $rem['client_name'],
                '{{company_name}}' => $companyName,
                '{{invoice_number}}' => $rem['invoice_number'],
                '{{invoice_date}}' => date('d M Y', strtotime($rem['invoice_date'])),
                '{{due_date}}' => date('d M Y', strtotime($rem['due_date'])),
                '{{balance_due}}' => Money::format((float)$rem['balance_due'], $rem['currency']),
            ];

            $subject = strtr($tpl['subject'] ?? 'Payment Reminder: Invoice {{invoice_number}}', $vars);
            $body = strtr($tpl['body'] ?? 'Dear {{client_name}}, your balance due is {{balance_due}}.', $vars);

            $idempKey = 'rem_email_' . $rem['id'];
            $qStmt = $pdo->prepare('
                INSERT IGNORE INTO email_queue (
                    invoice_id, client_id, recipient_email, recipient_name, subject, body,
                    email_type, status, scheduled_at, is_test_mode, idempotency_key, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, "reminder", "pending", ?, ?, ?, ?, ?)
            ');
            $qStmt->execute([
                $rem['invoice_id'],
                $rem['client_id'],
                $rem['client_email'],
                $rem['client_name'],
                $subject,
                $body,
                $now,
                SettingsService::get('test_mode', true) ? 1 : 0,
                $idempKey,
                $now,
                $now,
            ]);
            $queueId = (int)$pdo->lastInsertId();

            $pdo->prepare('UPDATE payment_reminders SET status = "sent", sent_at = ?, email_queue_id = ?, updated_at = ? WHERE id = ?')
                ->execute([$now, $queueId ?: null, $now, $rem['id']]);
            $sentCount++;
        }

        return $sentCount;
    }
}
