<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Agents\PaymentReminderAgent;
use App\Helpers\Auth;
use App\Helpers\Database;
use App\Helpers\DateHelper;
use App\Helpers\Money;
use App\Helpers\View;
use App\Services\SettingsService;
use PDO;

class PaymentController
{
    public function index(): void
    {
        $pdo = Database::getInstance();
        $payments = $pdo->query('
            SELECT p.*, i.invoice_number, i.currency, c.client_name, c.company_name
            FROM payments p
            JOIN invoices i ON i.id = p.invoice_id
            JOIN clients c ON c.id = p.client_id
            ORDER BY p.payment_date DESC, p.id DESC
            LIMIT 200
        ')->fetchAll(PDO::FETCH_ASSOC);

        $unpaidInvoices = $pdo->query('
            SELECT i.id, i.invoice_number, i.balance_due, i.currency, c.client_name, c.company_name
            FROM invoices i
            JOIN clients c ON c.id = i.client_id
            WHERE i.balance_due > 0 AND i.status != "cancelled"
            ORDER BY i.due_date ASC
        ')->fetchAll(PDO::FETCH_ASSOC);

        View::render('payments.index', [
            'title' => 'Payments',
            'payments' => $payments,
            'unpaidInvoices' => $unpaidInvoices,
        ]);
    }

    public function store(): void
    {
        $invoiceId = (int)($_POST['invoice_id'] ?? 0);
        $amount = Money::round((float)($_POST['amount'] ?? 0));
        $paymentDate = (string)($_POST['payment_date'] ?? date('Y-m-d'));
        $method = (string)($_POST['payment_method'] ?? 'bank_transfer');
        $ref = trim((string)($_POST['transaction_reference'] ?? ''));
        $notes = trim((string)($_POST['notes'] ?? ''));

        if ($invoiceId <= 0 || $amount <= 0) {
            View::flash('danger', 'Select an invoice and enter a positive payment amount.');
            redirect('/payments');
        }

        $pdo = Database::getInstance();
        Database::transaction(function (PDO $pdo) use ($invoiceId, $amount, $paymentDate, $method, $ref, $notes): void {
            $stmt = $pdo->prepare('SELECT * FROM invoices WHERE id = ? FOR UPDATE');
            $stmt->execute([$invoiceId]);
            $inv = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$inv || $inv['status'] === 'cancelled') {
                throw new \RuntimeException('Invoice not found or cancelled.');
            }
            if ($amount > (float)$inv['balance_due']) {
                throw new \RuntimeException('Payment amount cannot exceed remaining balance due.');
            }

            $receiptNo = 'RCPT-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $now = DateHelper::nowUtc();

            $pdo->prepare('
                INSERT INTO payments (invoice_id, client_id, receipt_number, amount, payment_date, payment_method, transaction_reference, notes, recorded_by, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ')->execute([$invoiceId, $inv['client_id'], $receiptNo, $amount, $paymentDate, $method, $ref ?: null, $notes ?: null, Auth::id(), $now, $now]);

            $newPaid = Money::round((float)$inv['paid_amount'] + $amount);
            $newBalance = Money::round((float)$inv['grand_total'] - $newPaid);
            $newPayStatus = $newBalance <= 0.0 ? 'paid' : 'partially_paid';

            $pdo->prepare('UPDATE invoices SET paid_amount = ?, balance_due = ?, payment_status = ?, updated_at = ? WHERE id = ?')
                ->execute([$newPaid, max(0.0, $newBalance), $newPayStatus, $now, $invoiceId]);

            if ($newPayStatus === 'paid') {
                (new PaymentReminderAgent())->cancelForInvoice($invoiceId);
            }
        });

        Auth::audit('payment.record', 'invoices', $invoiceId, null, ['amount' => $amount]);
        try {
            (new \App\Services\PdfService())->generateInvoicePdf($invoiceId, true);
        } catch (\Throwable) {
        }
        View::flash('success', 'Payment recorded and invoice status updated.');
        if (!empty($_POST['redirect_to_invoice'])) {
            redirect('/invoices/' . $invoiceId);
        }
        redirect('/payments');
    }

    public function outstanding(): void
    {
        $pdo = Database::getInstance();
        $invoices = $pdo->query('
            SELECT i.*, c.client_name, c.company_name, c.email
            FROM invoices i
            JOIN clients c ON c.id = i.client_id
            WHERE i.balance_due > 0 AND i.status != "cancelled"
            ORDER BY i.due_date ASC
        ')->fetchAll(PDO::FETCH_ASSOC);

        View::render('payments.outstanding', ['title' => 'Outstanding Payments', 'invoices' => $invoices]);
    }

    public function reminders(): void
    {
        $pdo = Database::getInstance();
        $reminders = $pdo->query('
            SELECT pr.*, i.invoice_number, i.balance_due, i.due_date, c.client_name, c.company_name
            FROM payment_reminders pr
            JOIN invoices i ON i.id = pr.invoice_id
            JOIN clients c ON c.id = pr.client_id
            ORDER BY pr.scheduled_for DESC
            LIMIT 200
        ')->fetchAll(PDO::FETCH_ASSOC);

        $enabled = SettingsService::get('reminders_enabled', true);
        $offsets = SettingsService::get('reminder_offsets', [-3, 0, 3, 7, 15]);

        View::render('payments.reminders', [
            'title' => 'Payment Reminders',
            'reminders' => $reminders,
            'enabled' => $enabled,
            'offsets' => is_array($offsets) ? implode(', ', $offsets) : '-3, 0, 3, 7, 15',
        ]);
    }

    public function saveReminderSettings(): void
    {
        $enabled = !empty($_POST['reminders_enabled']);
        $rawOffsets = explode(',', (string)($_POST['reminder_offsets'] ?? '-3, 0, 3, 7, 15'));
        $offsets = array_values(array_unique(array_map('intval', array_filter($rawOffsets, static fn($v) => trim($v) !== ''))));
        sort($offsets);

        SettingsService::set('reminders', 'reminders_enabled', $enabled, 'boolean');
        SettingsService::set('reminders', 'reminder_offsets', $offsets, 'json');
        View::flash('success', 'Payment reminder schedule settings saved.');
        redirect('/payments/reminders');
    }

    public function toggleReminder(string $id): void
    {
        $pdo = Database::getInstance();
        $pdo->prepare('UPDATE payment_reminders SET status = IF(status = "paused", "pending", "paused"), updated_at = ? WHERE id = ? AND status IN ("pending", "paused")')
            ->execute([DateHelper::nowUtc(), (int)$id]);
        redirect('/payments/reminders');
    }
}
