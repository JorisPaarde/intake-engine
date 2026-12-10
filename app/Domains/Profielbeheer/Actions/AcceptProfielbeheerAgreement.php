<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Actions;

use App\Domains\Profielbeheer\Enums\AcceptedVia;
use App\Domains\Profielbeheer\Enums\CaseStatus;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use Illuminate\Support\Carbon;

/**
 * Klant zegt ja op het aanbod (maandfactuur, geen SEPA) — geen klantmail.
 */
final class AcceptProfielbeheerAgreement
{
    public function __construct(
        private readonly EnsureCreateProfileTask $ensureCreateProfileTask,
    ) {}

    public function handle(ProfielbeheerCase $case, ?Carbon $at = null): ProfielbeheerCase
    {
        $case->accepted_at = $at ?? now();
        $case->accepted_via = AcceptedVia::Formulier;
        $case->terms_confirmed_at = $case->accepted_at;
        $case->case_status = CaseStatus::Active;
        if ($case->access_route === null) {
            $case->access_route = $case->defaultAccessRoute();
        }
        $case->save();

        return $this->ensureCreateProfileTask->handle($case->fresh() ?? $case);
    }
}
