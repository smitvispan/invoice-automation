<?php
declare(strict_types=1);

namespace App\Agents;

use App\Helpers\Database;
use App\Helpers\DateHelper;
use App\Helpers\Money;
use App\Helpers\Security;
use App\Services\SettingsService;
use PDO;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

class CommunicationAgent extends BaseAgent
{
    public function getName(): string
    {
        return 'CommunicationAgent';
    }

    public function queueInvoiceEmail(int $invoiceId, ?string $scheduledAtUtc = null): ?int
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('
            SELECT i.*, c.client_name, c.company_name AS client_company, c.email AS client_email, c.email_template_id,
                   comp.legal_name AS comp_name, comp.trade_name AS comp_trade_name
            FROM invoices i
            JOIN clients c ON c.id = i.client_id
            JOIN companies comp ON comp.id = i.company_id
            WHERE i.id = ? LIMIT 1
        ');
        $stmt->execute([$invoiceId]);
        $inv = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$inv || empty($inv['client_email'])) {
            return null;
        }

        $itemsStmt = $pdo->prepare('SELECT service_name FROM invoice_items WHERE invoice_id = ? ORDER BY sort_order ASC');
        $itemsStmt->execute([$invoiceId]);
        $serviceNames = $itemsStmt->fetchAll(PDO::FETCH_COLUMN);
        $serviceLabel = !empty($serviceNames) ? implode(', ', array_slice($serviceNames, 0, 3)) : 'Services';

