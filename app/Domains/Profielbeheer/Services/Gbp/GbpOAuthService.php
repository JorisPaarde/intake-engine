<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Services\Gbp;

use App\Domains\Profielbeheer\Models\GbpOAuthCredential;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Google OAuth for Business Profile (scope business.manage).
 * Tokens are encrypted at rest; never logged.
 */
final class GbpOAuthService
{
    public const SCOPE = 'https://www.googleapis.com/auth/business.manage';

    public function isConfigured(): bool
    {
        return $this->clientId() !== ''
            && $this->clientSecret() !== ''
            && $this->redirectUri() !== '';
    }

    public function isConnected(): bool
    {
        $row = GbpOAuthCredential::agency();

        return $row !== null && $row->hasRefreshToken();
    }

    public function authorizationUrl(string $state): string
    {
        $this->assertConfigured();

        $query = http_build_query([
            'client_id' => $this->clientId(),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => self::SCOPE,
            'access_type' => 'offline',
            'prompt' => 'consent',
            'include_granted_scopes' => 'true',
            'state' => $state,
        ], '', '&', PHP_QUERY_RFC3986);

        return 'https://accounts.google.com/o/oauth2/v2/auth?'.$query;
    }

    public function makeState(): string
    {
        return Str::random(40);
    }

    /**
     * Exchange authorization code for tokens and persist (encrypted).
     */
    public function handleCallback(string $code, ?string $accountEmail = null): GbpOAuthCredential
    {
        $this->assertConfigured();

        $payload = $this->tokenRequest([
            'code' => $code,
            'client_id' => $this->clientId(),
            'client_secret' => $this->clientSecret(),
            'redirect_uri' => $this->redirectUri(),
            'grant_type' => 'authorization_code',
        ]);

        return $this->persistTokens($payload, $accountEmail);
    }

    /**
     * Returns a usable access token, refreshing via refresh_token when needed.
     */
    public function accessToken(): ?string
    {
        if (! $this->isConfigured()) {
            return null;
        }

        $row = GbpOAuthCredential::agency();
        if ($row === null || ! $row->hasRefreshToken()) {
            return null;
        }

        if ($row->accessTokenValid()) {
            return (string) $row->access_token;
        }

        try {
            $payload = $this->tokenRequest([
                'client_id' => $this->clientId(),
                'client_secret' => $this->clientSecret(),
                'refresh_token' => (string) $row->refresh_token,
                'grant_type' => 'refresh_token',
            ]);
            $row = $this->persistTokens($payload, $row->google_account_email, $row);

            return (string) $row->access_token;
        } catch (Throwable $e) {
            Log::warning('GBP OAuth token refresh failed', [
                'reason' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * @param  array<string, string>  $form
     * @return array<string, mixed>
     */
    private function tokenRequest(array $form): array
    {
        $timeout = max(5, (int) config('services.google_business_profile.timeout_seconds', 15));
        $response = Http::asForm()
            ->timeout($timeout)
            ->acceptJson()
            ->post('https://oauth2.googleapis.com/token', $form);

        if (! $response->successful()) {
            throw new RuntimeException('Google OAuth token endpoint returned HTTP '.$response->status());
        }

        /** @var array<string, mixed> $json */
        $json = $response->json() ?? [];
        if (! is_string($json['access_token'] ?? null) || trim((string) $json['access_token']) === '') {
            throw new RuntimeException('Google OAuth token response missing access_token.');
        }

        return $json;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function persistTokens(array $payload, ?string $accountEmail = null, ?GbpOAuthCredential $existing = null): GbpOAuthCredential
    {
        $row = $existing ?? GbpOAuthCredential::agency() ?? new GbpOAuthCredential([
            'label' => GbpOAuthCredential::AGENCY_LABEL,
        ]);

        $access = trim((string) $payload['access_token']);
        $refresh = isset($payload['refresh_token']) && is_string($payload['refresh_token'])
            ? trim($payload['refresh_token'])
            : null;
        $expiresIn = max(60, (int) ($payload['expires_in'] ?? 3600));
        $scope = is_string($payload['scope'] ?? null) ? (string) $payload['scope'] : self::SCOPE;

        $row->access_token = $access;
        if ($refresh !== null && $refresh !== '') {
            $row->refresh_token = $refresh;
        }
        if (! $row->hasRefreshToken()) {
            throw new RuntimeException('Google OAuth response had no refresh_token; reconnect with consent.');
        }
        $row->access_token_expires_at = now()->addSeconds($expiresIn);
        $row->scopes = $scope;
        $row->connected_at = $row->connected_at ?? now();
        if ($accountEmail !== null && trim($accountEmail) !== '') {
            $row->google_account_email = trim($accountEmail);
        }
        $row->save();

        return $row->fresh() ?? $row;
    }

    private function assertConfigured(): void
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('GBP OAuth is not configured (client id/secret/redirect).');
        }
    }

    private function clientId(): string
    {
        return trim((string) config('services.google_business_profile.client_id', ''));
    }

    private function clientSecret(): string
    {
        return trim((string) config('services.google_business_profile.client_secret', ''));
    }

    private function redirectUri(): string
    {
        return trim((string) config('services.google_business_profile.redirect_uri', ''));
    }
}
