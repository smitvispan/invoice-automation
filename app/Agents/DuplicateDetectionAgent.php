<?php
declare(strict_types=1);

namespace App\Agents;

use App\Helpers\Database;
use PDO;

class DuplicateDetectionAgent extends BaseAgent
{
    public function getName(): string
    {
        return 'DuplicateDetectionAgent';
    }

    public function computeRowFingerprint(array $normalized): string
    {
        $keyParts = [
            strtolower(trim((string)($normalized['email'] ?? ''))),
            strtolower(trim((string)($normalized['billing_reference'] ?? ''))),
            strtolower(trim((string)($normalized['service_name'] ?? ''))),
            (string)($normalized['invoice_date'] ?? ''),
            number_format((float)($normalized['unit_price'] ?? 0), 2, '.', ''),
            number_format((float)($normalized['quantity'] ?? 1), 3, '.', ''),
        ];
        return hash('sha256', implode('|', $keyParts));
    }

    public function isDuplicateFileHash(string $fileHash): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT id FROM excel_imports WHERE file_hash = ? AND status IN ("approved", "processed") LIMIT 1');
        $stmt->execute([$fileHash]);
        return (bool)$stmt->fetchColumn();
    }

    public function checkScheduleDuplicate(string $email, string $invoiceDate, string $billingReference, array $items): bool
    {
        $pdo = Database::getInstance();
        $idempotencyKey = $this->buildScheduleIdempotencyKey($email, $invoiceDate, $billingReference, $items);
        $stmt = $pdo->prepare('SELECT id FROM billing_schedules WHERE idempotency_key = ? AND status != "cancelled" LIMIT 1');
        $stmt->execute([$idempotencyKey]);
        return (bool)$stmt->fetchColumn();
    }

    public function buildScheduleIdempotencyKey(string $email, string $invoiceDate, string $billingReference, array $items): string
    {
        $itemSig = array_map(static fn($i) => ($i['service_name'] ?? '') . ':' . ($i['quantity'] ?? 1) . ':' . ($i['unit_price'] ?? 0), $items);
        sort($itemSig);
        return hash('sha256', strtolower(trim($email)) . '|' . $invoiceDate . '|' . $billingReference . '|' . implode(',', $itemSig));
    }
}
