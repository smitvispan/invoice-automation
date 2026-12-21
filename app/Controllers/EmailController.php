<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Agents\CommunicationAgent;
use App\Helpers\Database;
use App\Helpers\DateHelper;
use App\Helpers\View;
use PDO;

class EmailController
{
    public function templates(): void
    {
        $templates = Database::getInstance()->query('SELECT * FROM email_templates ORDER BY category ASC, id ASC')->fetchAll(PDO::FETCH_ASSOC);
        View::render('emails.templates', ['title' => 'Email Templates', 'templates' => $templates]);
    }

    public function storeTemplate(): void
    {
        $pdo = Database::getInstance();
        $name = trim((string)$_POST['name']);
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $name) ?: 'tpl-' . time());
        $now = DateHelper::nowUtc();
        $pdo->prepare('INSERT INTO email_templates (name, slug, category, subject, body, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, ?, 1, ?, ?)')
            ->execute([$name, $slug, $_POST['category'] ?? 'invoice', trim((string)$_POST['subject']), trim((string)$_POST['body']), $now, $now]);
        View::flash('success', 'Email template created.');
        redirect('/templates/emails');
    }

    public function updateTemplate(string $id): void
    {
        Database::getInstance()->prepare('UPDATE email_templates SET name = ?, subject = ?, body = ?, updated_at = ? WHERE id = ?')
            ->execute([trim((string)$_POST['name']), trim((string)$_POST['subject']), trim((string)$_POST['body']), DateHelper::nowUtc(), (int)$id]);
        View::flash('success', 'Email template updated.');
        redirect('/templates/emails');
    }

    public function logs(): void
    {
        $pdo = Database::getInstance();
        $queue = $pdo->query('SELECT * FROM email_queue ORDER BY id DESC LIMIT 150')->fetchAll(PDO::FETCH_ASSOC);
        $logs = $pdo->query('SELECT * FROM email_logs ORDER BY id DESC LIMIT 150')->fetchAll(PDO::FETCH_ASSOC);
        View::render('emails.logs', ['title' => 'Email Queue & Delivery Logs', 'queue' => $queue, 'logs' => $logs]);
    }

    public function resend(string $id): void
    {
        $pdo = Database::getInstance();
        $now = DateHelper::nowUtc();
        $pdo->prepare('UPDATE email_queue SET status = "pending", next_retry_at = NULL, attempts = 0, scheduled_at = ?, updated_at = ? WHERE id = ?')
            ->execute([$now, $now, (int)$id]);
        (new CommunicationAgent())->processQueue(1);
        View::flash('info', 'Email re-queued and processed.');
        redirect('/emails/logs');
    }
}
