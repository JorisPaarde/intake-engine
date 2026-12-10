<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Providers;

use App\Domains\Profielbeheer\Contracts\BusinessProfileLookupInterface;
use App\Domains\Profielbeheer\DTOs\BusinessProfileLookupResult;
use App\Domains\Profielbeheer\Enums\ProfilePresence;

/**
 * Gebruikt wanneer GOOGLE_PLACES_API_KEY ontbreekt. Soft-fail: geen netwerk.
 * Niet raden → onbekend (klant bevestigt).
 */
final class NullBusinessProfileLookup implements BusinessProfileLookupInterface
{
    public function lookup(string $companyName, string $addressLine, string $city, ?string $postalCode = null): BusinessProfileLookupResult
    {
        return new BusinessProfileLookupResult(
            presence: ProfilePresence::Onbekend,
            provider: 'null',
            note: 'GOOGLE_PLACES_API_KEY ontbreekt; zet die in de shared .env om automatisch te zoeken. Route vraagt de klant.',
        );
    }
}
