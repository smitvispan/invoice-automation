<?php
declare(strict_types=1);

namespace App\Helpers;

class Security
{
    public static function sendSecurityHeaders(): void
    {
        if (headers_sent()) {
            return;
        }
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('X-XSS-Protection: 1; mode=block');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
        if (Env::get('APP_ENV') === 'production' && !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    public static function csrfToken(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return '';
        }
        $ttl = Env::int('CSRF_TOKEN_TTL', 7200);
        if (
            empty($_SESSION['_csrf_token']) ||
            empty($_SESSION['_csrf_time']) ||
            (time() - (int)$_SESSION['_csrf_time']) > $ttl
        ) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['_csrf_time'] = time();
        }
        return $_SESSION['_csrf_token'];
    }

    public static function verifyCsrf(?string $token): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['_csrf_token']) || empty($token)) {
            return false;
        }
        return hash_equals($_SESSION['_csrf_token'], $token);
    }

    public static function csrfField(): string
    {
        return '<input type="hidden" name="_csrf_token" value="' . htmlspecialchars(self::csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
    }

    private static function getEncryptionKey(): string
    {
        $raw = (string)Env::get('APP_KEY', 'invoiceflow-default-dev-key-change-me');
        if (str_starts_with($raw, 'base64:')) {
            $decoded = base64_decode(substr($raw, 7), true);
            if ($decoded !== false && strlen($decoded) >= 16) {
                return hash('sha256', $decoded, true);
            }
        }
        return hash('sha256', $raw, true);
    }

    public static function encrypt(string $plaintext): string
    {
        if ($plaintext === '') {
            return '';
        }
        $key = self::getEncryptionKey();
        $iv = random_bytes(16);
        $cipher = openssl_encrypt($plaintext, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
        if ($cipher === false) {
            throw new \RuntimeException('Encryption failed.');
        }
        $hmac = hash_hmac('sha256', $iv . $cipher, $key, true);
        return base64_encode($iv . $hmac . $cipher);
    }

    public static function decrypt(string $encoded): string
    {
        if ($encoded === '') {
            return '';
        }
        $data = base64_decode($encoded, true);
        if ($data === false || strlen($data) <= 48) {
            return '';
        }
        $key = self::getEncryptionKey();
        $iv = substr($data, 0, 16);
        $hmac = substr($data, 16, 32);
        $cipher = substr($data, 48);
        $calcHmac = hash_hmac('sha256', $iv . $cipher, $key, true);
        if (!hash_equals($hmac, $calcHmac)) {
            return '';
        }
        $plain = openssl_decrypt($cipher, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
        return $plain === false ? '' : $plain;
    }

    /**
     * Prevent CSV/Spreadsheet formula injection on exported cells.
     */
    public static function sanitizeCsvCell(mixed $value): string
    {
        $str = (string)($value ?? '');
        if ($str === '') {
            return '';
        }
        $first = $str[0];
        if (in_array($first, ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }
        return $str;
    }

    /**
     * Ensure a resolved file path stays strictly inside an allowed base directory.
     */
    public static function safePath(string $baseDir, string $relativePath): ?string
    {
        $realBase = realpath($baseDir);
        if ($realBase === false) {
            return null;
        }
        $cleaned = ltrim(str_replace(['..', "\0"], '', $relativePath), '/\\');
        $target = $realBase . DIRECTORY_SEPARATOR . $cleaned;
        $realTarget = realpath($target);
        if ($realTarget === false) {
            // Check parent directory if file doesn't exist yet
            $parent = realpath(dirname($target));
            if ($parent === false || !str_starts_with($parent, $realBase)) {
                return null;
            }
            return $parent . DIRECTORY_SEPARATOR . basename($target);
        }
        if (!str_starts_with($realTarget, $realBase)) {
            return null;
        }
        return $realTarget;
    }

    public static function redactSensitive(string $text): string
    {
        return preg_replace('/(password|secret|token|key|smtp_pass)=([^\s&]+)/i', '$1=[REDACTED]', $text) ?? $text;
    }
}
