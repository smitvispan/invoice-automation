<?php
declare(strict_types=1);

namespace App\Services;

use App\Helpers\Database;
use App\Helpers\DateHelper;
use App\Helpers\Money;
use App\Helpers\Security;
use PDO;

class WhatsAppService
{
    public function getSettings(): ?array
    {
        $row = Database::getInstance()->query('SELECT * FROM whatsapp_settings WHERE is_active = 1 ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function normalizePhone(string $mobile): string
    {
        $digits = preg_replace('/\D+/', '', $mobile) ?? '';
        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }
        if (strlen($digits) === 10) {
            return '91' . $digits;
        }
        return $digits;
    }

    public function sendInvoiceNotification(int $invoiceId): array
    {
        $settings = $this->getSettings();
        if (!$settings) {
            return ['success' => false, 'error' => 'WhatsApp Cloud API is not configured or inactive.'];
        }

        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('
            SELECT i.*, c.client_name, c.company_name AS client_company, c.mobile,
                   comp.legal_name, comp.trade_name
            FROM invoices i
            JOIN clients c ON c.id = i.client_id
            JOIN companies comp ON comp.id = i.company_id
            WHERE i.id = ? LIMIT 1
        ');
        $stmt->execute([$invoiceId]);
        $inv = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$inv || empty($inv['mobile'])) {
            return ['success' => false, 'error' => 'Client mobile number is missing.'];
        }

        $phone = $this->normalizePhone((string)$inv['mobile']);
        $companyName = $inv['comp_trade_name'] ?? $inv['trade_name'] ?: $inv['legal_name'];
        $amountStr = Money::format((float)$inv['grand_total'], $inv['currency']);
        $dueStr = date('d M Y', strtotime($inv['due_date']));

        if ((int)$settings['use_template'] === 1) {
            $payload = [
                'messaging_product' => 'whatsapp',
                'to' => $phone,
                'type' => 'template',
                'template' => [
                    'name' => $settings['template_name'],
                    'language' => ['code' => $settings['language_code'] ?: 'en'],
                    'components' => [[
                        'type' => 'body',
                        'parameters' => [
                            ['type' => 'text', 'text' => (string)$inv['client_name']],
                            ['type' => 'text', 'text' => (string)$inv['invoice_number']],
                            ['type' => 'text', 'text' => $amountStr],
                            ['type' => 'text', 'text' => $dueStr],
                        ],
                    ]],
                ],
            ];
            $summary = "Template {$settings['template_name']} for {$inv['invoice_number']} ({$amountStr})";
        } else {
            $text = "Hello {$inv['client_name']},\n\nYour invoice *{$inv['invoice_number']}* from *{$companyName}* has been generated.\nAmount: *{$amountStr}*\nDue Date: *{$dueStr}*\n\nThank you for your business.";
            $payload = [
                'messaging_product' => 'whatsapp',
                'to' => $phone,
                'type' => 'text',
                'text' => ['body' => $text],
            ];
            $summary = $text;
        }

        $res = $this->callMetaApi($settings, $payload);
        $this->recordLog(
            $invoiceId,
            (int)$inv['client_id'],
            $phone,
            (int)$settings['use_template'] === 1 ? 'template' : 'text',
            $summary,
            $res
        );

        return $res;
    }

    public function sendTestMessage(string $mobile, string $message): array
    {
        $settings = $this->getSettings();
        if (!$settings) {
            return ['success' => false, 'error' => 'Save WhatsApp Cloud API settings first.'];
        }
        $phone = $this->normalizePhone($mobile);
        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $phone,
            'type' => 'text',
            'text' => ['body' => $message],
        ];
        $res = $this->callMetaApi($settings, $payload);
        $this->recordLog(null, null, $phone, 'text', $message, $res);
        return $res;
    }

    private function callMetaApi(array $settings, array $payload): array
    {
        $token = Security::decrypt((string)$settings['access_token_encrypted']);
        if ($token === '') {
            return ['success' => false, 'error' => 'WhatsApp Access Token is empty or could not be decrypted.'];
        }

        $url = 'https://graph.facebook.com/v20.0/' . rawurlencode((string)$settings['phone_number_id']) . '/messages';
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        ]);
        $raw = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($curlErr !== '') {
            return ['success' => false, 'error' => 'Network error: ' . $curlErr];
        }

        $decoded = json_decode((string)$raw, true) ?: [];
        if ($httpCode >= 200 && $httpCode < 300 && !empty($decoded['messages'][0]['id'])) {
            return [
                'success' => true,
                'message_id' => $decoded['messages'][0]['id'],
                'response' => (string)$raw,
                'error' => null,
            ];
        }

        $errMsg = $decoded['error']['message'] ?? "HTTP {$httpCode}: {$raw}";
        return ['success' => false, 'message_id' => null, 'response' => (string)$raw, 'error' => $errMsg];
    }

    private function recordLog(?int $invoiceId, ?int $clientId, string $phone, string $type, string $summary, array $res): void
    {
        $pdo = Database::getInstance();
        $pdo->prepare('
            INSERT INTO whatsapp_logs (invoice_id, client_id, recipient_mobile, message_type, payload_summary, status, api_message_id, api_response, error_message, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ')->execute([
            $invoiceId,
            $clientId,
            $phone,
            $type,
            $summary,
            $res['success'] ? 'sent' : 'failed',
            $res['message_id'] ?? null,
            $res['response'] ?? null,
            $res['error'] ?? null,
            DateHelper::nowUtc(),
        ]);
    }
}
