<?php
declare(strict_types=1);

namespace App\Helpers;

class Money
{
    public static function round(float $amount, int $precision = 2): float
    {
        return round($amount, $precision, PHP_ROUND_HALF_UP);
    }

    public static function format(float $amount, string $currency = 'INR'): string
    {
        $amount = self::round($amount, 2);
        $negative = $amount < 0;
        $abs = abs($amount);

        if (strtoupper($currency) === 'INR') {
            $formatted = self::formatIndianNumber($abs);
            return ($negative ? '-' : '') . '₹' . $formatted;
        }

        $symbol = match (strtoupper($currency)) {
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            default => strtoupper($currency) . ' ',
        };

        return ($negative ? '-' : '') . $symbol . number_format($abs, 2, '.', ',');
    }

    public static function formatIndianNumber(float $number): string
    {
        $parts = explode('.', number_format($number, 2, '.', ''));
        $intPart = $parts[0];
        $decPart = $parts[1] ?? '00';

        if (strlen($intPart) <= 3) {
            return $intPart . '.' . $decPart;
        }

        $lastThree = substr($intPart, -3);
        $rest = substr($intPart, 0, -3);
        $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
        return $rest . ',' . $lastThree . '.' . $decPart;
    }

    public static function inWords(float $amount, string $currency = 'INR'): string
    {
        $amount = self::round(abs($amount), 2);
        $whole = (int)floor($amount);
        $fraction = (int)round(($amount - $whole) * 100);

        $words = self::numberToIndianWords($whole);
        if (strtoupper($currency) === 'INR') {
            $result = 'Indian Rupees ' . ($words !== '' ? $words : 'Zero');
            if ($fraction > 0) {
                $result .= ' and ' . self::numberToIndianWords($fraction) . ' Paise';
            }
            return $result . ' Only';
        }

        $result = strtoupper($currency) . ' ' . ($words !== '' ? $words : 'Zero');
        if ($fraction > 0) {
            $result .= ' and ' . $fraction . '/100';
        }
        return $result . ' Only';
    }

    private static function numberToIndianWords(int $number): string
    {
        if ($number === 0) {
            return 'Zero';
        }

        $ones = [
            '', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine',
            'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen',
            'Seventeen', 'Eighteen', 'Nineteen',
        ];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

        $twoDigits = static function (int $n) use ($ones, $tens): string {
            if ($n < 20) {
                return $ones[$n];
            }
            return trim($tens[(int)floor($n / 10)] . ' ' . $ones[$n % 10]);
        };

        $parts = [];
        $crore = (int)floor($number / 10000000);
        $number %= 10000000;
        $lakh = (int)floor($number / 100000);
        $number %= 100000;
        $thousand = (int)floor($number / 1000);
        $number %= 1000;
        $hundred = (int)floor($number / 100);
        $remainder = $number % 100;

        if ($crore > 0) {
            $parts[] = self::numberToIndianWords($crore) . ' Crore';
        }
        if ($lakh > 0) {
            $parts[] = $twoDigits($lakh) . ' Lakh';
        }
        if ($thousand > 0) {
            $parts[] = $twoDigits($thousand) . ' Thousand';
        }
        if ($hundred > 0) {
            $parts[] = $ones[$hundred] . ' Hundred';
        }
        if ($remainder > 0) {
            $parts[] = $twoDigits($remainder);
        }

        return implode(' ', $parts);
    }
}
