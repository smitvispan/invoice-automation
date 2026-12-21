<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Agents\ExcelIntelligenceAgent;
use App\Helpers\Auth;
use App\Helpers\Database;
use App\Helpers\DateHelper;
use App\Helpers\View;
use PDO;

class ClientController
{
    public function index(): void
    {
        $pdo = Database::getInstance();
        $q = trim((string)($_GET['q'] ?? ''));
        $status = $_GET['status'] ?? 'active';

        $sql = '
            SELECT c.*,
                   COALESCE((SELECT SUM(balance_due) FROM invoices i WHERE i.client_id = c.id AND i.status != "cancelled"), 0) AS outstanding_balance,
                   (SELECT COUNT(*) FROM invoices i WHERE i.client_id = c.id) AS invoice_count
            FROM clients c
            WHERE c.status = ?
        ';
        $params = [$status];
        if ($q !== '') {
            $sql .= ' AND (c.client_name LIKE ? OR c.company_name LIKE ? OR c.email LIKE ? OR c.gstin LIKE ?)';
            $like = "%{$q}%";
            array_push($params, $like, $like, $like, $like);
        }
        $sql .= ' ORDER BY c.id DESC LIMIT 200';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);

        View::render('clients.index', [
            'title' => 'Clients',
            'clients' => $clients,
            'q' => $q,
            'status' => $status,
        ]);
    }

    public function store(): void
    {
        $pdo = Database::getInstance();
        $name = trim((string)($_POST['client_name'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            View::flash('danger', 'Valid client name and email are required.');
            redirect('/clients');
        }

        $now = DateHelper::nowUtc();
        $stmt = $pdo->prepare('
            INSERT INTO clients (client_code, client_name, company_name, email, mobile, gstin, state, state_code, payment_terms_days, payment_terms_text, notes, status, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "active", ?, ?)
        ');
        $stmt->execute([
            trim((string)($_POST['client_code'] ?? '')) ?: null,
            $name,
            trim((string)($_POST['company_name'] ?? '')) ?: null,
            $email,
            trim((string)($_POST['mobile'] ?? '')) ?: null,
            strtoupper(trim((string)($_POST['gstin'] ?? ''))) ?: null,
            trim((string)($_POST['state'] ?? '')) ?: null,
            trim((string)($_POST['state_code'] ?? '')) ?: null,
            (int)($_POST['payment_terms_days'] ?? 15),
            trim((string)($_POST['payment_terms_text'] ?? '')) ?: null,
            trim((string)($_POST['notes'] ?? '')) ?: null,
            $now,
            $now,
        ]);
        $clientId = (int)$pdo->lastInsertId();

        $addr = trim((string)($_POST['billing_address'] ?? ''));
        if ($addr !== '') {
            $pdo->prepare('INSERT INTO client_addresses (client_id, address_type, address_line1, city, state, state_code, postal_code, is_primary, created_at, updated_at) VALUES (?, "billing", ?, ?, ?, ?, ?, 1, ?, ?)')
                ->execute([$clientId, $addr, trim((string)($_POST['city'] ?? '')), trim((string)($_POST['state'] ?? '')), trim((string)($_POST['state_code'] ?? '')), trim((string)($_POST['postal_code'] ?? '')), $now, $now]);
        }

        Auth::audit('client.create', 'clients', $clientId);
        View::flash('success', 'Client created successfully.');
        redirect('/clients/' . $clientId);
    }

    public function show(string $id): void
    {
        $pdo = Database::getInstance();
        $clientId = (int)$id;
        $stmt = $pdo->prepare('SELECT * FROM clients WHERE id = ? LIMIT 1');
        $stmt->execute([$clientId]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$client) {
            View::flash('danger', 'Client not found.');
            redirect('/clients');
        }

        $addr = $pdo->prepare('SELECT * FROM client_addresses WHERE client_id = ? LIMIT 1');
        $addr->execute([$clientId]);
        $address = $addr->fetch(PDO::FETCH_ASSOC) ?: [];

        $invoices = $pdo->prepare('SELECT * FROM invoices WHERE client_id = ? ORDER BY invoice_date DESC, id DESC');
        $invoices->execute([$clientId]);

        $payments = $pdo->prepare('SELECT p.*, i.invoice_number FROM payments p JOIN invoices i ON i.id = p.invoice_id WHERE p.client_id = ? ORDER BY p.payment_date DESC');
        $payments->execute([$clientId]);

        $schedules = $pdo->prepare('SELECT * FROM billing_schedules WHERE client_id = ? ORDER BY next_run_at ASC');
        $schedules->execute([$clientId]);

        $emails = $pdo->prepare('SELECT * FROM email_logs WHERE client_id = ? ORDER BY id DESC LIMIT 20');
        $emails->execute([$clientId]);

        $invTemplates = $pdo->query('SELECT id, name FROM invoice_templates WHERE is_active = 1')->fetchAll(PDO::FETCH_ASSOC);
        $emailTemplates = $pdo->query('SELECT id, name FROM email_templates WHERE is_active = 1 AND category = "invoice"')->fetchAll(PDO::FETCH_ASSOC);

        View::render('clients.show', [
            'title' => $client['company_name'] ?: $client['client_name'],
            'client' => $client,
            'address' => $address,
            'invoices' => $invoices->fetchAll(PDO::FETCH_ASSOC),
            'payments' => $payments->fetchAll(PDO::FETCH_ASSOC),
            'schedules' => $schedules->fetchAll(PDO::FETCH_ASSOC),
            'emails' => $emails->fetchAll(PDO::FETCH_ASSOC),
            'invTemplates' => $invTemplates,
            'emailTemplates' => $emailTemplates,
        ]);
    }

    public function update(string $id): void
    {
        $pdo = Database::getInstance();
        $clientId = (int)$id;
        $now = DateHelper::nowUtc();

        $pdo->prepare('
            UPDATE clients SET
                client_name = ?, company_name = ?, email = ?, mobile = ?, gstin = ?,
                state = ?, state_code = ?, payment_terms_days = ?, payment_terms_text = ?,
                invoice_template_id = ?, email_template_id = ?, reminders_enabled = ?,
                notes = ?, updated_at = ?
            WHERE id = ?
        ')->execute([
            trim((string)$_POST['client_name']),
            trim((string)($_POST['company_name'] ?? '')) ?: null,
            strtolower(trim((string)$_POST['email'])),
            trim((string)($_POST['mobile'] ?? '')) ?: null,
            strtoupper(trim((string)($_POST['gstin'] ?? ''))) ?: null,
            trim((string)($_POST['state'] ?? '')) ?: null,
            trim((string)($_POST['state_code'] ?? '')) ?: null,
            (int)($_POST['payment_terms_days'] ?? 15),
            trim((string)($_POST['payment_terms_text'] ?? '')) ?: null,
            !empty($_POST['invoice_template_id']) ? (int)$_POST['invoice_template_id'] : null,
            !empty($_POST['email_template_id']) ? (int)$_POST['email_template_id'] : null,
            !empty($_POST['reminders_enabled']) ? 1 : 0,
            trim((string)($_POST['notes'] ?? '')) ?: null,
            $now,
            $clientId,
        ]);

        Auth::audit('client.update', 'clients', $clientId);
        View::flash('success', 'Client profile updated.');
        redirect('/clients/' . $clientId);
    }

    public function archive(string $id): void
    {
        $pdo = Database::getInstance();
        $clientId = (int)$id;
        $pdo->prepare('UPDATE clients SET status = "archived", updated_at = ? WHERE id = ?')->execute([DateHelper::nowUtc(), $clientId]);
        Auth::audit('client.archive', 'clients', $clientId);
        View::flash('info', 'Client archived (historical invoices preserved).');
        redirect('/clients');
    }

    public function toggleBilling(string $id): void
    {
        $pdo = Database::getInstance();
        $clientId = (int)$id;
        $pdo->prepare('UPDATE clients SET billing_paused = 1 - billing_paused, updated_at = ? WHERE id = ?')->execute([DateHelper::nowUtc(), $clientId]);
        View::flash('success', 'Client billing pause status toggled.');
        redirect($_SERVER['HTTP_REFERER'] ?? '/clients/' . $clientId);
    }

    public function bulkImport(): void
    {
        if (empty($_FILES['client_file']) || $_FILES['client_file']['error'] !== UPLOAD_ERR_OK) {
            View::flash('danger', 'Please select a valid CSV/Excel file.');
            redirect('/clients');
        }
        $intel = new ExcelIntelligenceAgent();
        $parsed = $intel->readSheet($_FILES['client_file']['tmp_name']);
        $pdo = Database::getInstance();
        $now = DateHelper::nowUtc();
        $imported = 0;

        foreach ($parsed['rows'] as $row) {
            $d = array_change_key_case($row['data'], CASE_LOWER);
            $email = strtolower(trim((string)($d['email'] ?? $d['email address'] ?? '')));
            $name = trim((string)($d['client name'] ?? $d['name'] ?? ''));
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }
            $chk = $pdo->prepare('SELECT id FROM clients WHERE email = ? LIMIT 1');
            $chk->execute([$email]);
            if ($chk->fetchColumn()) {
                continue;
            }
            $pdo->prepare('INSERT INTO clients (client_name, company_name, email, mobile, gstin, state, state_code, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, "active", ?, ?)')
                ->execute([
                    $name,
                    trim((string)($d['company name'] ?? $d['company'] ?? '')) ?: null,
                    $email,
                    trim((string)($d['mobile'] ?? $d['mobile number'] ?? '')) ?: null,
                    strtoupper(trim((string)($d['gstin'] ?? ''))) ?: null,
                    trim((string)($d['state'] ?? '')) ?: null,
                    trim((string)($d['state code'] ?? '')) ?: null,
                    $now,
                    $now,
                ]);
            $imported++;
        }

        View::flash('success', "Bulk client import complete: {$imported} new client(s) added.");
        redirect('/clients');
    }
}
