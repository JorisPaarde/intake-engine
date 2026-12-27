<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Support;

use App\Domains\Profielbeheer\Enums\EntryChannel;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;

/**
 * Herkent een schilderscase voor de Profielbeheer-keten.
 * Een expliciete branche gaat voor. Geen deelstringmatch op "schilderij".
 * De briefimport van scripts zet bron "profielcheck-dossier" en entry brief.
 */
final class SchildersProfielbeheer
{
    public static function matches(ProfielbeheerCase $case): bool
    {
        $explicit = self::explicitBranches($case);
        if ($explicit !== []) {
            foreach ($explicit as $value) {
                if (self::isSchilderBranch($value)) {
                    return true;
                }
            }

            return false;
        }

        $sheet = is_array($case->fact_sheet) ? $case->fact_sheet : [];
        if (($sheet['bron'] ?? null) === 'profielcheck-dossier') {
            return true;
        }

        if ($case->entry === EntryChannel::Brief) {
            return true;
        }

        return self::companyLooksLikeSchilder((string) $case->company_name);
    }

    /**
     * @return list<string>
     */
    private static function explicitBranches(ProfielbeheerCase $case): array
    {
        $values = [];
        $aanvraag = is_array($case->aanvraag) ? $case->aanvraag : [];
        $confirmed = is_array($case->confirmed_fields) ? $case->confirmed_fields : [];
        $sheet = is_array($case->fact_sheet) ? $case->fact_sheet : [];

        foreach ([
            $aanvraag['branche'] ?? null,
            $confirmed['_branche'] ?? null,
            $confirmed['branche'] ?? null,
            $sheet['branche'] ?? null,
            self::categoryValue($sheet['hoofdcategorie'] ?? null),
        ] as $candidate) {
            if (is_string($candidate) && trim($candidate) !== '') {
                $values[] = trim($candidate);
            }
        }

        return $values;
    }

    private static function categoryValue(mixed $category): ?string
    {
        if (is_array($category)) {
            $value = $category['waarde'] ?? null;

            return is_string($value) ? $value : null;
        }

        return is_string($category) ? $category : null;
    }

    private static function isSchilderBranch(string $value): bool
    {
        $value = mb_strtolower(trim($value));

        return in_array($value, ['schilder', 'schilders', 'schildersbedrijf'], true)
            || preg_match('/^schildersbedrijf\b/u', $value) === 1;
    }

    private static function companyLooksLikeSchilder(string $name): bool
    {
        return preg_match('/(?<![\p{L}])schilders?(?:bedrijf)?(?![\p{L}])/iu', $name) === 1;
    }
}
