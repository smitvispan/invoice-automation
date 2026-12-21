<?php
declare(strict_types=1);

namespace App\Agents;

use App\Helpers\Database;
use App\Helpers\DateHelper;
use App\Services\PdfService;
use App\Services\SettingsService;
use PDO;

class InvoiceGenerationAgent extends BaseAgent
{
    public function getName(): string
    {
        return 'InvoiceGenerationAgent';
    }

    /**
     * Transaction-safe unique invoice number allocation per company & financial year.
     */
    public function allocateInvoiceNumber(PDO $pdo, int $companyId, string $invoiceDate, string $prefix = 'INV'): string
    {
        $fy = DateHelper::financialYear($invoiceDate);
        $format = (string)SettingsService::get('invoice_number_format', '{PREFIX}-{FY}-{NUM}');
        $padding = (int)SettingsService::get('invoice_padding', 4);

        $stmt = $pdo->prepare('
            SELECT id, last_number, padding_length, format_pattern
            FROM invoice_sequences
            WHERE company_id = ? AND financial_year = ? AND prefix = ?
            FOR UPDATE
        ');
        $stmt->execute([$companyId, $fy, $prefix]);
        $seq = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$seq) {
            $ins = $pdo->prepare('
                INSERT INTO invoice_sequences (company_id, financial_year, prefix, last_number, padding_length, format_pattern, updated_at)
                VALUES (?, ?, ?, 1, ?, ?, ?)
            ');
            $ins->execute([$companyId, $fy, $prefix, $padding, $format, DateHelper::nowUtc()]);
            $nextNum = 1;
        } else {
            $nextNum = (int)$seq['last_number'] + 1;
            $padding = (int)$seq['padding_length'];
            $format = (string)$seq['format_pattern'];
            $upd = $pdo->prepare('UPDATE invoice_sequences SET last_number = ?, updated_at = ? WHERE id = ?');
            $upd->execute([$nextNum, DateHelper::nowUtc(), $seq['id']]);
        }

        $numStr = str_pad((string)$nextNum, $padding, '0', STR_PAD_LEFT);
        return str_replace(['{PREFIX}', '{FY}', '{NUM}'], [$prefix, $fy, $numStr], $format);
    }

    public function createInvoice(array $payload, ?int $createdBy = null, bool $generatePdf = true): array
    {
        $pdo = Database::getInstance();

        // Idempotency check
        if (!empty($payload['idempotency_key'])) {
            $chk = $pdo->prepare('SELECT * FROM invoices WHERE idempotency_key = ? LIMIT 1');
            $chk->execute([$payload['idempotency_key']]);
            $existing = $chk->fetch(PDO::FETCH_ASSOC);
            if ($existing) {
                return $existing;
            }
        }

        $invoiceId = Database::transaction(function (PDO $pdo) use ($payload, $createdBy): int {
            $companyId = (int)($payload['company_id'] ?? 1);
            $clientId = (int)$payload['client_id'];

            $compStmt = $pdo->prepare('SELECT * FROM companies WHERE id = ? LIMIT 1');
            $compStmt->execute([$companyId]);
            $company = $compStmt->fetch(PDO::FETCH_ASSOC) ?: [];

            $cliStmt = $pdo->prepare('SELECT * FROM clients WHERE id = ? LIMIT 1');
            $cliStmt->execute([$clientId]);
            $client = $cliStmt->fetch(PDO::FETCH_ASSOC);
            if (!$client) {
                throw new \RuntimeException("Client #{$clientId} not found.");
            }

            $invoiceDate = (string)$payload['invoice_date'];
            $dueDate = (string)$payload['due_date'];
            $prefix = (string)($payload['prefix'] ?? SettingsService::get('invoice_prefix', 'INV'));
            $invoiceNumber = $this->allocateInvoiceNumber($pdo, $companyId, $invoiceDate, $prefix);

            $isGst = isset($payload['is_gst_applicable'])
                ? (bool)$payload['is_gst_applicable']
                : ((bool)($company['is_gst_registered'] ?? true) && (bool)SettingsService::get('gst_enabled', true));

            $posState = (string)($payload['place_of_supply_state'] ?? $client['state'] ?? $company['state'] ?? '');
            $posCode = (string)($payload['place_of_supply_code'] ?? $client['state_code'] ?? $company['state_code'] ?? '');
            $currency = (string)($payload['currency'] ?? $company['default_currency'] ?? 'INR');

            $taxAgent = new TaxCalculationAgent();
            $calc = $taxAgent->calculate(
                $payload['items'] ?? [],
                $isGst,
                (string)($company['state_code'] ?? ''),
                $posCode,
                $currency
            );

            $templateId = $payload['template_id'] ?? $client['invoice_template_id'] ?? null;
            if (!$templateId) {
                $templateId = $pdo->query('SELECT id FROM invoice_templates WHERE is_default = 1 LIMIT 1')->fetchColumn() ?: 1;
            }

            $now = DateHelper::nowUtc();
            $stmt = $pdo->prepare('
                INSERT INTO invoices (
                    company_id, client_id, schedule_id, template_id, invoice_number, invoice_type,
                    parent_invoice_id, financial_year, invoice_date, due_date, currency,
                    is_gst_applicable, place_of_supply_state, place_of_supply_code, tax_mode,
                    subtotal, discount_total, taxable_amount, cgst_amount, sgst_amount, igst_amount,
                    tax_total, round_off, grand_total, paid_amount, balance_due, amount_in_words,
                    payment_terms, notes, terms_conditions, status, payment_status,
                    idempotency_key, created_by, created_at, updated_at
                ) VALUES (
                    ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?,
                    ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, 0.00, ?, ?,
                    ?, ?, ?, ?, "unpaid",
                    ?, ?, ?, ?
                )
            ');

            $stmt->execute([
                $companyId,
                $clientId,
                $payload['schedule_id'] ?? null,
                $templateId,
                $invoiceNumber,
                $payload['invoice_type'] ?? ($isGst ? 'tax_invoice' : 'bill_of_supply'),
                $payload['parent_invoice_id'] ?? null,
                DateHelper::financialYear($invoiceDate),
                $invoiceDate,
                $dueDate,
                $currency,
                $calc['is_gst_applicable'],
                $posState,
                $posCode,
                $calc['tax_mode'],
                $calc['subtotal'],
                $calc['discount_total'],
                $calc['taxable_amount'],
                $calc['cgst_amount'],
                $calc['sgst_amount'],
                $calc['igst_amount'],
                $calc['tax_total'],
                $calc['round_off'],
                $calc['grand_total'],
                $calc['grand_total'],
                $calc['amount_in_words'],
                $payload['payment_terms'] ?? $client['payment_terms_text'] ?? $company['default_payment_terms'] ?? '',
                $payload['notes'] ?? $company['default_invoice_notes'] ?? '',
                $payload['terms_conditions'] ?? $company['default_terms_conditions'] ?? '',
                $payload['status'] ?? 'finalized',
                $payload['idempotency_key'] ?? null,
                $createdBy,
                $now,
                $now,
            ]);

            $invId = (int)$pdo->lastInsertId();

            $itemStmt = $pdo->prepare('
                INSERT INTO invoice_items (
                    invoice_id, service_id, service_name, description, hsn_sac_code,
                    quantity, unit_price, discount_amount, taxable_amount,
                    gst_rate, cgst_rate, cgst_amount, sgst_rate, sgst_amount,
                    igst_rate, igst_amount, line_total, sort_order
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');

            foreach ($calc['items'] as $item) {
                $itemStmt->execute([
                    $invId,
                    $item['service_id'],
                    $item['service_name'],
                    $item['description'],
                    $item['hsn_sac_code'],
                    $item['quantity'],
                    $item['unit_price'],
                    $item['discount_amount'],
                    $item['taxable_amount'],
                    $item['gst_rate'],
                    $item['cgst_rate'],
                    $item['cgst_amount'],
                    $item['sgst_rate'],
                    $item['sgst_amount'],
                    $item['igst_rate'],
                    $item['igst_amount'],
                    $item['line_total'],
                    $item['sort_order'],
                ]);
            }

            return $invId;
        });

        $invStmt = $pdo->prepare('SELECT * FROM invoices WHERE id = ?');
        $invStmt->execute([$invoiceId]);
        $invoice = $invStmt->fetch(PDO::FETCH_ASSOC);

        if ($generatePdf && $invoice) {
            try {
                (new PdfService())->generateInvoicePdf($invoiceId);
                $invStmt->execute([$invoiceId]);
                $invoice = $invStmt->fetch(PDO::FETCH_ASSOC);
            } catch (\Throwable $e) {
                $this->log('generate_pdf', 'error', 'PDF generation failed: ' . $e->getMessage(), 'invoices', $invoiceId);
            }
        }

        $this->log('create_invoice', 'success', "Created invoice {$invoice['invoice_number']}", 'invoices', $invoiceId);
        return $invoice;
    }
}
