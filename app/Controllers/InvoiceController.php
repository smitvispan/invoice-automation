<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Agents\CommunicationAgent;
use App\Agents\InvoiceGenerationAgent;
use App\Agents\PaymentReminderAgent;
use App\Helpers\Auth;
use App\Helpers\Database;
use App\Helpers\DateHelper;
use App\Helpers\Security;
use App\Helpers\View;
use App\Services\PdfService;
use PDO;
use ZipArchive;

class InvoiceController
{
    public function index(): void
    {
        $pdo = Database::getInstance();
        $status = $_GET['status'] ?? '';
        $q = trim((string)($_GET['q'] ?? ''));

        $sql = '
            SELECT i.*, c.client_name, c.company_name
            FROM invoices i
            JOIN clients c ON c.id = i.client_id
            WHERE 1=1
        ';
        $params = [];
        if ($status !== '') {
            $sql .= ' AND i.payment_status = ?';
            $params[] = $status;
        }
        if ($q !== '') {
            $sql .= ' AND (i.invoice_number LIKE ? OR c.client_name LIKE ? OR c.company_name LIKE ?)';
            $like = "%{$q}%";
            array_push($params, $like, $like, $like);
        }
        $sql .= ' ORDER BY i.id DESC LIMIT 200';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);

        View::render('invoices.index', [
            'title' => 'All Invoices',
            'invoices' => $invoices,
            'status' => $status,
            'q' => $q,
        ]);
    }

    public function create(): void
    {
        $pdo = Database::getInstance();
        $clients = $pdo->query('SELECT id, client_name, company_name, state, state_code FROM clients WHERE status = "active" ORDER BY client_name ASC')->fetchAll(PDO::FETCH_ASSOC);
        $services = $pdo->query('SELECT * FROM services WHERE is_active = 1 ORDER BY name ASC')->fetchAll(PDO::FETCH_ASSOC);
        $templates = $pdo->query('SELECT * FROM invoice_templates WHERE is_active = 1')->fetchAll(PDO::FETCH_ASSOC);

        View::render('invoices.create', [
            'title' => 'Create Invoice',
            'clients' => $clients,
            'services' => $services,
            'templates' => $templates,
        ]);
    }

    public function store(): void
    {
        $clientId = (int)($_POST['client_id'] ?? 0);
        $invoiceDate = (string)($_POST['invoice_date'] ?? date('Y-m-d'));
        $dueDate = (string)($_POST['due_date'] ?? date('Y-m-d', strtotime('+15 days')));

        if ($clientId <= 0 || $dueDate < $invoiceDate) {
            View::flash('danger', 'Select a valid client and ensure Due Date is not earlier than Invoice Date.');
            redirect('/invoices/create');
        }

        $names = $_POST['item_name'] ?? [];
        $descs = $_POST['item_desc'] ?? [];
        $hsns = $_POST['item_hsn'] ?? [];
        $qtys = $_POST['item_qty'] ?? [];
        $prices = $_POST['item_price'] ?? [];
        $discs = $_POST['item_discount'] ?? [];
        $gsts = $_POST['item_gst'] ?? [];

        $items = [];
        foreach ($names as $idx => $name) {
            if (trim((string)$name) === '') {
                continue;
            }
            $items[] = [
                'service_name' => trim((string)$name),
                'description' => trim((string)($descs[$idx] ?? '')),
                'hsn_sac_code' => trim((string)($hsns[$idx] ?? '')),
                'quantity' => (float)($qtys[$idx] ?? 1),
                'unit_price' => (float)($prices[$idx] ?? 0),
                'discount_amount' => (float)($discs[$idx] ?? 0),
                'gst_rate' => (float)($gsts[$idx] ?? 0),
            ];
        }

        if (empty($items)) {
            View::flash('danger', 'Add at least one line item.');
            redirect('/invoices/create');
        }

        $agent = new InvoiceGenerationAgent();
        $inv = $agent->createInvoice([
            'client_id' => $clientId,
            'template_id' => !empty($_POST['template_id']) ? (int)$_POST['template_id'] : null,
            'invoice_date' => $invoiceDate,
            'due_date' => $dueDate,
            'is_gst_applicable' => !empty($_POST['is_gst_applicable']),
            'payment_terms' => trim((string)($_POST['payment_terms'] ?? '')),
            'notes' => trim((string)($_POST['notes'] ?? '')),
            'items' => $items,
        ], Auth::id(), true);

        (new PaymentReminderAgent())->scheduleForInvoice((int)$inv['id']);
        Auth::audit('invoice.create', 'invoices', (int)$inv['id']);
        View::flash('success', "Invoice {$inv['invoice_number']} created successfully.");
        redirect('/invoices/' . $inv['id']);
    }

    public function show(string $id): void
    {
        $pdfService = new PdfService();
        $invoice = $pdfService->getInvoiceData((int)$id);
        if (!$invoice) {
            View::flash('danger', 'Invoice not found.');
            redirect('/invoices');
        }

        $overrideTpl = $_GET['tpl'] ?? null;
        $previewHtml = $pdfService->renderHtml((int)$id, $overrideTpl);

        $pdo = Database::getInstance();
        $payments = $pdo->prepare('SELECT * FROM payments WHERE invoice_id = ? ORDER BY payment_date DESC');
        $payments->execute([(int)$id]);
        $templates = $pdo->query('SELECT * FROM invoice_templates WHERE is_active = 1')->fetchAll(PDO::FETCH_ASSOC);

        View::render('invoices.show', [
            'title' => 'Invoice ' . $invoice['invoice_number'],
            'invoice' => $invoice,
            'previewHtml' => $previewHtml,
            'payments' => $payments->fetchAll(PDO::FETCH_ASSOC),
            'templates' => $templates,
        ]);
    }

    public function downloadPdf(string $id): void
    {
        $pdfService = new PdfService();
        $invoice = $pdfService->getInvoiceData((int)$id);
        if (!$invoice) {
            http_response_code(404);
            exit('Invoice not found.');
        }

        $absPath = null;
        if (!empty($invoice['pdf_path'])) {
            $absPath = Security::safePath(STORAGE_PATH . '/invoices', $invoice['pdf_path']);
        }
        if (!$absPath || !is_file($absPath)) {
            $absPath = $pdfService->generateInvoicePdf((int)$id, true);
        }

        $disposition = isset($_GET['inline']) ? 'inline' : 'attachment';
        header('Content-Type: application/pdf');
        header('Content-Disposition: ' . $disposition . '; filename="' . basename($absPath) . '"');
        header('Content-Length: ' . filesize($absPath));
        readfile($absPath);
        exit;
    }

    public function bulkDownload(): void
    {
        $ids = array_map('intval', $_POST['invoice_ids'] ?? []);
        if (empty($ids)) {
            View::flash('warning', 'Select at least one invoice.');
            redirect('/invoices');
        }

        $pdfService = new PdfService();
        $zipPath = STORAGE_PATH . '/cache/invoices_bulk_' . date('Ymd_His') . '.zip';
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            View::flash('danger', 'Failed to build ZIP archive.');
            redirect('/invoices');
        }

        foreach ($ids as $invId) {
            try {
                $path = $pdfService->generateInvoicePdf($invId, true);
                if (is_file($path)) {
                    $zip->addFile($path, basename($path));
                }
            } catch (\Throwable) {
            }
        }
        $zip->close();

        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="invoices_bulk.zip"');
        header('Content-Length: ' . filesize($zipPath));
        readfile($zipPath);
        @unlink($zipPath);
        exit;
    }

    public function sendNow(string $id): void
    {
        $comm = new CommunicationAgent();
        $comm->queueInvoiceEmail((int)$id, DateHelper::nowUtc());
        $res = $comm->processQueue(1);
        if ($res['sent'] > 0) {
            View::flash('success', 'Invoice email accepted by SMTP server.');
        } else {
            View::flash('warning', 'Invoice email queued. Check Email Logs for delivery status.');
        }
        redirect('/invoices/' . $id);
    }

    public function sendWhatsApp(string $id): void
    {
        $res = (new \App\Services\WhatsAppService())->sendInvoiceNotification((int)$id);
        if ($res['success']) {
            View::flash('success', 'WhatsApp message sent! ID: ' . $res['message_id']);
        } else {
            View::flash('danger', 'WhatsApp failed: ' . $res['error']);
        }
        redirect('/invoices/' . $id);
    }

    public function cancel(string $id): void
    {
        $pdo = Database::getInstance();
        $invId = (int)$id;
        $reason = trim((string)($_POST['reason'] ?? 'Cancelled by administrator'));
        $now = DateHelper::nowUtc();

        $pdo->prepare('UPDATE invoices SET status = "cancelled", payment_status = "cancelled", cancelled_at = ?, cancellation_reason = ?, updated_at = ? WHERE id = ?')
            ->execute([$now, $reason, $now, $invId]);
        (new PaymentReminderAgent())->cancelForInvoice($invId);

        Auth::audit('invoice.cancel', 'invoices', $invId, null, ['reason' => $reason]);
        View::flash('info', 'Invoice cancelled and pending reminders stopped.');
        redirect('/invoices/' . $invId);
    }

    public function createCreditNote(string $id): void
    {
        $pdfService = new PdfService();
        $orig = $pdfService->getInvoiceData((int)$id);
        if (!$orig) {
            redirect('/invoices');
        }

        $items = array_map(static fn($i) => [
            'service_name' => 'Credit Note: ' . $i['service_name'],
            'description' => $i['description'],
            'hsn_sac_code' => $i['hsn_sac_code'],
            'quantity' => $i['quantity'],
            'unit_price' => $i['unit_price'],
            'discount_amount' => $i['discount_amount'],
            'gst_rate' => $i['gst_rate'],
        ], $orig['items']);

        $cn = (new InvoiceGenerationAgent())->createInvoice([
            'company_id' => $orig['company_id'],
            'client_id' => $orig['client_id'],
            'invoice_type' => 'credit_note',
            'parent_invoice_id' => $orig['id'],
            'prefix' => 'CN',
            'invoice_date' => date('Y-m-d'),
            'due_date' => date('Y-m-d'),
            'is_gst_applicable' => (bool)$orig['is_gst_applicable'],
            'notes' => 'Credit note against Invoice ' . $orig['invoice_number'],
            'items' => $items,
        ], Auth::id(), true);

        Auth::audit('invoice.credit_note', 'invoices', (int)$cn['id'], null, ['parent_invoice_id' => $orig['id']]);
        View::flash('success', "Credit Note {$cn['invoice_number']} issued.");
        redirect('/invoices/' . $cn['id']);
    }
}
