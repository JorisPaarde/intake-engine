<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Providers;

use App\Domains\Profielbeheer\Contracts\ClaimedFlagLookupInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * DataForSEO Business Data → my_business_info live → is_claimed.
 *
 * @see https://docs.dataforseo.com/v3/business_data/google/my_business_info/live/
 */
final class DataForSeoClaimedFlagLookup implements ClaimedFlagLookupInterface
{
    public function isClaimed(string $placeId, string $companyName, string $city): ?bool
    {
        $login = trim((string) config('services.dataforseo.login', ''));
        $password = trim((string) config('services.dataforseo.password', ''));
        if ($login === '' || $password === '' || ! (bool) config('services.dataforseo.enabled', false)) {
            return null;
        }

        try {
            $response = Http::timeout((int) config('services.dataforseo.timeout_seconds', 15))
                ->withBasicAuth($login, $password)
                ->acceptJson()
                ->post(rtrim((string) config('services.dataforseo.base_url'), '/').'/v3/business_data/google/my_business_info/live', [[
                    'keyword' => 'place_id:'.$placeId,
                    'location_name' => $city.',Netherlands',
                    'language_code' => 'nl',
                ]]);

            if (! $response->successful()) {
                Log::warning('DataForSEO claimed lookup failed.', ['status' => $response->status()]);

                return null;
            }

            $items = $response->json('tasks.0.result.0.items') ?? [];
            if (! is_array($items) || $items === []) {
                return null;
            }

            $first = $items[0];
            if (! is_array($first) || ! array_key_exists('is_claimed', $first)) {
                return null;
            }

            return (bool) $first['is_claimed'];
        } catch (Throwable $e) {
            Log::warning('DataForSEO claimed lookup exception.', ['message' => $e->getMessage()]);

            return null;
        }
    }
}
