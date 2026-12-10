<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Support;

/**
 * Sanitize customer-facing review values: short service lists, NL phones, no internal notes.
 */
final class CustomerFacingText
{
    /**
     * Max 5 short service lines. Drops internal notes, parentheses, long sentences.
     *
     * @return list<string>
     */
    public static function serviceLines(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return [];
        }

        $text = trim($raw);
        // Drop known internal asides before splitting.
        $text = (string) preg_replace('/\([^)]*(uit review|interne|TODO|handmatig)[^)]*\)/iu', '', $text);
        $text = (string) preg_replace('/Warmtepompen:\s*wel plaatsing[^.]*(?:\.|$)/iu', 'Warmtepompen plaatsen.', $text);
        $text = (string) preg_replace('/,\s*offerte binnen 24 uur/iu', '', $text);
        $text = (string) preg_replace('/\([^)]*\)/u', '', $text);

        $chunks = preg_split('/[,;•\n]+/u', $text) ?: [];
        $lines = [];
        foreach ($chunks as $chunk) {
            $line = trim((string) $chunk);
            $line = rtrim($line, " \t.");
            if ($line === '') {
                continue;
            }
            // Drop leftover internal prose.
            if (preg_match('/\b(uit review|nog geen|interne|TODO|handmatig controleren)\b/iu', $line) === 1) {
                continue;
            }
            // Prefer short labels; truncate long clauses at first " en " / " of " only if still long.
            if (mb_strlen($line) > 48) {
                if (preg_match('/^(.+?)\s*\(/u', $line, $m) === 1) {
                    $line = trim($m[1]);
                }
                // Single-split airco clause → short label
                if (stripos($line, 'airco') !== false) {
                    $line = 'Airco plaatsen';
                } elseif (stripos($line, 'onderhoud') !== false) {
                    $line = 'Onderhoud en reiniging';
                } elseif (stripos($line, 'advies') !== false) {
                    $line = 'Advies aan huis';
                } elseif (stripos($line, 'warmtepomp') !== false) {
                    $line = 'Warmtepompen plaatsen';
                } else {
                    continue;
                }
            }
            // Capitalize first letter for display consistency.
            $line = mb_strtoupper(mb_substr($line, 0, 1)).mb_substr($line, 1);
            if (! in_array($line, $lines, true)) {
                $lines[] = $line;
            }
            if (count($lines) >= 5) {
                break;
            }
        }

        return $lines;
    }

    public static function servicesDisplay(?string $raw): ?string
    {
        $lines = self::serviceLines($raw);

        return $lines === [] ? null : implode("\n", $lines);
    }

    public static function dutchPhone(?string $raw): ?string
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if (str_starts_with($digits, '31') && strlen($digits) >= 11) {
            $digits = '0'.substr($digits, 2);
        }
        if (preg_match('/^06\d{8}$/', $digits) === 1) {
            return substr($digits, 0, 2).' '.substr($digits, 2, 2).' '.substr($digits, 4, 2).' '.substr($digits, 6, 2).' '.substr($digits, 8, 2);
        }
        if (preg_match('/^0[1-9]\d{8}$/', $digits) === 1) {
            // 023 573 41 22
            return substr($digits, 0, 3).' '.substr($digits, 3, 3).' '.substr($digits, 6, 2).' '.substr($digits, 8, 2);
        }

        return trim($raw);
    }

    public static function openingHours(?string $raw): ?string
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }
        $text = trim($raw);
        $text = (string) preg_replace('/\s*\(van Google;?\s*niet op de site\)\s*/iu', '', $text);
        $text = (string) preg_replace('/\s*\([^)]*Google[^)]*\)\s*/iu', '', $text);

        return trim($text) === '' ? null : trim($text);
    }
}
