<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Services\Gbp;

use App\Domains\Profielbeheer\Support\GbpLocationId;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Lists Google Business Profile locations via Account Management + Business Information APIs.
 *
 * @phpstan-type GbpLocationRow array{location_id: string, name: string, title: string, address: string|null}
 */
final class GbpLocationDirectory
{
    public function __construct(
        private readonly GbpOAuthService $oauth,
    ) {}

    /**
     * @return list<GbpLocationRow>
     */
    public function listLocations(): array
    {
        $token = $this->oauth->accessToken();
        if ($token === null) {
            return [];
        }

        try {
            $accounts = $this->listAccounts($token);
        } catch (Throwable $e) {
            Log::warning('GBP account list failed', ['reason' => $e->getMessage()]);

            return [];
        }

        $out = [];
        foreach ($accounts as $accountName) {
            try {
                foreach ($this->listLocationsForAccount($token, $accountName) as $row) {
                    $out[] = $row;
                }
            } catch (Throwable $e) {
                Log::warning('GBP location list failed', [
                    'account' => $accountName,
                    'reason' => $e->getMessage(),
                ]);
            }
        }

        return $out;
    }

    /**
     * @return list<string> account resource names (accounts/…)
     */
    private function listAccounts(string $accessToken): array
    {
        $base = rtrim((string) config(
            'services.google_business_profile.account_management_base_url',
            'https://mybusinessaccountmanagement.googleapis.com'
        ), '/');
        $timeout = max(5, (int) config('services.google_business_profile.timeout_seconds', 15));

        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->timeout($timeout)
            ->get($base.'/v1/accounts');

        if (! $response->successful()) {
            throw new RuntimeException('HTTP '.$response->status());
        }

        $accounts = $response->json('accounts') ?? [];
        if (! is_array($accounts)) {
            return [];
        }

        $names = [];
        foreach ($accounts as $account) {
            if (! is_array($account)) {
                continue;
            }
            $name = is_string($account['name'] ?? null) ? trim((string) $account['name']) : '';
            if ($name !== '') {
                $names[] = $name;
            }
        }

        return $names;
    }

    /**
     * @return list<GbpLocationRow>
     */
    private function listLocationsForAccount(string $accessToken, string $accountName): array
    {
        $base = rtrim((string) config(
            'services.google_business_profile.business_information_base_url',
            'https://mybusinessbusinessinformation.googleapis.com'
        ), '/');
        $timeout = max(5, (int) config('services.google_business_profile.timeout_seconds', 15));

        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->timeout($timeout)
            ->get($base.'/v1/'.$accountName.'/locations', [
                'readMask' => 'name,title,storefrontAddress,metadata',
                'pageSize' => 100,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('HTTP '.$response->status());
        }

        $locations = $response->json('locations') ?? [];
        if (! is_array($locations)) {
            return [];
        }

        $rows = [];
        foreach ($locations as $location) {
            if (! is_array($location)) {
                continue;
            }
            $name = is_string($location['name'] ?? null) ? (string) $location['name'] : '';
            $id = GbpLocationId::normalize($name);
            if ($id === null) {
                continue;
            }
            $title = is_string($location['title'] ?? null) ? (string) $location['title'] : $id;
            $address = $this->formatAddress($location['storefrontAddress'] ?? null);
            $rows[] = [
                'location_id' => $id,
                'name' => 'locations/'.$id,
                'title' => $title,
                'address' => $address,
            ];
        }

        return $rows;
    }

    private function formatAddress(mixed $address): ?string
    {
        if (! is_array($address)) {
            return null;
        }
        $parts = [];
        foreach (['addressLines', 'address_lines'] as $key) {
            if (isset($address[$key]) && is_array($address[$key])) {
                foreach ($address[$key] as $line) {
                    if (is_string($line) && trim($line) !== '') {
                        $parts[] = trim($line);
                    }
                }
            }
        }
        foreach (['locality', 'postalCode', 'postal_code', 'administrativeArea', 'administrative_area'] as $key) {
            if (is_string($address[$key] ?? null) && trim((string) $address[$key]) !== '') {
                $parts[] = trim((string) $address[$key]);
            }
        }

        $joined = implode(', ', $parts);

        return $joined !== '' ? $joined : null;
    }
}
