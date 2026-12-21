<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Auth;
use App\Helpers\Database;
use App\Helpers\DateHelper;
use App\Helpers\Security;
use App\Helpers\View;
use App\Services\WhatsAppService;
use PDO;

class WhatsAppController
{
    public function index(): void
    {
        $pdo = Database::getInstance();
        $settings = $pdo->query('SELECT * FROM whatsapp_settings ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];
        $logs = $pdo->query('SELECT * FROM whatsapp_logs ORDER BY id DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC);

        View::render('whatsapp.settings', [
            'title' => 'WhatsApp Cloud API',
            'wa' => $settings,
            'logs' => $logs,
        ]);
    }

    public function save(): void
    {
        $pdo = Database::getInstance();
        $existing = $pdo->query('SELECT * FROM whatsapp_settings ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);

        $rawToken = trim((string)($_POST['access_token'] ?? ''));
        $encToken = $rawToken !== '' ? Security::encrypt($rawToken) : ($existing['access_token_encrypted'] ?? '');

        $phoneId = trim((string)($_POST['phone_number_id'] ?? ''));
        $bizId = trim((string)($_POST['business_account_id'] ?? ''));
        $tplName = trim((string)($_POST['template_name'] ?? 'invoice_notification'));
        $lang = trim((string)($_POST['language_code'] ?? 'en'));
        $useTpl = !empty($_POST['use_template']) ? 1 : 0;
        $autoSend = !empty($_POST['auto_send_on_invoice']) ? 1 : 0;
        $isActive = !empty($_POST['is_active']) ? 1 : 0;
        $now = DateHelper::nowUtc();

        if ($existing) {
            $pdo->prepare('
                UPDATE whatsapp_settings SET
                    phone_number_id = ?, business_account_id = ?, access_token_encrypted = ?,
                    template_name = ?, language_code = ?, use_template = ?, auto_send_on_invoice = ?,
                    is_active = ?, updated_at = ?
                WHERE id = ?
            ')->execute([$phoneId, $bizId ?: null, $encToken, $tplName, $lang, $useTpl, $autoSend, $isActive, $now, $existing['id']]);
        } else {
            $pdo->prepare('
                INSERT INTO whatsapp_settings (phone_number_id, business_account_id, access_token_encrypted, template_name, language_code, use_template, auto_send_on_invoice, is_active, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ')->execute([$phoneId, $bizId ?: null, $encToken, $tplName, $lang, $useTpl, $autoSend, $isActive, $now]);
        }

        Auth::audit('settings.whatsapp', 'whatsapp_settings');
        View::flash('success', 'WhatsApp Cloud API settings saved securely.');
        redirect('/whatsapp');
    }

    public function test(): void
    {
        $mobile = trim((string)($_POST['test_mobile'] ?? ''));
        $msg = trim((string)($_POST['test_message'] ?? 'Hello from InvoiceFlow AI! Your WhatsApp integration is working.'));

        if ($mobile === '') {
            View::flash('danger', 'Enter a mobile number with country code (e.g. 919876543210).');
            redirect('/whatsapp');
        }

        $res = (new WhatsAppService())->sendTestMessage($mobile, $msg);
        if ($res['success']) {
            View::flash('success', 'Test WhatsApp message sent! Message ID: ' . $res['message_id']);
        } else {
            View::flash('danger', 'WhatsApp send failed: ' . $res['error']);
        }
        redirect('/whatsapp');
    }
}
