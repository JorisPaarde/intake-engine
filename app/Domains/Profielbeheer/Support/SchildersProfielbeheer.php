<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Support;

use App\Domains\Profielbeheer\Models\ProfielbeheerCase;

/**
 * Herkent een schilderscase voor de Profielbeheer-keten.
 * Andere branches blijven op de bestaande templates.
 */
final class SchildersProfielbeheer
{
    public static function matches(ProfielbeheerCase $case): bool
    {
        $candidates = [];

        $aanvraag = is_array($case->aanvraag) ? $case->aanvraag : [];
        $candidates[] = $aanvraag['branche'] ?? null;

        $confirmed = is_array($case->confirmed_fields) ? $case->confirmed_fields : [];
        $candidates[] = $confirmed['_branche'] ?? null;
        $candidates[] = $confirmed['branche'] ?? null;

        $sheet = is_array($case->fact_sheet) ? $case->fact_sheet : [];
        $candidates[] = $sheet['branche'] ?? null;
        $category = $sheet['hoofdcategorie'] ?? null;
        if (is_array($category)) {
            $candidates[] = $category['waarde'] ?? null;
        } else {
            $candidates[] = $category;
        }

        $candidates[] = $case->company_name;

        foreach ($candidates as $candidate) {
            if (! is_string($candidate)) {
                continue;
            }
            $value = mb_strtolower(trim($candidate));
            if ($value === 'schilder' || str_contains($value, 'schilder')) {
                return true;
            }
        }

        return false;
    }
}
