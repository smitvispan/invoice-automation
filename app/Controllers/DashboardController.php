<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Agents\SystemHealthAgent;
use App\Helpers\Database;
use App\Helpers\DateHelper;
use App\Helpers\View;
use App\Services\SettingsService;
use PDO;

class DashboardController
{
    public function index(): void
    {
        $pdo = Database::getInstance();

        $clientId = $_GET['client_id'] ?? '';
        $status = $_GET['status'] ?? '';
        $fy = $_GET['fy'] ?? '';
        $from = $_GET['from'] ?? '';
        $to = $_GET['to'] ?? '';

        $where = ['i.status != "cancelled"'];
        $params = [];
        if ($clientId !== '') {
            $where[] = 'i.client_id = ?';
            $params[] = (int)$clientId;
        }
        if ($status !== '') {
            $where[] = 'i.payment_status = ?';
            $params[] = $status;
        }
        if ($fy !== '') {
            $where[] = 'i.financial_year = ?';
            $params[] = $fy;
        }
        if ($from !== '') {
            $where[] = 'i.invoice_date >= ?';
            $params[] = $from;
        }
        if ($to !== '') {
            $where[] = 'i.invoice_date <= ?';
            $params[] = $to;
        }
        $whereSql = implode(' AND ', $where);

        $invAgg = $pdo->prepare("
            SELECT
                COUNT(*) AS total_invoices,
                COALESCE(SUM(grand_total), 0) AS total_invoiced,
                COALESCE(SUM(paid_amount), 0) AS total_received,
                COALESCE(SUM(balance_due), 0) AS total_outstanding,
                COALESCE(SUM(CASE WHEN payment_status = 'overdue' THEN balance_due ELSE 0 END), 0) AS overdue_amount,
                COALESCE(SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END), 0) AS sent_invoices
            FROM invoices i
            WHERE {$whereSql}
        ");
        $invAgg->execute($params);
        $metrics = $invAgg->fetch(PDO::FETCH_ASSOC);

        $todayLocal = (new \DateTimeImmutable('now', new \DateTimeZone(DateHelper::localTimezone())))->format('Y-m-d');
        $totalClients = (int)$pdo->query('SELECT COUNT(*) FROM clients WHERE status = "active"')->fetchColumn();
        $todayStmt = $pdo->prepare('SELECT COUNT(*) FROM billing_schedules WHERE status = "active" AND invoice_date = ?');
        $todayStmt->execute([$todayLocal]);
        $todaySchedules = (int)$todayStmt->fetchColumn();

        $upcomingStmt = $pdo->prepare('SELECT COUNT(*) FROM billing_schedules WHERE status = "active" AND invoice_date > ?');
        $upcomingStmt->execute([$todayLocal]);
        $upcomingSchedules = (int)$upcomingStmt->fetchColumn();

        $failedEmails = (int)$pdo->query('SELECT COUNT(*) FROM email_queue WHERE status IN ("failed", "uncertain")')->fetchColumn();

        // Monthly revenue chart (last 12 months)
        $revStmt = $pdo->prepare("
            SELECT DATE_FORMAT(invoice_date, '%Y-%m') AS ym, COALESCE(SUM(grand_total), 0) AS total
            FROM invoices i
            WHERE {$whereSql}
            GROUP BY ym
            ORDER BY ym DESC
            LIMIT 12
        ");
        $revStmt->execute($params);
        $revRows = array_reverse($revStmt->fetchAll(PDO::FETCH_ASSOC));

        // Invoice status breakdown
        $statStmt = $pdo->prepare("
            SELECT payment_status, COUNT(*) AS cnt
            FROM invoices i
            WHERE {$whereSql}
            GROUP BY payment_status
        ");
        $statStmt->execute($params);
        $statusBreakdown = $statStmt->fetchAll(PDO::FETCH_KEY_PAIR);

        // Recent activities & upcoming schedules
        $recentLogs = $pdo->query('
            SELECT al.*, u.name AS user_name
            FROM audit_logs al
            LEFT JOIN users u ON u.id = al.user_id
            ORDER BY al.id DESC
            LIMIT 8
        ')->fetchAll(PDO::FETCH_ASSOC);

        $upcomingList = $pdo->query('
            SELECT bs.*, c.client_name, c.company_name
            FROM billing_schedules bs
            JOIN clients c ON c.id = bs.client_id
            WHERE bs.status = "active"
            ORDER BY bs.next_run_at ASC
            LIMIT 6
        ')->fetchAll(PDO::FETCH_ASSOC);

        $clients = $pdo->query('SELECT id, client_name, company_name FROM clients WHERE status = "active" ORDER BY client_name ASC')->fetchAll(PDO::FETCH_ASSOC);
        $fys = $pdo->query('SELECT DISTINCT financial_year FROM invoices ORDER BY financial_year DESC')->fetchAll(PDO::FETCH_COLUMN);

        $health = (new SystemHealthAgent())->getHealthReport();
        $lastCron = (string)SettingsService::get('last_cron_run_at', '');
        $nextCron = $lastCron ? gmdate('Y-m-d H:i:s', strtotime($lastCron) + 60) : '';

        View::render('dashboard.index', [
            'title' => 'Dashboard',
            'metrics' => $metrics,
            'totalClients' => $totalClients,
            'todaySchedules' => $todaySchedules,
            'upcomingSchedules' => $upcomingSchedules,
            'failedEmails' => $failedEmails,
            'revRows' => $revRows,
            'statusBreakdown' => $statusBreakdown,
            'recentLogs' => $recentLogs,
            'upcomingList' => $upcomingList,
            'clients' => $clients,
            'fys' => $fys,
            'filters' => [
                'client_id' => $clientId,
                'status' => $status,
                'fy' => $fy,
                'from' => $from,
                'to' => $to,
            ],
            'health' => $health,
            'lastCron' => $lastCron,
            'nextCron' => $nextCron,
        ]);
    }

    public function calendar(): void
    {
        $pdo = Database::getInstance();
        $month = $_GET['month'] ?? date('Y-m');
        $start = $month . '-01';
        $end = date('Y-m-t', strtotime($start));

        $stmt = $pdo->prepare('
            SELECT bs.*, c.client_name, c.company_name
            FROM billing_schedules bs
            JOIN clients c ON c.id = bs.client_id
            WHERE bs.invoice_date BETWEEN ? AND ?
            ORDER BY bs.invoice_date ASC, bs.send_time ASC
        ');
        $stmt->execute([$start, $end]);
        $events = $stmt->fetchAll(PDO::FETCH_ASSOC);

        View::render('dashboard.calendar', [
            'title' => 'Billing Calendar',
            'month' => $month,
            'events' => $events,
        ]);
    }
}
