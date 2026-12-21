<?php
declare(strict_types=1);

namespace App\Services;

use App\Helpers\Database;
use App\Helpers\DateHelper;
use PDO;

class SettingsService
{
    private static array $cache = [];

    public static function get(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, self::$cache)) {
            return self::$cache[$key];
        }
        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare('SELECT setting_value, value_type FROM system_settings WHERE setting_key = ? LIMIT 1');
            $stmt->execute([$key]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                return $default;
            }
            $val = match ($row['value_type']) {
                'boolean' => in_array($row['setting_value'], ['1', 'true'], true),
                'integer' => (int)$row['setting_value'],
                'json' => json_decode((string)$row['setting_value'], true) ?? $default,
                default => $row['setting_value'],
            };
            self::$cache[$key] = $val;
            return $val;
        } catch (\Throwable) {
            return $default;
        }
    }

    public static function set(string $group, string $key, mixed $value, string $type = 'string'): void
    {
        $pdo = Database::getInstance();
        $strVal = match ($type) {
            'boolean' => $value ? '1' : '0',
            'json' => json_encode($value),
            default => (string)$value,
        };

        $stmt = $pdo->prepare('
            INSERT INTO system_settings (setting_group, setting_key, setting_value, value_type, updated_at)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), value_type = VALUES(value_type), updated_at = VALUES(updated_at)
        ');
        $stmt->execute([$group, $key, $strVal, $type, DateHelper::nowUtc()]);
        unset(self::$cache[$key]);
    }

    public static function getGroup(string $group): array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT setting_key, setting_value, value_type FROM system_settings WHERE setting_group = ?');
        $stmt->execute([$group]);
        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $out[$row['setting_key']] = match ($row['value_type']) {
                'boolean' => in_array($row['setting_value'], ['1', 'true'], true),
                'integer' => (int)$row['setting_value'],
                'json' => json_decode((string)$row['setting_value'], true),
                default => $row['setting_value'],
            };
        }
        return $out;
    }
}
