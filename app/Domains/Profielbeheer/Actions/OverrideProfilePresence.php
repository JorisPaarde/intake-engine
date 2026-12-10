<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Actions;

use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;

final class OverrideProfilePresence
{
    public function __construct(
        private readonly ApplyProfielbeheerProfilePresence $applyProfilePresence,
    ) {}

    public function handle(ProfielbeheerCase $case, ProfilePresence|string $presence, ?bool $isClaimed = null): ProfielbeheerCase
    {
        $enum = is_string($presence) ? ProfilePresence::from($presence) : $presence;

        $case = $this->applyProfilePresence->handle($case, $enum, $isClaimed);

        $confirmed = is_array($case->confirmed_fields) ? $case->confirmed_fields : [];
        $confirmed['profile_presence_override'] = $enum->value;
        $case->confirmed_fields = $confirmed;
        $case->save();

        return $case->fresh() ?? $case;
    }
}
