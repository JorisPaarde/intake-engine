<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Actions;

use App\Domains\Profielbeheer\Enums\CaseStatus;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use Illuminate\Support\Carbon;

/**
 * Brief-keten: aanvraag was al het ja; hier alleen voorwaarden bevestigen.
 */
final class ConfirmProfielbeheerTerms
{
    public function __construct(
        private readonly EnsureCreateProfileTask $ensureCreateProfileTask,
    ) {}

    public function handle(ProfielbeheerCase $case, ?Carbon $at = null): ProfielbeheerCase
    {
        $case->terms_confirmed_at = $at ?? now();
        $case->case_status = CaseStatus::Active;
        if ($case->access_route === null) {
            $case->access_route = $case->defaultAccessRoute();
        }
        $case->save();

        return $this->ensureCreateProfileTask->handle($case->fresh() ?? $case);
    }
}
