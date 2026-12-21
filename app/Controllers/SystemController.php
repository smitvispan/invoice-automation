<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Agents\SecurityAgent;
use App\Agents\SystemHealthAgent;
use App\Helpers\Database;
use App\Helpers\View;
use PDO;

class SystemController
{
    public function activityLogs(): void
    {
        $pdo = Database::getInstance();
        $auditLogs = $pdo->query('SELECT a.*, u.name AS user_name FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 150')->fetchAll(PDO::FETCH_ASSOC);
        $loginHistory = $pdo->query('SELECT * FROM login_history ORDER BY id DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC);
        View::render('users.logs', ['title' => 'Activity & Login Logs', 'auditLogs' => $auditLogs, 'loginHistory' => $loginHistory]);
    }

    public function health(): void
    {
        $health = (new SystemHealthAgent())->getHealthReport();
        $securityIssues = (new SecurityAgent())->auditConfiguration();
        View::render('health.index', [
            'title' => 'System Health & Security',
            'health' => $health,
            'securityIssues' => $securityIssues,
        ]);
    }
}
