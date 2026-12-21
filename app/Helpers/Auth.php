<?php
declare(strict_types=1);

namespace App\Helpers;

use PDO;

class Auth
{
    private static ?array $cachedUser = null;
    private static ?array $cachedPermissions = null;

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $lifetime = Env::int('SESSION_LIFETIME', 7200);
        $secure = Env::bool('SESSION_SECURE', false) || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

        session_set_cookie_params([
            'lifetime' => $lifetime,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        session_name('INVOICEFLOW_SESSID');
        session_start();

        // Check session expiration
        if (!empty($_SESSION['_last_activity'])) {
            if ((time() - (int)$_SESSION['_last_activity']) > $lifetime) {
                self::logout(true);
                return;
            }
        }
        $_SESSION['_last_activity'] = time();
    }

    public static function check(): bool
    {
        return !empty($_SESSION['user_id']);
    }

    public static function id(): ?int
    {
        return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    }

    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }
        if (self::$cachedUser !== null) {
            return self::$cachedUser;
        }
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('
            SELECT u.*, r.name AS role_name, r.slug AS role_slug
            FROM users u
            JOIN roles r ON r.id = u.role_id
            WHERE u.id = ? AND u.status = "active"
            LIMIT 1
        ');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            self::logout(true);
            return null;
        }
        self::$cachedUser = $user;
        return $user;
    }

    public static function hasPermission(string $slug): bool
    {
        $user = self::user();
        if (!$user) {
            return false;
        }
        if ($user['role_slug'] === 'admin') {
            return true;
        }
        if (self::$cachedPermissions === null) {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare('
                SELECT p.slug
                FROM permissions p
                JOIN role_permissions rp ON rp.permission_id = p.id
                WHERE rp.role_id = ?
            ');
            $stmt->execute([$user['role_id']]);
            self::$cachedPermissions = $stmt->fetchAll(PDO::FETCH_COLUMN);
        }
        return in_array($slug, self::$cachedPermissions, true);
    }

    public static function attempt(string $email, string $password): array
    {
        $pdo = Database::getInstance();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500);
        $maxAttempts = Env::int('MAX_LOGIN_ATTEMPTS', 5);
        $lockMinutes = Env::int('LOGIN_LOCKOUT_MINUTES', 15);

        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([strtolower(trim($email))]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            self::recordLoginHistory(null, $email, $ip, $ua, 'failed', 'Unknown email');
            return ['success' => false, 'message' => 'Invalid email or password.'];
        }

        if ($user['status'] === 'inactive') {
            self::recordLoginHistory((int)$user['id'], $email, $ip, $ua, 'failed', 'Account inactive');
            return ['success' => false, 'message' => 'Your account is inactive. Contact an administrator.'];
        }

        if ($user['locked_until'] !== null && strtotime($user['locked_until']) > time()) {
            self::recordLoginHistory((int)$user['id'], $email, $ip, $ua, 'locked', 'Account locked');
            return ['success' => false, 'message' => 'Too many failed attempts. Please try again later.'];
        }

        if (!password_verify($password, $user['password_hash'])) {
            $attempts = (int)$user['failed_attempts'] + 1;
            $lockedUntil = null;
            $status = $user['status'];
            if ($attempts >= $maxAttempts) {
                $lockedUntil = gmdate('Y-m-d H:i:s', time() + ($lockMinutes * 60));
            }
            $upd = $pdo->prepare('UPDATE users SET failed_attempts = ?, locked_until = ? WHERE id = ?');
            $upd->execute([$attempts, $lockedUntil, $user['id']]);

            self::recordLoginHistory((int)$user['id'], $email, $ip, $ua, $lockedUntil ? 'locked' : 'failed', 'Invalid password');
            if ($lockedUntil) {
                return ['success' => false, 'message' => "Account temporarily locked for {$lockMinutes} minutes due to repeated failed attempts."];
            }
            return ['success' => false, 'message' => 'Invalid email or password.'];
        }

        // Reset failed attempts & regenerate session
        session_regenerate_id(true);
        $upd = $pdo->prepare('UPDATE users SET failed_attempts = 0, locked_until = NULL, status = "active", last_login_at = ?, last_login_ip = ? WHERE id = ?');
        $upd->execute([DateHelper::nowUtc(), $ip, $user['id']]);

        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['_last_activity'] = time();
        self::$cachedUser = null;
        self::$cachedPermissions = null;

        self::recordLoginHistory((int)$user['id'], $email, $ip, $ua, 'success', null);
        self::audit('user.login', 'users', (int)$user['id']);

        return ['success' => true, 'user' => $user];
    }

    public static function logout(bool $expired = false): void
    {
        if (self::check()) {
            $user = self::user();
            if ($user) {
                $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
                $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500);
                self::recordLoginHistory((int)$user['id'], $user['email'], $ip, $ua, 'logout', $expired ? 'Session expired' : null);
            }
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        self::$cachedUser = null;
        self::$cachedPermissions = null;
    }

    private static function recordLoginHistory(?int $userId, string $email, string $ip, string $ua, string $status, ?string $reason): void
    {
        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare('INSERT INTO login_history (user_id, email, ip_address, user_agent, status, failure_reason, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$userId, $email, $ip, $ua, $status, $reason, DateHelper::nowUtc()]);
        } catch (\Throwable) {
            // Do not break auth flow if logging fails
        }
    }

    public static function audit(string $action, ?string $entityType = null, ?int $entityId = null, ?array $oldValues = null, ?array $newValues = null): void
    {
        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare('
                INSERT INTO audit_logs (user_id, action, entity_type, entity_id, old_values_json, new_values_json, ip_address, user_agent, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                self::id(),
                $action,
                $entityType,
                $entityId,
                $oldValues ? json_encode($oldValues) : null,
                $newValues ? json_encode($newValues) : null,
                $_SERVER['REMOTE_ADDR'] ?? null,
                substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
                DateHelper::nowUtc(),
            ]);
        } catch (\Throwable) {
        }
    }
}
