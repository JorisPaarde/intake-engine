<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Support;

/**
 * Normaliseert GBP location resource-namen naar een kale locationId.
 */
final class GbpLocationId
{
    public static function normalize(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $value = trim($raw);
        if ($value === '') {
            return null;
        }

        // accounts/{accountId}/locations/{locationId}
        if (preg_match('#(?:^|/)locations/([^/]+)$#', $value, $m) === 1) {
            return $m[1];
        }

        // Already a bare id (digits / opaque listing id).
        if (! str_contains($value, '/')) {
            return $value;
        }

        return null;
    }

    public static function resourceName(?string $raw): ?string
    {
        $id = self::normalize($raw);

        return $id === null ? null : 'locations/'.$id;
    }
}
