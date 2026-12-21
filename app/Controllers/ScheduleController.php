<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Auth;
use App\Helpers\Database;
use App\Helpers\DateHelper;
use App\Helpers\View;
use PDO;

class ScheduleController
{
    public function index(): void
    {
        $pdo = Database::getInstance();
        $schedules = $pdo->query('
            SELECT bs.*, c.client_name, c.company_name, c.email
            FROM billing_schedules bs
            JOIN clients c ON c.id = bs.client_id
            ORDER BY bs.next_run_at ASC, bs.id DESC
            LIMIT 200
        ')->fetchAll(PDO::FETCH_ASSOC);

        View::render('schedules.index', ['title' => 'Scheduled Invoices', 'schedules' => $schedules]);
    }

    public function recurring(): void
    {
        $pdo = Database::getInstance();
        $schedules = $pdo->query('
            SELECT bs.*, c.client_name, c.company_name, c.email
            FROM billing_schedules bs
            JOIN clients c ON c.id = bs.client_id
            WHERE bs.frequency != "one_time"
            ORDER BY bs.next_run_at ASC
        ')->fetchAll(PDO::FETCH_ASSOC);

        View::render('schedules.recurring', ['title' => 'Recurring Billing', 'schedules' => $schedules]);
    }

    public function approve(string $id): void
    {
        $pdo = Database::getInstance();
        $now = DateHelper::nowUtc();
        $pdo->prepare('UPDATE billing_schedules SET status = "active", past_date_approved = 1, approved_by = ?, approved_at = ?, updated_at = ? WHERE id = ?')
            ->execute([Auth::id(), $now, $now, (int)$id]);
        View::flash('success', 'Schedule approved and activated.');
        redirect('/schedules');
    }

    public function pause(string $id): void
    {
        Database::getInstance()->prepare('UPDATE billing_schedules SET status = "paused", updated_at = ? WHERE id = ?')
            ->execute([DateHelper::nowUtc(), (int)$id]);
        View::flash('info', 'Schedule paused.');
        redirect($_SERVER['HTTP_REFERER'] ?? '/schedules');
    }

    public function resume(string $id): void
    {
        Database::getInstance()->prepare('UPDATE billing_schedules SET status = "active", updated_at = ? WHERE id = ?')
            ->execute([DateHelper::nowUtc(), (int)$id]);
        View::flash('success', 'Schedule resumed.');
        redirect($_SERVER['HTTP_REFERER'] ?? '/schedules');
    }

    public function cancel(string $id): void
    {
        Database::getInstance()->prepare('UPDATE billing_schedules SET status = "cancelled", updated_at = ? WHERE id = ?')
            ->execute([DateHelper::nowUtc(), (int)$id]);
        View::flash('info', 'Schedule cancelled.');
        redirect($_SERVER['HTTP_REFERER'] ?? '/schedules');
    }
}
