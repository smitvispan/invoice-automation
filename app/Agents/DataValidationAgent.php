<?php
declare(strict_types=1);

namespace App\Agents;

use App\Helpers\DateHelper;
use App\Helpers\Money;

class DataValidationAgent extends BaseAgent
{
    public function getName(): string
    {
        return 'DataValidationAgent';
    }

    /**
     * Validate a single mapped row.
     * Returns ['valid' => bool, 'normalized' => array, 'errors' => array, 'warnings' => array].
     */
    public function validateRow(array $rawRow, array $columnMapping, int $rowNumber, bool $allowAmbiguousDates = false): array
    {
        $mapped = $this->applyMapping($rawRow, $columnMapping);
        $errors = [];
        $warnings = [];

        $clientName = trim((string)($mapped['client_name'] ?? ''));
        $companyName = trim((string)($mapped['company_name'] ?? ''));
        $email = strtolower(trim((string)($mapped['email'] ?? '')));
        $mobile = trim((string)($mapped['mobile'] ?? ''));
        $gstin = strtoupper(trim((string)($mapped['gstin'] ?? '')));
        $serviceName = trim((string)($mapped['service_name'] ?? ''));

        if ($clientName === '' && $companyName === '') {
            $errors[] = "Row {$rowNumber}: Client Name or Company Name is required. Suggestion: Provide a valid client name.";
        }
        if ($clientName === '' && $companyName !== '') {
            $clientName = $companyName;
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Row {$rowNumber}: Invalid or missing Email Address ('{$email}'). Suggestion: Use format name@domain.com.";
        }

        if ($gstin !== '' && !preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/', $gstin)) {
            $errors[] = "Row {$rowNumber}: Invalid GSTIN format ('{$gstin}'). Suggestion: GSTIN must be 15 alphanumeric characters (e.g., 24AABCU9603R1ZM).";
        }

        if ($serviceName === '') {
            $errors[] = "Row {$rowNumber}: Service Name is required. Suggestion: Specify the billed service or item.";
        }

        $qtyRaw = $mapped['quantity'] ?? 1;
        if ($qtyRaw === '' || $qtyRaw === null) {
            $qtyRaw = 1;
        }
        if (!is_numeric($qtyRaw) || (float)$qtyRaw <= 0) {
            $errors[] = "Row {$rowNumber}: Quantity must be a positive number. Suggestion: Enter a value > 0.";
        }
        $qty = is_numeric($qtyRaw) ? (float)$qtyRaw : 0.0;

        $priceRaw = $mapped['unit_price'] ?? null;
        $priceClean = is_string($priceRaw) ? str_replace([',', '₹', '$', 'INR', ' '], '', $priceRaw) : $priceRaw;
        if ($priceClean === null || $priceClean === '' || !is_numeric($priceClean) || (float)$priceClean < 0) {
            $errors[] = "Row {$rowNumber}: Unit Price must be a non-negative number. Suggestion: Remove currency symbols or text.";
        }
        $unitPrice = is_numeric($priceClean) ? Money::round((float)$priceClean) : 0.0;

        $discRaw = $mapped['discount'] ?? 0;
        $discClean = is_string($discRaw) ? str_replace([',', '₹', '$', 'INR', ' '], '', $discRaw) : $discRaw;
        if ($discClean === '' || $discClean === null) {
            $discClean = 0;
        }
        if (!is_numeric($discClean) || (float)$discClean < 0) {
            $errors[] = "Row {$rowNumber}: Discount cannot be negative.";
        }
        $discount = is_numeric($discClean) ? Money::round((float)$discClean) : 0.0;

        if (($qty * $unitPrice) - $discount < 0) {
            $errors[] = "Row {$rowNumber}: Net line total cannot be negative (Discount exceeds Qty * Unit Price).";
        }

        $gstRaw = $mapped['gst_percentage'] ?? 0;
        $gstClean = is_string($gstRaw) ? str_replace(['%', ' '], '', $gstRaw) : $gstRaw;
        if ($gstClean === '' || $gstClean === null) {
            $gstClean = 0;
        }
        if (!is_numeric($gstClean) || (float)$gstClean < 0 || (float)$gstClean > 100) {
            $errors[] = "Row {$rowNumber}: GST Percentage must be between 0 and 100.";
        }
        $gstPct = is_numeric($gstClean) ? Money::round((float)$gstClean) : 0.0;

        $invDateParsed = DateHelper::parseExcelDate($mapped['invoice_date'] ?? null, $allowAmbiguousDates);
        if ($invDateParsed['error'] !== null) {
            $errors[] = "Row {$rowNumber}: Invoice Date - " . $invDateParsed['error'];
        } elseif ($invDateParsed['ambiguous']) {
            $warnings[] = "Row {$rowNumber}: Invoice Date was ambiguous and interpreted as {$invDateParsed['date']}.";
        }
        $invoiceDate = $invDateParsed['date'];

        $dueDate = null;
        if (!empty($mapped['due_date'])) {
            $dueDateParsed = DateHelper::parseExcelDate($mapped['due_date'], $allowAmbiguousDates);
            if ($dueDateParsed['error'] !== null) {
                $errors[] = "Row {$rowNumber}: Due Date - " . $dueDateParsed['error'];
            } else {
                $dueDate = $dueDateParsed['date'];
            }
        } elseif ($invoiceDate !== null) {
            $dueDate = date('Y-m-d', strtotime($invoiceDate . ' +15 days'));
        }

        if ($invoiceDate !== null && $dueDate !== null && $dueDate < $invoiceDate) {
            $errors[] = "Row {$rowNumber}: Due Date ({$dueDate}) cannot be earlier than Invoice Date ({$invoiceDate}).";
        }

        $sendTime = trim((string)($mapped['send_time'] ?? '10:00'));
        $sendTimeNormalized = $this->normalizeTime($sendTime);
        if ($sendTimeNormalized === null) {
            $errors[] = "Row {$rowNumber}: Invalid Send Time ('{$sendTime}'). Suggestion: Use HH:MM (e.g., 10:00 or 10:00 AM).";
            $sendTimeNormalized = '10:00:00';
        }

        $freqRaw = strtolower(trim((string)($mapped['billing_frequency'] ?? 'one_time')));
        $freqMap = [
            '' => 'one_time',
            'one-time' => 'one_time',
            'one time' => 'one_time',
            'once' => 'one_time',
            'one_time' => 'one_time',
            'monthly' => 'monthly',
            'quarterly' => 'quarterly',
            'half-yearly' => 'half_yearly',
            'half yearly' => 'half_yearly',
            'half_yearly' => 'half_yearly',
            'yearly' => 'yearly',
            'annual' => 'yearly',
            'annually' => 'yearly',
        ];
        $frequency = $freqMap[$freqRaw] ?? null;
        if ($frequency === null) {
            $errors[] = "Row {$rowNumber}: Unsupported Billing Frequency ('{$freqRaw}'). Suggestion: Use one_time, monthly, quarterly, half_yearly, or yearly.";
            $frequency = 'one_time';
        }

        // State code extraction from GSTIN if missing
        $stateCode = trim((string)($mapped['state_code'] ?? ''));
        if ($stateCode === '' && $gstin !== '' && strlen($gstin) >= 2) {
            $stateCode = substr($gstin, 0, 2);
        }

        $normalized = [
            'billing_reference' => trim((string)($mapped['billing_reference'] ?? '')),
            'client_id' => trim((string)($mapped['client_id'] ?? '')),
            'client_name' => $clientName,
            'company_name' => $companyName,
            'email' => $email,
            'mobile' => $mobile,
            'billing_address' => trim((string)($mapped['billing_address'] ?? '')),
            'gstin' => $gstin,
            'state' => trim((string)($mapped['state'] ?? '')),
            'state_code' => $stateCode,
            'service_name' => $serviceName,
            'service_description' => trim((string)($mapped['service_description'] ?? '')),
            'hsn_sac_code' => trim((string)($mapped['hsn_sac_code'] ?? '')),
            'quantity' => $qty,
            'unit_price' => $unitPrice,
            'discount' => $discount,
            'gst_percentage' => $gstPct,
            'invoice_date' => $invoiceDate,
            'due_date' => $dueDate,
            'send_time' => $sendTimeNormalized,
            'billing_frequency' => $frequency,
            'payment_terms' => trim((string)($mapped['payment_terms'] ?? '')),
            'additional_notes' => trim((string)($mapped['additional_notes'] ?? '')),
        ];

        return [
            'valid' => empty($errors),
            'normalized' => $normalized,
            'errors' => $errors,
            'warnings' => $warnings,
        ];
    }

    private function applyMapping(array $rawRow, array $columnMapping): array
    {
        $out = [];
        foreach ($columnMapping as $excelCol => $targetField) {
            $field = is_array($targetField) ? ($targetField['target_field'] ?? '') : (string)$targetField;
            if ($field !== '' && array_key_exists($excelCol, $rawRow)) {
                $out[$field] = $rawRow[$excelCol];
            }
        }
        return $out;
    }

    private function normalizeTime(string $time): ?string
    {
        if ($time === '') {
            return '10:00:00';
        }
        $ts = strtotime($time);
        if ($ts === false) {
            return null;
        }
        return date('H:i:s', $ts);
    }
}
