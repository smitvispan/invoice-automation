<?php
declare(strict_types=1);

namespace App\Agents;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;

class ExcelIntelligenceAgent extends BaseAgent
{
    public function getName(): string
    {
        return 'ExcelIntelligenceAgent';
    }

    public const STANDARD_FIELDS = [
        'billing_reference' => 'Billing Reference',
        'client_id' => 'Client ID',
        'client_name' => 'Client Name',
        'company_name' => 'Company Name',
        'email' => 'Email Address',
        'mobile' => 'Mobile Number',
        'billing_address' => 'Billing Address',
        'gstin' => 'GSTIN',
        'state' => 'State',
        'state_code' => 'State Code',
        'service_name' => 'Service Name',
        'service_description' => 'Service Description',
        'hsn_sac_code' => 'HSN/SAC Code',
        'quantity' => 'Quantity',
        'unit_price' => 'Unit Price',
        'discount' => 'Discount',
        'gst_percentage' => 'GST Percentage',
        'invoice_date' => 'Invoice Date',
        'due_date' => 'Due Date',
        'send_time' => 'Send Time',
        'billing_frequency' => 'Billing Frequency',
        'payment_terms' => 'Payment Terms',
        'additional_notes' => 'Additional Notes',
    ];

    private const ALIASES = [
        'billing_reference' => ['billing reference', 'billing ref', 'invoice ref', 'invoice reference', 'ref no', 'reference', 'group id', 'bill ref'],
        'client_id' => ['client id', 'customer id', 'client code', 'customer code', 'party code', 'account id'],
        'client_name' => ['client name', 'customer name', 'party name', 'contact name', 'name', 'recipient name', 'client'],
        'company_name' => ['company name', 'business name', 'organization', 'firm name', 'company', 'org name'],
        'email' => ['email address', 'email', 'mail id', 'email id', 'e-mail', 'customer email', 'client email', 'mail'],
        'mobile' => ['mobile number', 'mobile', 'phone', 'phone number', 'contact number', 'contact no', 'tel', 'whatsapp'],
        'billing_address' => ['billing address', 'address', 'client address', 'street address', 'full address'],
        'gstin' => ['gstin', 'gst no', 'gst number', 'gstin number', 'tax id', 'gst'],
        'state' => ['state', 'state name', 'place of supply', 'region'],
        'state_code' => ['state code', 'gst state code', 'pos code'],
        'service_name' => ['service name', 'service', 'item', 'item name', 'product', 'product name', 'particulars'],
        'service_description' => ['service description', 'description', 'item description', 'details', 'line description'],
        'hsn_sac_code' => ['hsn/sac code', 'hsn', 'sac', 'hsn code', 'sac code', 'hsn/sac'],
        'quantity' => ['quantity', 'qty', 'units', 'count', 'hours'],
        'unit_price' => ['unit price', 'price', 'rate', 'service charge', 'amount', 'fee', 'unit rate', 'cost'],
        'discount' => ['discount', 'discount amount', 'disc', 'rebate'],
        'gst_percentage' => ['gst percentage', 'gst %', 'gst rate', 'tax %', 'tax rate', 'gst', 'tax percentage'],
        'invoice_date' => ['invoice date', 'billing date', 'bill date', 'date', 'issue date'],
        'due_date' => ['due date', 'payment due date', 'pay by', 'maturity date'],
        'send_time' => ['send time', 'email time', 'schedule time', 'scheduled time', 'dispatch time'],
        'billing_frequency' => ['billing frequency', 'frequency', 'recurrence', 'cycle', 'interval'],
        'payment_terms' => ['payment terms', 'terms', 'credit terms'],
        'additional_notes' => ['additional notes', 'notes', 'remarks', 'comments', 'memo'],
    ];

    public function getWorksheetNames(string $filePath): array
    {
        $reader = IOFactory::createReaderForFile($filePath);
        if (method_exists($reader, 'setReadDataOnly')) {
            $reader->setReadDataOnly(true);
        }
        $info = $reader->listWorksheetNames($filePath);
        return is_array($info) ? $info : [];
    }

