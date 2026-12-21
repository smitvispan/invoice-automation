<?php
declare(strict_types=1);

namespace App\Services;

use App\Helpers\Database;
use App\Helpers\DateHelper;
use App\Helpers\Money;
use Mpdf\Mpdf;
use PDO;

class PdfService
{
    public function getInvoiceData(int $invoiceId): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('
            SELECT i.*,
                   c.client_name, c.company_name AS client_company, c.email AS client_email,
                   c.mobile AS client_mobile, c.gstin AS client_gstin, c.state AS client_state, c.state_code AS client_state_code,
                   comp.legal_name AS comp_legal_name, comp.trade_name AS comp_trade_name, comp.email AS comp_email,
                   comp.phone AS comp_phone, comp.website AS comp_website,
                   comp.address_line1 AS comp_addr1, comp.address_line2 AS comp_addr2,
                   comp.city AS comp_city, comp.state AS comp_state, comp.state_code AS comp_state_code,
                   comp.postal_code AS comp_postal, comp.country AS comp_country,
                   comp.gstin AS comp_gstin, comp.pan AS comp_pan, comp.logo_path AS comp_logo,
                   comp.signature_path AS comp_signature, comp.brand_color AS comp_brand_color,
                   comp.bank_name, comp.bank_account_name, comp.bank_account_number, comp.bank_ifsc, comp.bank_branch,
                   comp.upi_id, comp.upi_qr_enabled,
                   tpl.template_file, tpl.primary_color AS tpl_primary_color, tpl.accent_color AS tpl_accent_color
            FROM invoices i
            JOIN clients c ON c.id = i.client_id
            JOIN companies comp ON comp.id = i.company_id
            LEFT JOIN invoice_templates tpl ON tpl.id = i.template_id
            WHERE i.id = ?
            LIMIT 1
        ');
        $stmt->execute([$invoiceId]);
        $inv = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$inv) {
            return null;
        }

        $addrStmt = $pdo->prepare('SELECT * FROM client_addresses WHERE client_id = ? AND address_type = "billing" ORDER BY is_primary DESC LIMIT 1');
        $addrStmt->execute([$inv['client_id']]);
        $inv['client_address'] = $addrStmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $itemStmt = $pdo->prepare('SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY sort_order ASC');
        $itemStmt->execute([$invoiceId]);
        $inv['items'] = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

        return $inv;
    }

    public function renderHtml(int $invoiceId, ?string $overrideTemplateFile = null): string
    {
        $invoice = $this->getInvoiceData($invoiceId);
        if (!$invoice) {
            throw new \RuntimeException("Invoice #{$invoiceId} not found.");
        }

        $templateFile = $overrideTemplateFile ?: ($invoice['template_file'] ?: 'modern_professional.php');
        $templatePath = TEMPLATE_PATH . '/invoices/' . basename($templateFile);
        if (!is_file($templatePath)) {
            $templatePath = TEMPLATE_PATH . '/invoices/modern_professional.php';
        }

        $upiString = '';
        if (!empty($invoice['upi_qr_enabled']) && !empty($invoice['upi_id']) && (float)$invoice['balance_due'] > 0) {
            $pa = urlencode((string)$invoice['upi_id']);
            $pn = urlencode((string)($invoice['comp_trade_name'] ?: $invoice['comp_legal_name']));
            $am = number_format((float)$invoice['balance_due'], 2, '.', '');
            $tn = urlencode('Invoice ' . $invoice['invoice_number']);
            $upiString = "upi://pay?pa={$pa}&pn={$pn}&am={$am}&cu=INR&tn={$tn}";
        }

        ob_start();
        include $templatePath;
        return (string)ob_get_clean();
    }

    public function generateInvoicePdf(int $invoiceId, bool $saveToDisk = true): string
    {
        $invoice = $this->getInvoiceData($invoiceId);
        if (!$invoice) {
            throw new \RuntimeException("Invoice #{$invoiceId} not found.");
        }

        $html = $this->renderHtml($invoiceId);

        $tempDir = STORAGE_PATH . '/cache/mpdf';
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 12,
            'margin_right' => 12,
            'margin_top' => 12,
            'margin_bottom' => 16,
            'tempDir' => $tempDir,
        ]);

        $mpdf->SetTitle('Invoice ' . $invoice['invoice_number']);
        $mpdf->SetAuthor($invoice['comp_legal_name'] ?? 'InvoiceFlow AI');
        $mpdf->SetFooter('Page {PAGENO} of {nbpg} | ' . ($invoice['invoice_number'] ?? ''));
        $mpdf->WriteHTML($html);

        if (!$saveToDisk) {
            return $mpdf->Output('', 'S');
        }

        $fyDir = preg_replace('/[^0-9\-]/', '', (string)$invoice['financial_year']) ?: date('Y');
        $relDir = $fyDir;
        $absDir = STORAGE_PATH . '/invoices/' . $relDir;
        if (!is_dir($absDir)) {
            mkdir($absDir, 0755, true);
        }

        $safeNum = preg_replace('/[^A-Za-z0-9\-_]/', '_', (string)$invoice['invoice_number']);
        $relPath = $relDir . '/' . $safeNum . '.pdf';
        $absPath = STORAGE_PATH . '/invoices/' . $relPath;

        $mpdf->Output($absPath, 'F');

        $pdo = Database::getInstance();
        $pdo->prepare('UPDATE invoices SET pdf_path = ?, pdf_generated_at = ?, updated_at = ? WHERE id = ?')
            ->execute([$relPath, DateHelper::nowUtc(), DateHelper::nowUtc(), $invoiceId]);

        return $absPath;
    }

    public function generateReportPdf(string $title, string $htmlBody): string
    {
        $tempDir = STORAGE_PATH . '/cache/mpdf';
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }
        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 12,
            'margin_bottom' => 12,
            'tempDir' => $tempDir,
        ]);
        $mpdf->SetTitle($title);
        $mpdf->SetFooter('Generated by InvoiceFlow AI | Page {PAGENO} of {nbpg}');
        $mpdf->WriteHTML($htmlBody);
        return $mpdf->Output('', 'S');
    }
}
