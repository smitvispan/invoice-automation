<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Agents\CommunicationAgent;
use App\Helpers\Auth;
use App\Helpers\Database;
use App\Helpers\DateHelper;
use App\Helpers\Security;
use App\Helpers\View;
use App\Services\SettingsService;
use PDO;

class SettingsController
{
    public function company(): void
    {
        $company = Database::getInstance()->query('SELECT * FROM companies WHERE id = 1 LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];
        View::render('settings.company', ['title' => 'Company Settings', 'company' => $company]);
    }

    public function asset(string $type): void
    {
        $company = Database::getInstance()->query('SELECT logo_path, signature_path FROM companies WHERE id = 1 LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];
        $file = $type === 'signature' ? ($company['signature_path'] ?? '') : ($company['logo_path'] ?? '');
        $path = $file !== '' ? Security::safePath(STORAGE_PATH . '/uploads', $file) : null;
        if (!$path || !is_file($path)) {
            http_response_code(404);
            exit;
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        header('Content-Type: ' . ($finfo->file($path) ?: 'image/png'));
        readfile($path);
        exit;
    }

    public function saveCompany(): void
    {
        $pdo = Database::getInstance();
        $logoPath = $_POST['existing_logo'] ?? null;
        $sigPath = $_POST['existing_signature'] ?? null;

        $handleImage = static function (string $field, string $prefix): ?string {
            if (empty($_FILES[$field]['tmp_name']) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
                return null;
            }
            if ($_FILES[$field]['size'] > 2 * 1024 * 1024) {
                return null;
            }
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($_FILES[$field]['tmp_name']);
            $extMap = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'image/svg+xml' => 'svg'];
            if (!isset($extMap[$mime])) {
                View::flash('warning', ucfirst($field) . ' skipped: only PNG, JPG, WebP, or SVG images are allowed.');
                return null;
            }
            $name = $prefix . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $extMap[$mime];
            if (move_uploaded_file($_FILES[$field]['tmp_name'], STORAGE_PATH . '/uploads/' . $name)) {
                return $name;
            }
            return null;
        };

        if (!empty($_POST['remove_logo'])) {
            $logoPath = null;
        }
        if (!empty($_POST['remove_signature'])) {
            $sigPath = null;
        }
        if ($newLogo = $handleImage('logo', 'company_logo')) {
            $logoPath = $newLogo;
        }
        if ($newSig = $handleImage('signature', 'company_sig')) {
            $sigPath = $newSig;
        }

        $pdo->prepare('
            UPDATE companies SET
                legal_name = ?, trade_name = ?, email = ?, phone = ?, website = ?,
                address_line1 = ?, address_line2 = ?, city = ?, state = ?, state_code = ?, postal_code = ?, country = ?,
                gstin = ?, pan = ?, is_gst_registered = ?, brand_color = ?, logo_path = ?, signature_path = ?,
                bank_name = ?, bank_account_name = ?, bank_account_number = ?, bank_ifsc = ?, bank_branch = ?,
                upi_id = ?, upi_qr_enabled = ?, default_payment_terms = ?, default_terms_conditions = ?, updated_at = ?
            WHERE id = 1
        ')->execute([
            trim((string)$_POST['legal_name']),
            trim((string)($_POST['trade_name'] ?? '')),
            trim((string)$_POST['email']),
            trim((string)($_POST['phone'] ?? '')),
            trim((string)($_POST['website'] ?? '')),
            trim((string)$_POST['address_line1']),
            trim((string)($_POST['address_line2'] ?? '')),
            trim((string)$_POST['city']),
            trim((string)$_POST['state']),
            trim((string)$_POST['state_code']),
            trim((string)$_POST['postal_code']),
            trim((string)($_POST['country'] ?? 'India')),
            strtoupper(trim((string)($_POST['gstin'] ?? ''))),
            strtoupper(trim((string)($_POST['pan'] ?? ''))),
            !empty($_POST['is_gst_registered']) ? 1 : 0,
            trim((string)($_POST['brand_color'] ?? '#2563eb')),
            $logoPath,
            $sigPath,
            trim((string)($_POST['bank_name'] ?? '')),
            trim((string)($_POST['bank_account_name'] ?? '')),
            trim((string)($_POST['bank_account_number'] ?? '')),
            strtoupper(trim((string)($_POST['bank_ifsc'] ?? ''))),
            trim((string)($_POST['bank_branch'] ?? '')),
            trim((string)($_POST['upi_id'] ?? '')),
            !empty($_POST['upi_qr_enabled']) ? 1 : 0,
            trim((string)($_POST['default_payment_terms'] ?? '')),
            trim((string)($_POST['default_terms_conditions'] ?? '')),
            DateHelper::nowUtc(),
        ]);

        // Invalidate cached PDFs so next download reflects updated company/logo immediately
        $pdo->exec('UPDATE invoices SET pdf_path = NULL');

        Auth::audit('settings.company', 'companies', 1);
        View::flash('success', 'Company profile & logo saved. All future PDF downloads will use the updated details.');
        redirect('/settings/company');
    }

    public function smtp(): void
    {
        $smtp = Database::getInstance()->query('SELECT * FROM smtp_settings ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];
        View::render('settings.smtp', ['title' => 'SMTP Settings', 'smtp' => $smtp]);
    }

    public function saveSmtp(): void
    {
        $pdo = Database::getInstance();
        $existing = $pdo->query('SELECT * FROM smtp_settings ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        $rawPass = (string)($_POST['password'] ?? '');
        $encPass = $rawPass !== '' ? Security::encrypt($rawPass) : ($existing['password_encrypted'] ?? '');

        if ($existing) {
            $pdo->prepare('
                UPDATE smtp_settings SET
                    provider_preset = ?, host = ?, port = ?, encryption = ?, username = ?,
                    password_encrypted = ?, from_name = ?, from_email = ?, reply_to_email = ?,
                    rate_limit_per_minute = ?, is_active = 1, updated_at = ?
                WHERE id = ?
            ')->execute([
                $_POST['provider_preset'] ?? 'custom',
                trim((string)$_POST['host']),
                (int)($_POST['port'] ?? 587),
                $_POST['encryption'] ?? 'tls',
                trim((string)$_POST['username']),
                $encPass,
                trim((string)$_POST['from_name']),
                trim((string)$_POST['from_email']),
                trim((string)($_POST['reply_to_email'] ?? '')),
                max(1, (int)($_POST['rate_limit_per_minute'] ?? 30)),
                DateHelper::nowUtc(),
                $existing['id'],
            ]);
        } else {
            $pdo->prepare('
                INSERT INTO smtp_settings (provider_preset, host, port, encryption, username, password_encrypted, from_name, from_email, reply_to_email, rate_limit_per_minute, is_active, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?)
            ')->execute([
                $_POST['provider_preset'] ?? 'custom',
                trim((string)$_POST['host']),
                (int)($_POST['port'] ?? 587),
                $_POST['encryption'] ?? 'tls',
                trim((string)$_POST['username']),
                $encPass,
                trim((string)$_POST['from_name']),
                trim((string)$_POST['from_email']),
                trim((string)($_POST['reply_to_email'] ?? '')),
                max(1, (int)($_POST['rate_limit_per_minute'] ?? 30)),
                DateHelper::nowUtc(),
            ]);
        }

        Auth::audit('settings.smtp', 'smtp_settings');
        View::flash('success', 'SMTP settings saved securely (credentials encrypted).');
        redirect('/settings/smtp');
    }

    public function testSmtp(): void
    {
        $pdo = Database::getInstance();
        $smtp = $pdo->query('SELECT * FROM smtp_settings WHERE is_active = 1 ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        $testTo = trim((string)($_POST['test_email'] ?? Auth::user()['email'] ?? ''));

        if (!$smtp || !filter_var($testTo, FILTER_VALIDATE_EMAIL)) {
            View::flash('danger', 'Save valid SMTP settings and enter a valid test email.');
            redirect('/settings/smtp');
        }

        $res = (new CommunicationAgent())->sendViaSmtp($smtp, $testTo, 'Administrator', 'InvoiceFlow AI SMTP Test', 'This is a test email from InvoiceFlow AI confirming your SMTP configuration.');
        $pdo->prepare('UPDATE smtp_settings SET last_tested_at = ?, last_test_status = ? WHERE id = ?')
            ->execute([DateHelper::nowUtc(), $res['success'] ? 'success' : 'failed', $smtp['id']]);

        if ($res['success']) {
            View::flash('success', "Test email accepted by SMTP server for {$testTo}.");
        } else {
            View::flash('danger', 'SMTP test failed: ' . $res['error']);
        }
        redirect('/settings/smtp');
    }

    public function tax(): void
    {
        $settings = SettingsService::getGroup('tax');
        View::render('settings.tax', ['title' => 'Tax & Numbering Settings', 'settings' => $settings]);
    }

    public function saveTax(): void
    {
        SettingsService::set('tax', 'gst_enabled', !empty($_POST['gst_enabled']), 'boolean');
        SettingsService::set('tax', 'default_gst_rate', (string)($_POST['default_gst_rate'] ?? '18.00'), 'string');
        SettingsService::set('tax', 'invoice_prefix', trim((string)($_POST['invoice_prefix'] ?? 'INV')), 'string');
        SettingsService::set('tax', 'invoice_number_format', trim((string)($_POST['invoice_number_format'] ?? '{PREFIX}-{FY}-{NUM}')), 'string');
        SettingsService::set('tax', 'invoice_padding', max(3, (int)($_POST['invoice_padding'] ?? 4)), 'integer');
        View::flash('success', 'Tax and invoice numbering settings saved.');
        redirect('/settings/tax');
    }

    public function general(): void
    {
        $settings = SettingsService::getGroup('general');
        View::render('settings.general', ['title' => 'General Settings', 'settings' => $settings]);
    }

    public function saveGeneral(): void
    {
        SettingsService::set('general', 'app_name', trim((string)($_POST['app_name'] ?? 'InvoiceFlow AI')), 'string');
        SettingsService::set('general', 'timezone', trim((string)($_POST['timezone'] ?? 'Asia/Kolkata')), 'string');
        SettingsService::set('general', 'currency', trim((string)($_POST['currency'] ?? 'INR')), 'string');
        SettingsService::set('general', 'date_format', trim((string)($_POST['date_format'] ?? 'd M Y')), 'string');
        View::flash('success', 'General settings updated.');
        redirect('/settings/general');
    }
}
