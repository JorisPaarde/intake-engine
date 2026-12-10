<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Providers;

use App\Domains\Profielbeheer\Contracts\BusinessProfileLookupInterface;
use App\Domains\Profielbeheer\Contracts\ClaimedFlagLookupInterface;
use App\Domains\Profielbeheer\DTOs\BusinessProfileLookupResult;
use App\Domains\Profielbeheer\Enums\ProfilePresence;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Google Places Text Search (New) op bedrijfsnaam + adres.
 * Places levert geen claimed-vlag; die komt optioneel via {@see ClaimedFlagLookupInterface}.
 */
final class GooglePlacesBusinessProfileLookup implements BusinessProfileLookupInterface
{
    public function __construct(
        private readonly ClaimedFlagLookupInterface $claimedFlagLookup,
    ) {}

    public function lookup(string $companyName, string $addressLine, string $city, ?string $postalCode = null): BusinessProfileLookupResult
    {
        $apiKey = trim((string) config('services.google_places.api_key', ''));
        if ($apiKey === '') {
            return (new NullBusinessProfileLookup)->lookup($companyName, $addressLine, $city, $postalCode);
        }

        $query = trim(implode(' ', array_filter([$companyName, $addressLine, $postalCode, $city])));

        try {
            $response = Http::timeout((int) config('services.google_places.timeout_seconds', 8))
                ->withHeaders([
                    'X-Goog-Api-Key' => $apiKey,
                    'X-Goog-FieldMask' => 'places.id,places.displayName,places.formattedAddress,places.googleMapsUri',
                ])
                ->post(rtrim((string) config('services.google_places.base_url'), '/').'/v1/places:searchText', [
                    'textQuery' => $query,
                    'languageCode' => 'nl',
                    'regionCode' => 'NL',
                    'maxResultCount' => 3,
                ]);

            if (! $response->successful()) {
                Log::warning('Google Places lookup failed.', [
                    'status' => $response->status(),
                ]);

                return new BusinessProfileLookupResult(
                    presence: ProfilePresence::GeenProfiel,
                    provider: 'google_places',
                    note: 'Zoeken lukte niet; de klant kan het later bevestigen.',
                );
            }

            /** @var list<array<string, mixed>> $places */
            $places = $response->json('places') ?? [];
            if ($places === []) {
                return new BusinessProfileLookupResult(
                    presence: ProfilePresence::GeenProfiel,
                    provider: 'google_places',
                );
            }

            $place = $places[0];
            $resourceName = is_string($place['id'] ?? null) ? $place['id'] : null;
            $placeId = $resourceName !== null && str_starts_with($resourceName, 'places/')
                ? substr($resourceName, strlen('places/'))
                : $resourceName;

            $displayName = is_array($place['displayName'] ?? null)
                ? (string) ($place['displayName']['text'] ?? '')
                : null;
            $formattedAddress = is_string($place['formattedAddress'] ?? null)
                ? $place['formattedAddress']
                : null;

            $isClaimed = null;
            if (is_string($placeId) && $placeId !== '') {
                $isClaimed = $this->claimedFlagLookup->isClaimed($placeId, $companyName, $city);
            }

            $presence = match ($isClaimed) {
                false => ProfilePresence::NietGeclaimd,
                true => ProfilePresence::HeeftProfiel,
                null => ProfilePresence::HeeftProfiel,
            };

            return new BusinessProfileLookupResult(
                presence: $presence,
                placeId: $placeId,
                displayName: $displayName !== '' ? $displayName : null,
                formattedAddress: $formattedAddress,
                isClaimed: $isClaimed,
                provider: 'google_places',
                note: $isClaimed === null
                    ? 'Places heeft geen claimed-vlag; DataForSEO niet geconfigureerd of zonder resultaat. De klant kan “dit profiel is nog niet van mij” kiezen.'
                    : null,
                raw: ['places' => $places],
            );
        } catch (Throwable $e) {
            Log::warning('Google Places lookup exception.', ['message' => $e->getMessage()]);

            return new BusinessProfileLookupResult(
                presence: ProfilePresence::GeenProfiel,
                provider: 'google_places',
                note: 'Zoeken lukte niet; de klant kan het later bevestigen.',
            );
        }
    }
}
