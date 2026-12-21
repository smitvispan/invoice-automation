<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Agents\DataValidationAgent;
use App\Agents\DuplicateDetectionAgent;
use App\Agents\ExcelIntelligenceAgent;
use App\Helpers\Auth;
use App\Helpers\Database;
use App\Helpers\DateHelper;
use App\Helpers\Env;
use App\Helpers\Security;
use App\Helpers\View;
use PDO;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExcelController
{
    public function uploadForm(): void
    {
        View::render('excel.upload', ['title' => 'Excel Upload & Intelligent Import']);
    }

    public function downloadTemplate(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Billing_Import');

        $headers = array_values(ExcelIntelligenceAgent::STANDARD_FIELDS);
        $sheet->fromArray($headers, null, 'A1');

        $sampleRows = [
            ['REF-2026-01', 'CL-001', 'Rajesh Sharma', 'ABC Pvt Ltd', 'rajesh@abcpvt.example', '9876543210', 'SG Highway, Ahmedabad', '24AABCU9603R1ZM', 'Gujarat', '24', 'Website Maintenance', 'Monthly AMC & Hosting', '998314', 1, 10000, 0, 18, '2026-12-25', '2027-01-09', '10:00', 'monthly', 'Net 15', 'Thank you for your business'],
            ['REF-2026-01', 'CL-001', 'Rajesh Sharma', 'ABC Pvt Ltd', 'rajesh@abcpvt.example', '9876543210', 'SG Highway, Ahmedabad', '24AABCU9603R1ZM', 'Gujarat', '24', 'SSL Certificate', 'Annual Renewal', '998314', 1, 1500, 0, 18, '2026-12-25', '2027-01-09', '10:00', 'monthly', 'Net 15', 'Same billing reference groups items'],
        ];
        $sheet->fromArray($sampleRows, null, 'A2');

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="invoiceflow_sample_template.xlsx"');
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    public function upload(): void
    {
        if (empty($_FILES['excel_file']) || $_FILES['excel_file']['error'] !== UPLOAD_ERR_OK) {
            View::flash('danger', 'Please select a valid Excel or CSV file.');
            redirect('/excel/upload');
        }

        $file = $_FILES['excel_file'];
        $maxBytes = Env::int('MAX_UPLOAD_SIZE_MB', 20) * 1024 * 1024;
        if ($file['size'] > $maxBytes || $file['size'] <= 0) {
            View::flash('danger', 'File size exceeds allowed limit or is empty.');
            redirect('/excel/upload');
        }

        $origName = basename((string)$file['name']);
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $allowedExt = ['xlsx', 'xls', 'csv'];
        if (!in_array($ext, $allowedExt, true)) {
            View::flash('danger', 'Only .xlsx, .xls, and .csv files are permitted.');
            redirect('/excel/upload');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $allowedMimes = [
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.ms-excel',
            'text/csv',
            'text/plain',
            'application/csv',
            'application/octet-stream',
            'application/zip',
        ];
        if (!in_array($mime, $allowedMimes, true)) {
            View::flash('danger', 'Invalid file MIME type detected.');
            redirect('/excel/upload');
        }

        $storedName = bin2hex(random_bytes(16)) . '.' . $ext;
        $destPath = Security::safePath(STORAGE_PATH . '/uploads', $storedName);
        if (!$destPath || !move_uploaded_file($file['tmp_name'], $destPath)) {
            View::flash('danger', 'Failed to store uploaded file securely.');
            redirect('/excel/upload');
        }

        $fileHash = hash_file('sha256', $destPath) ?: '';
        $intel = new ExcelIntelligenceAgent();
        $sheets = $intel->getWorksheetNames($destPath);
        $selectedSheet = $sheets[0] ?? null;

        $pdo = Database::getInstance();
        $now = DateHelper::nowUtc();
        $stmt = $pdo->prepare('
            INSERT INTO excel_imports (uploaded_by, original_filename, stored_filename, file_size_bytes, file_hash, sheet_name, status, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, "uploaded", ?, ?)
        ');
        $stmt->execute([Auth::id(), $origName, $storedName, (int)$file['size'], $fileHash, $selectedSheet, $now, $now]);
        $importId = (int)$pdo->lastInsertId();

        $this->processImportRows($importId, $destPath, $selectedSheet, null, false);

        Auth::audit('excel.upload', 'excel_imports', $importId, null, ['filename' => $origName]);
        redirect('/excel/preview/' . $importId);
    }

    private function processImportRows(int $importId, string $filePath, ?string $sheetName, ?array $customMapping, bool $allowAmbiguous): void
    {
        $intel = new ExcelIntelligenceAgent();
        $validator = new DataValidationAgent();
        $dupAgent = new DuplicateDetectionAgent();

        $parsed = $intel->readSheet($filePath, $sheetName);
        $mapping = $customMapping ?: $intel->detectColumnMapping($parsed['headers']);

        $pdo = Database::getInstance();
        $pdo->prepare('DELETE FROM excel_import_rows WHERE import_id = ?')->execute([$importId]);

        $validCount = 0;
        $invalidCount = 0;
        $dupCount = 0;
        $seenFingerprints = [];
        $now = DateHelper::nowUtc();

        $ins = $pdo->prepare('
            INSERT INTO excel_import_rows (
                import_id, row_number, billing_reference, raw_data_json, normalized_data_json,
                validation_status, errors_json, warnings_json, row_fingerprint, created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');

        $chunkSize = Env::int('EXCEL_CHUNK_SIZE', 250);
        $chunks = array_chunk($parsed['rows'], max(1, $chunkSize));

        foreach ($chunks as $chunk) {
            foreach ($chunk as $row) {
                $res = $validator->validateRow($row['data'], $mapping, (int)$row['row_number'], $allowAmbiguous);
                $norm = $res['normalized'];
                $fp = $dupAgent->computeRowFingerprint($norm);

                $status = $res['valid'] ? 'valid' : 'invalid';
                if ($status === 'valid') {
                    if (in_array($fp, $seenFingerprints, true)) {
                        $status = 'duplicate';
                        $res['warnings'][] = "Row {$row['row_number']}: Duplicate row within the same upload.";
                        $dupCount++;
                    } else {
                        $seenFingerprints[] = $fp;
                        $validCount++;
                    }
                } else {
                    $invalidCount++;
                }

                $ins->execute([
                    $importId,
                    $row['row_number'],
                    $norm['billing_reference'] ?: null,
                    json_encode($row['data'], JSON_UNESCAPED_UNICODE),
                    json_encode($norm, JSON_UNESCAPED_UNICODE),
                    $status,
                    !empty($res['errors']) ? json_encode($res['errors'], JSON_UNESCAPED_UNICODE) : null,
                    !empty($res['warnings']) ? json_encode($res['warnings'], JSON_UNESCAPED_UNICODE) : null,
                    $fp,
                    $now,
                    $now,
                ]);
            }
        }

        $pdo->prepare('
            UPDATE excel_imports
            SET sheet_name = ?, column_mapping_json = ?, total_rows = ?, valid_rows = ?, invalid_rows = ?, duplicate_rows = ?, status = "validated", updated_at = ?
            WHERE id = ?
        ')->execute([
            $sheetName,
            json_encode($mapping, JSON_UNESCAPED_UNICODE),
            $parsed['total_rows'],
            $validCount,
            $invalidCount,
            $dupCount,
            $now,
            $importId,
        ]);
    }

    public function preview(string $id): void
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT * FROM excel_imports WHERE id = ? LIMIT 1');
        $stmt->execute([(int)$id]);
        $import = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$import) {
            View::flash('danger', 'Import record not found.');
            redirect('/excel/history');
        }

        $filePath = Security::safePath(STORAGE_PATH . '/uploads', $import['stored_filename']);
        $sheets = ($filePath && is_file($filePath)) ? (new ExcelIntelligenceAgent())->getWorksheetNames($filePath) : [];

        $rowsStmt = $pdo->prepare('SELECT * FROM excel_import_rows WHERE import_id = ? ORDER BY row_number ASC LIMIT 500');
        $rowsStmt->execute([(int)$id]);
        $rows = $rowsStmt->fetchAll(PDO::FETCH_ASSOC);

        View::render('excel.preview', [
            'title' => 'Import Preview #' . $import['id'],
            'import' => $import,
            'sheets' => $sheets,
            'mapping' => json_decode((string)$import['column_mapping_json'], true) ?: [],
            'rows' => $rows,
            'standardFields' => ExcelIntelligenceAgent::STANDARD_FIELDS,
        ]);
    }

    public function remap(string $id): void
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT * FROM excel_imports WHERE id = ? LIMIT 1');
        $stmt->execute([(int)$id]);
        $import = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$import) {
            redirect('/excel/history');
        }

        $filePath = Security::safePath(STORAGE_PATH . '/uploads', $import['stored_filename']);
        if (!$filePath || !is_file($filePath)) {
            View::flash('danger', 'Uploaded file no longer exists on disk.');
            redirect('/excel/history');
        }

        $sheetName = $_POST['sheet_name'] ?? $import['sheet_name'];
        $postedMap = $_POST['mapping'] ?? [];
        $allowAmbiguous = !empty($_POST['allow_ambiguous_dates']);

        $formattedMap = [];
        foreach ($postedMap as $excelHeader => $targetField) {
            $formattedMap[$excelHeader] = [
                'target_field' => trim((string)$targetField),
                'confidence' => 100,
                'needs_confirmation' => false,
            ];
        }

        $this->processImportRows((int)$id, $filePath, $sheetName, $formattedMap, $allowAmbiguous);
        View::flash('success', 'Column mapping and validation updated.');
        redirect('/excel/preview/' . $id);
    }

    public function approve(string $id): void
    {
        $pdo = Database::getInstance();
        $importId = (int)$id;
        $stmt = $pdo->prepare('SELECT * FROM excel_imports WHERE id = ? LIMIT 1');
        $stmt->execute([$importId]);
        $import = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$import || $import['status'] === 'approved') {
            View::flash('warning', 'Import already approved or not found.');
            redirect('/excel/history');
        }

        $rowsStmt = $pdo->prepare('SELECT * FROM excel_import_rows WHERE import_id = ? AND validation_status = "valid" ORDER BY row_number ASC');
        $rowsStmt->execute([$importId]);
        $validRows = $rowsStmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($validRows)) {
            View::flash('danger', 'No valid rows available to approve.');
            redirect('/excel/preview/' . $importId);
        }

        $approvePast = !empty($_POST['approve_past_dates']);
        $todayLocal = (new \DateTimeImmutable('now', new \DateTimeZone(DateHelper::localTimezone())))->format('Y-m-d');
        $dupAgent = new DuplicateDetectionAgent();

        // Group rows by billing_reference (or individual row if blank) + email + invoice_date
        $groups = [];
        foreach ($validRows as $r) {
            $n = json_decode((string)$r['normalized_data_json'], true);
            $ref = $n['billing_reference'] !== '' ? $n['billing_reference'] : ('ROW_' . $r['row_number']);
            $gKey = strtolower($n['email']) . '|' . $n['invoice_date'] . '|' . $ref;
            $groups[$gKey][] = ['row' => $r, 'norm' => $n];
        }

        $createdCount = 0;
        $skippedDup = 0;
        $now = DateHelper::nowUtc();

        Database::transaction(function (PDO $pdo) use ($groups, $importId, $approvePast, $todayLocal, $dupAgent, &$createdCount, &$skippedDup, $now): void {
            foreach ($groups as $gKey => $entries) {
                $first = $entries[0]['norm'];

                // Find or create client
                $cStmt = $pdo->prepare('SELECT id FROM clients WHERE email = ? LIMIT 1');
                $cStmt->execute([$first['email']]);
                $clientId = $cStmt->fetchColumn();

                if (!$clientId) {
                    $cIns = $pdo->prepare('
                        INSERT INTO clients (client_code, client_name, company_name, email, mobile, gstin, state, state_code, payment_terms_text, status, created_at, updated_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "active", ?, ?)
                    ');
                    $cIns->execute([
                        $first['client_id'] ?: null,
                        $first['client_name'],
                        $first['company_name'] ?: null,
                        $first['email'],
                        $first['mobile'] ?: null,
                        $first['gstin'] ?: null,
                        $first['state'] ?: null,
                        $first['state_code'] ?: null,
                        $first['payment_terms'] ?: null,
                        $now,
                        $now,
                    ]);
                    $clientId = (int)$pdo->lastInsertId();

                    if ($first['billing_address'] !== '') {
                        $pdo->prepare('INSERT INTO client_addresses (client_id, address_type, address_line1, state, state_code, is_primary, created_at, updated_at) VALUES (?, "billing", ?, ?, ?, 1, ?, ?)')
                            ->execute([$clientId, $first['billing_address'], $first['state'] ?: null, $first['state_code'] ?: null, $now, $now]);
                    }
                }

                $items = array_map(static fn($e) => [
                    'service_name' => $e['norm']['service_name'],
                    'description' => $e['norm']['service_description'],
                    'hsn_sac_code' => $e['norm']['hsn_sac_code'],
                    'quantity' => $e['norm']['quantity'],
                    'unit_price' => $e['norm']['unit_price'],
                    'discount_amount' => $e['norm']['discount'],
                    'gst_rate' => $e['norm']['gst_percentage'],
                ], $entries);

                $idempKey = $dupAgent->buildScheduleIdempotencyKey($first['email'], $first['invoice_date'], $first['billing_reference'], $items);
                if ($dupAgent->checkScheduleDuplicate($first['email'], $first['invoice_date'], $first['billing_reference'], $items)) {
                    $skippedDup++;
                    continue;
                }

                $isPast = $first['invoice_date'] < $todayLocal ? 1 : 0;
                $pastApproved = ($isPast && $approvePast) ? 1 : 0;
                $status = ($isPast && !$approvePast) ? 'pending_approval' : 'active';
                $nextRunUtc = DateHelper::localToUtc($first['invoice_date'] . ' ' . $first['send_time']);

                $sIns = $pdo->prepare('
                    INSERT INTO billing_schedules (
                        company_id, client_id, import_id, billing_reference, frequency,
                        invoice_date, due_date, send_time, next_run_at, items_json,
                        payment_terms, notes, is_past_dated, past_date_approved,
                        approved_by, approved_at, status, idempotency_key, created_at, updated_at
                    ) VALUES (1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ');
                $sIns->execute([
                    $clientId,
                    $importId,
                    $first['billing_reference'] ?: null,
                    $first['billing_frequency'],
                    $first['invoice_date'],
                    $first['due_date'],
                    $first['send_time'],
                    $nextRunUtc,
                    json_encode($items, JSON_UNESCAPED_UNICODE),
                    $first['payment_terms'] ?: null,
                    $first['additional_notes'] ?: null,
                    $isPast,
                    $pastApproved,
                    Auth::id(),
                    $now,
                    $status,
                    $idempKey,
                    $now,
                    $now,
                ]);
                $createdCount++;
            }

            $pdo->prepare('UPDATE excel_imports SET status = "approved", approved_by = ?, approved_at = ?, updated_at = ? WHERE id = ?')
                ->execute([Auth::id(), $now, $now, $importId]);
            $pdo->prepare('UPDATE excel_import_rows SET validation_status = "imported", updated_at = ? WHERE import_id = ? AND validation_status = "valid"')
                ->execute([$now, $importId]);
        });

        Auth::audit('excel.approve', 'excel_imports', $importId, null, ['schedules_created' => $createdCount]);
        View::flash('success', "Approved! {$createdCount} billing schedule(s) created" . ($skippedDup ? " ({$skippedDup} duplicates skipped)." : '.'));
        redirect('/schedules');
    }

    public function reject(string $id): void
    {
        $pdo = Database::getInstance();
        $pdo->prepare('UPDATE excel_imports SET status = "rejected", updated_at = ? WHERE id = ?')
            ->execute([DateHelper::nowUtc(), (int)$id]);
        View::flash('info', 'Import marked as rejected.');
        redirect('/excel/history');
    }

    public function history(): void
    {
        $pdo = Database::getInstance();
        $imports = $pdo->query('
            SELECT ei.*, u.name AS uploaded_by_name
            FROM excel_imports ei
            JOIN users u ON u.id = ei.uploaded_by
            ORDER BY ei.id DESC
            LIMIT 100
        ')->fetchAll(PDO::FETCH_ASSOC);

        View::render('excel.history', ['title' => 'Import History', 'imports' => $imports]);
    }
}
