<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Database;
use App\Helpers\Security;
use App\Helpers\View;
use App\Services\PdfService;
use PDO;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportController
{
    public function index(): void
    {
        $type = $_GET['type'] ?? 'monthly_revenue';
        $from = $_GET['from'] ?? date('Y-01-01');
        $to = $_GET['to'] ?? date('Y-12-31');
        $clientId = $_GET['client_id'] ?? '';
        $status = $_GET['status'] ?? '';

        $data = $this->buildReport($type, $from, $to, $clientId, $status);
        $clients = Database::getInstance()->query('SELECT id, client_name, company_name FROM clients ORDER BY client_name ASC')->fetchAll(PDO::FETCH_ASSOC);

        View::render('reports.index', [
            'title' => 'Reports & Analytics',
            'type' => $type,
            'from' => $from,
            'to' => $to,
            'clientId' => $clientId,
            'status' => $status,
            'clients' => $clients,
            'report' => $data,
        ]);
    }

    public function export(): void
    {
        $type = $_GET['type'] ?? 'monthly_revenue';
        $format = $_GET['format'] ?? 'csv';
        $from = $_GET['from'] ?? date('Y-01-01');
        $to = $_GET['to'] ?? date('Y-12-31');
        $clientId = $_GET['client_id'] ?? '';
        $status = $_GET['status'] ?? '';

        $report = $this->buildReport($type, $from, $to, $clientId, $status);

        if ($format === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="report_' . $type . '.csv"');
            $out = fopen('php://output', 'w');
            fputcsv($out, $report['headers']);
            foreach ($report['rows'] as $row) {
                $safeRow = array_map([Security::class, 'sanitizeCsvCell'], array_values($row));
                fputcsv($out, $safeRow);
            }
            fclose($out);
            exit;
        }

        if ($format === 'xlsx') {
            $ss = new Spreadsheet();
            $sheet = $ss->getActiveSheet();
            $sheet->fromArray($report['headers'], null, 'A1');
            $safeRows = array_map(static fn($r) => array_map([Security::class, 'sanitizeCsvCell'], array_values($r)), $report['rows']);
            if (!empty($safeRows)) {
                $sheet->fromArray($safeRows, null, 'A2');
            }
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="report_' . $type . '.xlsx"');
            (new Xlsx($ss))->save('php://output');
            exit;
        }

        if ($format === 'pdf') {
            $html = '<h2>' . htmlspecialchars($report['title']) . '</h2><table border="1" cellpadding="5" cellspacing="0" width="100%"><thead><tr>';
            foreach ($report['headers'] as $h) {
                $html .= '<th>' . htmlspecialchars($h) . '</th>';
            }
            $html .= '</tr></thead><tbody>';
            foreach ($report['rows'] as $r) {
                $html .= '<tr>';
                foreach ($r as $c) {
                    $html .= '<td>' . htmlspecialchars((string)$c) . '</td>';
                }
                $html .= '</tr>';
            }
            $html .= '</tbody></table>';
            $pdf = (new PdfService())->generateReportPdf($report['title'], $html);
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="report_' . $type . '.pdf"');
            echo $pdf;
            exit;
        }
    }

    private function buildReport(string $type, string $from, string $to, string $clientId, string $status): array
    {
        $pdo = Database::getInstance();

        return match ($type) {
            'yearly_revenue' => [
                'title' => 'Yearly Invoiced Revenue',
                'headers' => ['Year', 'Invoices', 'Taxable', 'Tax', 'Grand Total', 'Collected'],
                'rows' => $pdo->query('SELECT YEAR(invoice_date) AS yr, COUNT(*), SUM(taxable_amount), SUM(tax_total), SUM(grand_total), SUM(paid_amount) FROM invoices WHERE status != "cancelled" GROUP BY yr ORDER BY yr DESC')->fetchAll(PDO::FETCH_NUM),
            ],
            'client_revenue' => [
                'title' => 'Client-wise Revenue',
                'headers' => ['Client', 'Invoices', 'Total Invoiced', 'Paid', 'Outstanding'],
                'rows' => $pdo->query('SELECT COALESCE(c.company_name, c.client_name), COUNT(i.id), COALESCE(SUM(i.grand_total),0), COALESCE(SUM(i.paid_amount),0), COALESCE(SUM(i.balance_due),0) FROM clients c LEFT JOIN invoices i ON i.client_id = c.id AND i.status != "cancelled" GROUP BY c.id ORDER BY SUM(i.grand_total) DESC')->fetchAll(PDO::FETCH_NUM),
            ],
            'outstanding' => [
                'title' => 'Outstanding Payments',
                'headers' => ['Invoice #', 'Client', 'Invoice Date', 'Due Date', 'Grand Total', 'Balance Due'],
                'rows' => $pdo->query('SELECT i.invoice_number, COALESCE(c.company_name, c.client_name), i.invoice_date, i.due_date, i.grand_total, i.balance_due FROM invoices i JOIN clients c ON c.id = i.client_id WHERE i.balance_due > 0 AND i.status != "cancelled" ORDER BY i.due_date ASC')->fetchAll(PDO::FETCH_NUM),
            ],
            'overdue' => [
                'title' => 'Overdue Invoices',
                'headers' => ['Invoice #', 'Client', 'Due Date', 'Grand Total', 'Balance Due'],
                'rows' => $pdo->query('SELECT i.invoice_number, COALESCE(c.company_name, c.client_name), i.due_date, i.grand_total, i.balance_due FROM invoices i JOIN clients c ON c.id = i.client_id WHERE i.payment_status = "overdue" AND i.status != "cancelled" ORDER BY i.due_date ASC')->fetchAll(PDO::FETCH_NUM),
            ],
            'gst_summary' => [
                'title' => 'GST Summary',
                'headers' => ['Financial Year', 'Tax Mode', 'Taxable Value', 'CGST', 'SGST', 'IGST', 'Total Tax'],
                'rows' => $pdo->query('SELECT financial_year, tax_mode, SUM(taxable_amount), SUM(cgst_amount), SUM(sgst_amount), SUM(igst_amount), SUM(tax_total) FROM invoices WHERE status != "cancelled" AND is_gst_applicable = 1 GROUP BY financial_year, tax_mode')->fetchAll(PDO::FETCH_NUM),
            ],
            'payment_collection' => [
                'title' => 'Payment Collection Report',
                'headers' => ['Receipt #', 'Invoice #', 'Client', 'Date', 'Method', 'Amount'],
                'rows' => $pdo->query('SELECT p.receipt_number, i.invoice_number, COALESCE(c.company_name, c.client_name), p.payment_date, p.payment_method, p.amount FROM payments p JOIN invoices i ON i.id = p.invoice_id JOIN clients c ON c.id = p.client_id ORDER BY p.payment_date DESC')->fetchAll(PDO::FETCH_NUM),
            ],
            'email_activity' => [
                'title' => 'Email Delivery Activity',
                'headers' => ['Recipient', 'Subject', 'Status', 'Attempt', 'Timestamp'],
                'rows' => $pdo->query('SELECT recipient_email, subject, status, attempt_number, created_at FROM email_logs ORDER BY id DESC LIMIT 200')->fetchAll(PDO::FETCH_NUM),
            ],
            'failed_jobs' => [
                'title' => 'Failed Automation Jobs',
                'headers' => ['Job ID', 'Type', 'Scheduled At', 'Attempts', 'Error'],
                'rows' => $pdo->query('SELECT id, job_type, scheduled_at, attempts, last_error FROM automation_jobs WHERE status = "failed" ORDER BY id DESC')->fetchAll(PDO::FETCH_NUM),
            ],
            'upcoming_invoices' => [
                'title' => 'Upcoming Scheduled Invoices',
                'headers' => ['Client', 'Invoice Date', 'Send Time', 'Frequency', 'Status'],
                'rows' => $pdo->query('SELECT COALESCE(c.company_name, c.client_name), bs.invoice_date, bs.send_time, bs.frequency, bs.status FROM billing_schedules bs JOIN clients c ON c.id = bs.client_id WHERE bs.status = "active" ORDER BY bs.invoice_date ASC')->fetchAll(PDO::FETCH_NUM),
            ],
            'fy_summary' => [
                'title' => 'Financial Year Summary',
                'headers' => ['Financial Year', 'Invoices', 'Invoiced Total', 'Collected', 'Outstanding'],
                'rows' => $pdo->query('SELECT financial_year, COUNT(*), SUM(grand_total), SUM(paid_amount), SUM(balance_due) FROM invoices WHERE status != "cancelled" GROUP BY financial_year ORDER BY financial_year DESC')->fetchAll(PDO::FETCH_NUM),
            ],
            default => [
                'title' => 'Monthly Invoiced Revenue',
                'headers' => ['Month', 'Invoices', 'Taxable', 'Tax', 'Grand Total', 'Collected'],
                'rows' => $pdo->query("SELECT DATE_FORMAT(invoice_date, '%Y-%m') AS m, COUNT(*), SUM(taxable_amount), SUM(tax_total), SUM(grand_total), SUM(paid_amount) FROM invoices WHERE status != 'cancelled' GROUP BY m ORDER BY m DESC")->fetchAll(PDO::FETCH_NUM),
            ],
        };
    }
}
