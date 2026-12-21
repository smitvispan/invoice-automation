<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Database;
use App\Helpers\DateHelper;
use App\Helpers\View;
use PDO;

class TemplateController
{
    public function invoices(): void
    {
        $templates = Database::getInstance()->query('SELECT * FROM invoice_templates ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);
        View::render('templates.invoices', ['title' => 'Invoice Templates', 'templates' => $templates]);
    }

    public function setDefaultInvoice(string $id): void
    {
        $pdo = Database::getInstance();
        $pdo->exec('UPDATE invoice_templates SET is_default = 0');
        $pdo->prepare('UPDATE invoice_templates SET is_default = 1, updated_at = ? WHERE id = ?')->execute([DateHelper::nowUtc(), (int)$id]);
        View::flash('success', 'Default invoice template updated.');
        redirect('/templates/invoices');
    }

    public function updateInvoiceTemplate(string $id): void
    {
        Database::getInstance()->prepare('UPDATE invoice_templates SET primary_color = ?, accent_color = ?, updated_at = ? WHERE id = ?')
            ->execute([trim((string)$_POST['primary_color']), trim((string)$_POST['accent_color']), DateHelper::nowUtc(), (int)$id]);
        View::flash('success', 'Template colors updated.');
        redirect('/templates/invoices');
    }
}
