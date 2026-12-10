<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Contracts;

/**
 * Optionele bron voor is_claimed (Places levert die vlag niet).
 */
interface ClaimedFlagLookupInterface
{
    /**
     * @return bool|null true/false wanneer bekend, null wanneer niet beschikbaar
     */
    public function isClaimed(string $placeId, string $companyName, string $city): ?bool;
}
