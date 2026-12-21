<?php
declare(strict_types=1);

namespace App\Helpers;

use DateTimeImmutable;
use DateTimeZone;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class DateHelper
{
    public static function localTimezone(): string
    {
        return (string)Env::get('APP_TIMEZONE', 'Asia/Kolkata');
    }

    public static function nowUtc(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
    }

    public static function toLocal(string $utcDateTime, string $format = 'd M Y H:i'): string
    {
        if (trim($utcDateTime) === '') {
            return '-';
        }
        try {
            $dt = new DateTimeImmutable($utcDateTime, new DateTimeZone('UTC'));
            return $dt->setTimezone(new DateTimeZone(self::localTimezone()))->format($format);
        } catch (\Throwable) {
            return $utcDateTime;
        }
    }

    public static function localToUtc(string $localDateTime): string
    {
        $dt = new DateTimeImmutable($localDateTime, new DateTimeZone(self::localTimezone()));
        return $dt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    /**
     * Returns Indian Financial Year string like "2026-27" for a given date (Apr-Mar).
     */
    public static function financialYear(string $dateYmd): string
    {
        $dt = new DateTimeImmutable($dateYmd);
        $year = (int)$dt->format('Y');
        $month = (int)$dt->format('n');
        $startYear = $month >= 4 ? $year : $year - 1;
        $endShort = substr((string)($startYear + 1), -2);
        return $startYear . '-' . $endShort;
    }

    /**
     * Parse Excel serial date or string date.
     * Returns ['date' => 'Y-m-d'|null, 'ambiguous' => bool, 'error' => string|null].
     */
    public static function parseExcelDate(mixed $value, bool $allowAmbiguous = false): array
    {
        if ($value === null || trim((string)$value) === '') {
            return ['date' => null, 'ambiguous' => false, 'error' => 'Date is empty.'];
        }

        if (is_numeric($value) && (float)$value > 25569) {
            try {
                $dt = ExcelDate::excelToDateTimeObject((float)$value);
                return ['date' => $dt->format('Y-m-d'), 'ambiguous' => false, 'error' => null];
            } catch (\Throwable) {
                return ['date' => null, 'ambiguous' => false, 'error' => 'Invalid Excel serial date.'];
            }
        }

        $str = trim((string)$value);

        // Unambiguous ISO format Y-m-d
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $str, $m)) {
            if (checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
                return [
                    'date' => sprintf('%04d-%02d-%02d', (int)$m[1], (int)$m[2], (int)$m[3]),
                    'ambiguous' => false,
                    'error' => null,
                ];
            }
            return ['date' => null, 'ambiguous' => false, 'error' => 'Invalid calendar date.'];
        }

        // Slash or dash numeric formats like DD/MM/YYYY or MM/DD/YYYY
        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $str, $m)) {
            $first = (int)$m[1];
            $second = (int)$m[2];
            $year = (int)$m[3];

            $validDMY = checkdate($second, $first, $year);
            $validMDY = checkdate($first, $second, $year);

            if ($validDMY && $validMDY && $first !== $second && !$allowAmbiguous) {
                return [
                    'date' => sprintf('%04d-%02d-%02d', $year, $second, $first),
                    'ambiguous' => true,
                    'error' => "Ambiguous date '{$str}' (could be DD/MM/YYYY or MM/DD/YYYY). Please confirm or use YYYY-MM-DD.",
                ];
            }

            if ($validDMY) {
                return [
                    'date' => sprintf('%04d-%02d-%02d', $year, $second, $first),
                    'ambiguous' => false,
                    'error' => null,
                ];
            }
            if ($validMDY) {
                return [
                    'date' => sprintf('%04d-%02d-%02d', $year, $first, $second),
                    'ambiguous' => false,
                    'error' => null,
                ];
            }
            return ['date' => null, 'ambiguous' => false, 'error' => 'Invalid date components.'];
        }

        // Named month formats like "25 December 2026", "25-Dec-2026", "Dec 25, 2026"
        $ts = strtotime($str);
        if ($ts !== false) {
            return ['date' => date('Y-m-d', $ts), 'ambiguous' => false, 'error' => null];
        }

        return ['date' => null, 'ambiguous' => false, 'error' => "Unrecognized date format '{$str}'."];
    }

    /**
     * Calculate next recurring invoice date respecting month-end rules (e.g. 31st).
     */
    public static function nextRecurringDate(string $currentYmd, string $frequency, ?int $customDays = null, string $monthEndRule = 'exact_or_last'): string
    {
        $dt = new DateTimeImmutable($currentYmd);
        $origDay = (int)$dt->format('j');

        if ($frequency === 'custom' && $customDays && $customDays > 0) {
            return $dt->modify("+{$customDays} days")->format('Y-m-d');
        }

        $months = match ($frequency) {
            'monthly' => 1,
            'quarterly' => 3,
            'half_yearly' => 6,
            'yearly' => 12,
            default => 0,
        };

        if ($months === 0) {
            return $currentYmd;
        }

        $firstOfTarget = $dt->modify('first day of this month')->modify("+{$months} months");
        $daysInTarget = (int)$firstOfTarget->format('t');

        if ($origDay > $daysInTarget) {
            if ($monthEndRule === 'next_month_first') {
                return $firstOfTarget->modify('+1 month')->format('Y-m-d');
            }
            return $firstOfTarget->setDate((int)$firstOfTarget->format('Y'), (int)$firstOfTarget->format('n'), $daysInTarget)->format('Y-m-d');
        }

        if ($monthEndRule === 'last_day' && $origDay === (int)$dt->format('t')) {
            return $firstOfTarget->setDate((int)$firstOfTarget->format('Y'), (int)$firstOfTarget->format('n'), $daysInTarget)->format('Y-m-d');
        }

        return $firstOfTarget->setDate((int)$firstOfTarget->format('Y'), (int)$firstOfTarget->format('n'), $origDay)->format('Y-m-d');
    }
}
