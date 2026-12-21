<?php
declare(strict_types=1);

namespace App\Agents;

use App\Helpers\Database;
use App\Helpers\DateHelper;
use App\Helpers\Security;

abstract class BaseAgent
{
    abstract public function getName(): string;

    protected function log(
        string $action,
        string $status,
        string $message,
        ?string $refType = null,
        ?int $refId = null,
        array $context = []
    ): void {
        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare('
                INSERT INTO automation_logs (agent_name, action, status, reference_type, reference_id, message, context_json, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                $this->getName(),
                $action,
                $status,
                $refType,
                $refId,
                Security::redactSensitive($message),
                !empty($context) ? json_encode($context, JSON_UNESCAPED_UNICODE) : null,
                DateHelper::nowUtc(),
            ]);
        } catch (\Throwable) {
            // Never crash agent execution due to logging
        }
    }
}