        $tpl = null;
        if (!empty($inv['email_template_id'])) {
            $tStmt = $pdo->prepare('SELECT * FROM email_templates WHERE id = ? AND is_active = 1 LIMIT 1');
            $tStmt->execute([$inv['email_template_id']]);
            $tpl = $tStmt->fetch(PDO::FETCH_ASSOC);
        }
        if (!$tpl) {
            $tpl = $pdo->query('SELECT * FROM email_templates WHERE category = "invoice" AND is_default = 1 LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        }

        $companyName = $inv['comp_trade_name'] ?: $inv['comp_name'];
        $vars = [
            '{{client_name}}' => $inv['client_name'],
            '{{company_name}}' => $companyName,
            '{{service_name}}' => $serviceLabel,
            '{{invoice_number}}' => $inv['invoice_number'],
            '{{invoice_date}}' => date('d M Y', strtotime($inv['invoice_date'])),
            '{{due_date}}' => date('d M Y', strtotime($inv['due_date'])),
            '{{total_amount}}' => Money::format((float)$inv['grand_total'], $inv['currency']),
            '{{balance_due}}' => Money::format((float)$inv['balance_due'], $inv['currency']),
        ];

        $subject = strtr($tpl['subject'] ?? 'Invoice {{invoice_number}} – {{company_name}}', $vars);
        $body = strtr($tpl['body'] ?? "Dear {{client_name}},\n\nPlease find attached your invoice {{invoice_number}}.", $vars);

        $idempKey = 'inv_email_' . $invoiceId;
        $now = DateHelper::nowUtc();
        $sched = $scheduledAtUtc ?? $now;

        $ins = $pdo->prepare('
            INSERT IGNORE INTO email_queue (
                invoice_id, client_id, recipient_email, recipient_name, subject, body,
                attachment_path, email_type, status, max_attempts, scheduled_at,
                is_test_mode, idempotency_key, created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, "invoice", "pending", ?, ?, ?, ?, ?, ?)
        ');
        $ins->execute([
            $invoiceId,
            $inv['client_id'],
            $inv['client_email'],
            $inv['client_name'],
            $subject,
            $body,
            $inv['pdf_path'],
            (int)SettingsService::get('max_email_retries', 5),
            $sched,
            SettingsService::get('test_mode', true) ? 1 : 0,
            $idempKey,
            $now,
            $now,
        ]);

        return (int)$pdo->lastInsertId() ?: null;
    }

    public function processQueue(int $batchLimit = 20): array
    {
        $stats = ['processed' => 0, 'sent' => 0, 'retried' => 0, 'failed' => 0];
        $pdo = Database::getInstance();

        $smtp = $pdo->query('SELECT * FROM smtp_settings WHERE is_active = 1 ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        if (!$smtp) {
            $this->log('process_queue', 'warning', 'No active SMTP configuration found.');
            return $stats;
        }

        $rateLimit = min($batchLimit, max(1, (int)($smtp['rate_limit_per_minute'] ?? 30)));
        $now = DateHelper::nowUtc();

        $stmt = $pdo->prepare('
            SELECT * FROM email_queue
            WHERE status = "pending"
              AND scheduled_at <= ?
              AND (next_retry_at IS NULL OR next_retry_at <= ?)
            ORDER BY scheduled_at ASC
            LIMIT ' . $rateLimit
        );
        $stmt->execute([$now, $now]);
        $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $workerId = gethostname() . ':' . getmypid();
        $isTestMode = (bool)SettingsService::get('test_mode', true);
        $testEmail = (string)SettingsService::get('test_recipient_email', '');

        foreach ($jobs as $job) {
            // Claim atomically
            $claim = $pdo->prepare('UPDATE email_queue SET status = "processing", locked_by = ?, locked_at = ? WHERE id = ? AND status = "pending"');
            $claim->execute([$workerId, $now, $job['id']]);
            if ($claim->rowCount() === 0) {
                continue;
            }

            $stats['processed']++;
            $attempt = (int)$job['attempts'] + 1;
            $targetEmail = ($isTestMode && filter_var($testEmail, FILTER_VALIDATE_EMAIL)) ? $testEmail : $job['recipient_email'];
            $subject = $isTestMode ? '[TEST MODE -> ' . $job['recipient_email'] . '] ' . $job['subject'] : $job['subject'];

            $result = $this->sendViaSmtp($smtp, $targetEmail, (string)$job['recipient_name'], $subject, (string)$job['body'], $job['attachment_path']);

            if ($result['success']) {
                $sentAt = DateHelper::nowUtc();
                $pdo->prepare('UPDATE email_queue SET status = "sent", attempts = ?, sent_at = ?, smtp_response = ?, locked_by = NULL, locked_at = NULL, updated_at = ? WHERE id = ?')
                    ->execute([$attempt, $sentAt, $result['response'], $sentAt, $job['id']]);

                if (!empty($job['invoice_id']) && $job['email_type'] === 'invoice') {
                    $pdo->prepare('UPDATE invoices SET status = "sent", sent_at = ?, updated_at = ? WHERE id = ? AND status = "finalized"')
                        ->execute([$sentAt, $sentAt, $job['invoice_id']]);
                }

                $this->recordEmailLog((int)$job['id'], $job['invoice_id'] ? (int)$job['invoice_id'] : null, $job['client_id'] ? (int)$job['client_id'] : null, $targetEmail, $subject, $isTestMode ? 'test_redirected' : 'accepted_by_smtp', '250', $result['response'], null, $attempt);
                $stats['sent']++;
            } else {
                $isPermanent = $result['permanent'] || $attempt >= (int)$job['max_attempts'];
                $isUncertain = $result['uncertain'] ?? false;

                if ($isUncertain) {
                    $pdo->prepare('UPDATE email_queue SET status = "uncertain", attempts = ?, last_error = ?, locked_by = NULL, locked_at = NULL, updated_at = ? WHERE id = ?')
                        ->execute([$attempt, $result['error'], DateHelper::nowUtc(), $job['id']]);
                    $this->recordEmailLog((int)$job['id'], $job['invoice_id'] ? (int)$job['invoice_id'] : null, $job['client_id'] ? (int)$job['client_id'] : null, $targetEmail, $subject, 'uncertain', null, null, $result['error'], $attempt);
                    $stats['failed']++;
                } elseif ($isPermanent) {
                    $pdo->prepare('UPDATE email_queue SET status = "failed", attempts = ?, last_error = ?, locked_by = NULL, locked_at = NULL, updated_at = ? WHERE id = ?')
                        ->execute([$attempt, $result['error'], DateHelper::nowUtc(), $job['id']]);
                    $this->recordEmailLog((int)$job['id'], $job['invoice_id'] ? (int)$job['invoice_id'] : null, $job['client_id'] ? (int)$job['client_id'] : null, $targetEmail, $subject, 'failed_perm', null, null, $result['error'], $attempt);
                    $stats['failed']++;
                } else {
                    // Exponential backoff: 2^attempt minutes (2, 4, 8, 16, 32...)
                    $delaySeconds = (int)pow(2, $attempt) * 60;
                    $nextRetry = gmdate('Y-m-d H:i:s', time() + $delaySeconds);
                    $pdo->prepare('UPDATE email_queue SET status = "pending", attempts = ?, next_retry_at = ?, last_error = ?, locked_by = NULL, locked_at = NULL, updated_at = ? WHERE id = ?')
                        ->execute([$attempt, $nextRetry, $result['error'], DateHelper::nowUtc(), $job['id']]);
                    $this->recordEmailLog((int)$job['id'], $job['invoice_id'] ? (int)$job['invoice_id'] : null, $job['client_id'] ? (int)$job['client_id'] : null, $targetEmail, $subject, 'failed_temp', null, null, $result['error'], $attempt);
                    $stats['retried']++;
                }
            }
        }

        return $stats;
    }

    public function sendViaSmtp(array $smtp, string $toEmail, string $toName, string $subject, string $body, ?string $attachmentRelPath = null): array
    {
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = $smtp['host'];
            $mail->Port = (int)$smtp['port'];
            $mail->SMTPAuth = true;
            $mail->Username = $smtp['username'];
            $mail->Password = Security::decrypt((string)$smtp['password_encrypted']);
            $mail->Timeout = 20;

            if ($smtp['encryption'] === 'tls') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } elseif ($smtp['encryption'] === 'ssl') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } else {
                $mail->SMTPSecure = '';
                $mail->SMTPAutoTLS = false;
            }

            $mail->setFrom($smtp['from_email'], $smtp['from_name']);
            if (!empty($smtp['reply_to_email'])) {
                $mail->addReplyTo($smtp['reply_to_email']);
            }
            $mail->addAddress($toEmail, $toName);

            if ($attachmentRelPath) {
                $absPath = Security::safePath(STORAGE_PATH . '/invoices', $attachmentRelPath);
                if ($absPath && is_file($absPath)) {
                    $mail->addAttachment($absPath, basename($absPath));
                }
            }

            $mail->isHTML(false);
            $mail->Subject = $subject;
            $mail->Body = $body;

            $mail->send();
            return ['success' => true, 'response' => 'Accepted by SMTP server', 'permanent' => false, 'uncertain' => false, 'error' => null];
        } catch (MailException $e) {
            $msg = Security::redactSensitive($mail->ErrorInfo ?: $e->getMessage());
            $permanent = str_contains($msg, '550') || str_contains($msg, '553') || str_contains($msg, 'Invalid address') || str_contains($msg, 'Authentication');
            $uncertain = str_contains(strtolower($msg), 'timed out') || str_contains(strtolower($msg), 'eof');
            return ['success' => false, 'response' => null, 'permanent' => $permanent, 'uncertain' => $uncertain, 'error' => $msg];
        } catch (\Throwable $e) {
            return ['success' => false, 'response' => null, 'permanent' => false, 'uncertain' => false, 'error' => Security::redactSensitive($e->getMessage())];
        }
    }

    private function recordEmailLog(
        ?int $queueId,
        ?int $invoiceId,
        ?int $clientId,
        string $recipient,
        string $subject,
        string $status,
        ?string $smtpCode,
        ?string $smtpResponse,
        ?string $error,
        int $attempt
    ): void {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('
            INSERT INTO email_logs (email_queue_id, invoice_id, client_id, recipient_email, subject, status, smtp_code, smtp_response, error_message, attempt_number, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([$queueId, $invoiceId, $clientId, $recipient, $subject, $status, $smtpCode, $smtpResponse, $error, $attempt, DateHelper::nowUtc()]);
    }
}
