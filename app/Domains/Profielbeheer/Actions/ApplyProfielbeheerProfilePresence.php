<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Actions;

use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Domains\Profielbeheer\Enums\VerificationStatus;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;

final class ApplyProfielbeheerProfilePresence
{
    public function handle(ProfielbeheerCase $case, ProfilePresence $presence, ?bool $isClaimed = null): ProfielbeheerCase
    {
        $case->profile_presence = $presence;
        $case->is_claimed = match ($presence) {
            // null = claimvraag («Beheer jij dit profiel al zelf?»)
            ProfilePresence::HeeftProfiel => $isClaimed,
            ProfilePresence::NietGeclaimd => false,
            ProfilePresence::GeenProfiel, ProfilePresence::Onbekend => null,
        };
        $case->access_route = $case->defaultAccessRoute();
        $case->verification_status = match ($presence) {
            ProfilePresence::GeenProfiel => VerificationStatus::NotNeeded,
            ProfilePresence::Onbekend => VerificationStatus::Unknown,
            ProfilePresence::NietGeclaimd => VerificationStatus::WaitingClient,
            ProfilePresence::HeeftProfiel => $case->is_claimed === true
                ? VerificationStatus::Verified
                : VerificationStatus::Pending,
        };
        $case->save();

        return $case->fresh() ?? $case;
    }
}
