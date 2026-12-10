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
 * Bij falen / geen hit / twijfel → {@see ProfilePresence::Onbekend} (geen stille geen_profiel).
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
                    presence: ProfilePresence::Onbekend,
                    provider: 'google_places',
                    note: 'Zoeken lukte niet; de klant bevestigt of er een Google-profiel is.',
                );
            }

            /** @var list<array<string, mixed>> $places */
            $places = $response->json('places') ?? [];
            if ($places === []) {
                return new BusinessProfileLookupResult(
                    presence: ProfilePresence::Onbekend,
                    provider: 'google_places',
                    note: 'Geen Places-hit; de klant bevestigt of er een Google-profiel is.',
                );
            }

            if (count($places) > 1) {
                return new BusinessProfileLookupResult(
                    presence: ProfilePresence::Onbekend,
                    provider: 'google_places',
                    note: 'Meerdere Places-kandidaten; de klant bevestigt of er een Google-profiel is.',
                    raw: ['places' => $places],
                );
            }

            $place = $places[0];
            $resourceName = is_string($place['id'] ?? null) ? $place['id'] : null;
            $placeId = $resourceName !== null && str_starts_with($resourceName, 'places/')
                ? substr($resourceName, strlen('places/'))
                : $resourceName;

            $displayName = is_array($place['displayName'] ?? null)
                ? (string) ($place['displayName']['text'] ?? '')
                : '';
            $formattedAddress = is_string($place['formattedAddress'] ?? null)
                ? $place['formattedAddress']
                : null;

            if (! $this->nameLooksStrong($companyName, $displayName)) {
                return new BusinessProfileLookupResult(
                    presence: ProfilePresence::Onbekend,
                    placeId: is_string($placeId) ? $placeId : null,
                    displayName: $displayName !== '' ? $displayName : null,
                    formattedAddress: $formattedAddress,
                    provider: 'google_places',
                    note: 'Zwakke naam-match; de klant bevestigt of er een Google-profiel is.',
                    raw: ['places' => $places],
                );
            }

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
                placeId: is_string($placeId) ? $placeId : null,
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
                presence: ProfilePresence::Onbekend,
                provider: 'google_places',
                note: 'Zoeken lukte niet; de klant bevestigt of er een Google-profiel is.',
            );
        }
    }

    private function nameLooksStrong(string $companyName, string $displayName): bool
    {
        $a = $this->normalizeName($companyName);
        $b = $this->normalizeName($displayName);
        if ($a === '' || $b === '') {
            return false;
        }
        if ($a === $b) {
            return true;
        }
        if (str_contains($a, $b) || str_contains($b, $a)) {
            return true;
        }

        similar_text($a, $b, $percent);

        return $percent >= 72.0;
    }

    private function normalizeName(string $name): string
    {
        $name = mb_strtolower(trim($name));
        $name = (string) preg_replace('/\b(bv|b\.v\.|vof|cv|nv|bedrijf|schildersbedrijf)\b/u', '', $name);
        $name = (string) preg_replace('/[^a-z0-9]+/u', ' ', $name);

        return trim((string) preg_replace('/\s+/', ' ', $name));
    }
}