    public function readSheet(string $filePath, ?string $sheetName = null, int $maxRows = 5000): array
    {
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $reader = IOFactory::createReaderForFile($filePath);
        if (method_exists($reader, 'setReadDataOnly')) {
            $reader->setReadDataOnly(true);
        }
        if ($ext === 'csv' && $reader instanceof Csv) {
            $reader->setInputEncoding('UTF-8');
        }
        if ($sheetName !== null && method_exists($reader, 'setLoadSheetsOnly')) {
            $reader->setLoadSheetsOnly([$sheetName]);
        }

        $spreadsheet = $reader->load($filePath);
        $sheet = $sheetName !== null ? $spreadsheet->getSheetByName($sheetName) : $spreadsheet->getActiveSheet();
        if (!$sheet) {
            $sheet = $spreadsheet->getActiveSheet();
        }

        $rows = $sheet->toArray(null, true, false, false);
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        if (empty($rows)) {
            return ['headers' => [], 'rows' => [], 'total_rows' => 0];
        }

        $rawHeaders = array_shift($rows);
        $headers = [];
        foreach ($rawHeaders as $idx => $h) {
            $label = trim((string)($h ?? ''));
            $headers[$idx] = $label !== '' ? $label : 'Column_' . ($idx + 1);
        }

        $dataRows = [];
        $excelRowNum = 2;
        foreach ($rows as $row) {
            if (count($dataRows) >= $maxRows) {
                break;
            }
            $nonEmpty = array_filter($row, static fn($v) => $v !== null && trim((string)$v) !== '');
            if (empty($nonEmpty)) {
                $excelRowNum++;
                continue;
            }
            $assoc = [];
            foreach ($headers as $idx => $headerName) {
                $assoc[$headerName] = $row[$idx] ?? null;
            }
            $dataRows[] = [
                'row_number' => $excelRowNum,
                'data' => $assoc,
            ];
            $excelRowNum++;
        }

        $this->log('read_sheet', 'info', 'Read Excel sheet successfully', null, null, [
            'headers_count' => count($headers),
            'rows_count' => count($dataRows),
        ]);

        return [
            'headers' => array_values($headers),
            'rows' => $dataRows,
            'total_rows' => count($dataRows),
        ];
    }

    /**
     * Deterministic column mapping with confidence scores (0-100).
     */
    public function detectColumnMapping(array $headers): array
    {
        $mapping = [];
        $usedFields = [];

        foreach ($headers as $header) {
            $normalized = $this->normalizeHeader($header);
            $bestField = null;
            $bestScore = 0;

            foreach (self::ALIASES as $field => $aliases) {
                if (in_array($field, $usedFields, true)) {
                    continue;
                }
                foreach ($aliases as $alias) {
                    $normAlias = $this->normalizeHeader($alias);
                    if ($normalized === $normAlias) {
                        $score = 100;
                    } elseif (str_contains($normalized, $normAlias) || str_contains($normAlias, $normalized)) {
                        $score = 80;
                    } else {
                        similar_text($normalized, $normAlias, $pct);
                        $score = (int)round($pct);
                    }

                    if ($score > $bestScore) {
                        $bestScore = $score;
                        $bestField = $field;
                    }
                }
            }

            if ($bestScore >= 65 && $bestField !== null) {
                $usedFields[] = $bestField;
                $mapping[$header] = [
                    'target_field' => $bestField,
                    'confidence' => $bestScore,
                    'needs_confirmation' => $bestScore < 85,
                ];
            } else {
                $mapping[$header] = [
                    'target_field' => '',
                    'confidence' => $bestScore,
                    'needs_confirmation' => true,
                ];
            }
        }

        return $mapping;
    }

    private function normalizeHeader(string $header): string
    {
        $s = strtolower(trim($header));
        $s = preg_replace('/[^a-z0-9]+/', ' ', $s) ?? $s;
        return trim($s);
    }
}
