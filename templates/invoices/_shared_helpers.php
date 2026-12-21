<?php
declare(strict_types=1);

use App\Helpers\Money;

if (!function_exists('inv_esc')) {
    function inv_esc(mixed $v): string
    {
        return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('inv_money')) {
    function inv_money(mixed $v, string $currency = 'INR'): string
    {
        return Money::format((float)($v ?? 0), $currency);
    }
}
