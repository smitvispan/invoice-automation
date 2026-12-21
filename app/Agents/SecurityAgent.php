<?php
declare(strict_types=1);

namespace App\Agents;

use App\Helpers\Database;
use App\Helpers\Env;

class SecurityAgent extends BaseAgent
{
    public function getName(): string
    {
        return 'SecurityAgent';
    }

    public function auditConfiguration(): array
    {
        $issues = [];

        if (Env::get('APP_ENV') === 'production' && Env::bool('APP_DEBUG', false)) {
            $issues[] = ['severity' => 'high', 'message' => 'APP_DEBUG is enabled in production. Disable it in .env.'];
        }
        if (str_contains((string)Env::get('APP_KEY', ''), 'CHANGE_ME')) {
            $issues[] = ['severity' => 'high', 'message' => 'APP_KEY is still using the default placeholder. Generate a random 32-byte key.'];
        }
        if (!is_file(STORAGE_PATH . '/.htaccess')) {
            $issues[] = ['severity' => 'high', 'message' => 'storage/.htaccess is missing. Private files could be exposed.'];
        }

        try {
            $pdo = Database::getInstance();
            $recentFails = (int)$pdo->query('SELECT COUNT(*) FROM login_history WHERE status IN ("failed", "locked") AND created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 24 HOUR)')->fetchColumn();
            if ($recentFails > 20) {
                $issues[] = ['severity' => 'medium', 'message' => "{$recentFails} failed/locked login attempts in the last 24 hours."];
            }
        } catch (\Throwable) {
        }

        return $issues;
    }
}
