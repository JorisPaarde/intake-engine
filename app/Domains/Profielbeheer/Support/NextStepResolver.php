<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Support;

use App\Domains\Profielbeheer\Enums\AccessType;
use App\Domains\Profielbeheer\Enums\CaseStatus;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;

final class NextStepResolver
{
    /**
     * @return array{key: string, label: string}
     */
    public function forCase(ProfielbeheerCase $case): array
    {
        if ($case->case_status === CaseStatus::Terugbellen) {
            return ['key' => 'terugbellen', 'label' => 'Terugbellen'];
        }

        $fields = is_array($case->confirmed_fields) ? $case->confirmed_fields : [];
        $blocks = ReviewBlocks::forCase($case);
        $reviewDone = ReviewBlocks::allDecided($blocks)
            || (bool) ($fields['_review_complete'] ?? false);

        if (! $reviewDone) {
            return ['key' => 'intake', 'label' => 'Intake / Klopt dit?'];
        }

        if ($case->accepted_at !== null && $case->terms_confirmed_at === null) {
            return ['key' => 'terms', 'label' => 'Voorwaarden bevestigen'];
        }

        if ($case->accepted_at === null) {
            return ['key' => 'intake', 'label' => 'Akkoord op het aanbod'];
        }

        $access = $case->accessStatusMap();
        $gbp = (bool) ($access[AccessType::GoogleBusinessProfile->value]['received'] ?? false);
        if (! $gbp) {
            return ['key' => 'toegang', 'label' => 'Toegang tot het Google-profiel'];
        }

        $photos = (bool) ($access[AccessType::Photos->value]['received'] ?? false);
        if (! $photos) {
            return ['key' => 'fotos', 'label' => 'Foto’s van je werk'];
        }

        return ['key' => 'factuur_klaarzetten', 'label' => 'Factuur klaarzetten'];
    }
}
