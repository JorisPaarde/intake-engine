<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Providers;

use App\Domains\Profielbeheer\Contracts\ClaimedFlagLookupInterface;

final class NullClaimedFlagLookup implements ClaimedFlagLookupInterface
{
    public function isClaimed(string $placeId, string $companyName, string $city): ?bool
    {
        return null;
    }
}
