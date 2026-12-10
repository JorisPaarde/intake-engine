<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Support;

/**
 * Lenient Dutch phone check for callback forms (06 / landlijn / +31).
 */
final class DutchPhone
{
    public static function isValid(?string $raw): bool
    {
        if ($raw === null) {
            return false;
        }
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if ($digits === '') {
            return false;
        }
        if (str_starts_with($digits, '31') && strlen($digits) >= 11) {
            $digits = '0'.substr($digits, 2);
        }
        if (str_starts_with($digits, '0031') && strlen($digits) >= 13) {
            $digits = '0'.substr($digits, 4);
        }

        // 06xxxxxxxx (10) or 0[1-9]xxxxxxxx (10)
        return preg_match('/^0[1-9]\d{8}$/', $digits) === 1;
    }
}
