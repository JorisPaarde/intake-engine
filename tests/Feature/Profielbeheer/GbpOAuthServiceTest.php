<?php

declare(strict_types=1);

use App\Domains\Profielbeheer\Models\GbpOAuthCredential;
use App\Domains\Profielbeheer\Services\Gbp\GbpOAuthService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    config([
        'services.google_business_profile.client_id' => 'gbp-client',
        'services.google_business_profile.client_secret' => 'gbp-secret',
        'services.google_business_profile.redirect_uri' => 'https://example.test/dev/gbp-oauth/callback',
    ]);
});

test('authorizationUrl bevat business.manage en offline access', function (): void {
    $url = app(GbpOAuthService::class)->authorizationUrl('state-abc');

    expect($url)->toStartWith('https://accounts.google.com/o/oauth2/v2/auth?')
        ->and($url)->toContain('client_id=gbp-client')
        ->and($url)->toContain(rawurlencode(GbpOAuthService::SCOPE))
        ->and($url)->toContain('access_type=offline')
        ->and($url)->toContain('prompt=consent')
        ->and($url)->toContain('state=state-abc');
});

test('handleCallback slaat refresh en access token encrypted op', function (): void {
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response([
            'access_token' => 'ya29.access-plain',
            'refresh_token' => '1//refresh-plain',
            'expires_in' => 3600,
            'scope' => GbpOAuthService::SCOPE,
            'token_type' => 'Bearer',
        ], 200),
    ]);

    $row = app(GbpOAuthService::class)->handleCallback('auth-code', 'info@jpwebcreation.nl');

    expect($row->google_account_email)->toBe('info@jpwebcreation.nl')
        ->and($row->access_token)->toBe('ya29.access-plain')
        ->and($row->refresh_token)->toBe('1//refresh-plain')
        ->and($row->hasRefreshToken())->toBeTrue()
        ->and($row->accessTokenValid())->toBeTrue();

    // DB-kolom is encrypted — plaintext mag niet in de rij staan.
    $raw = DB::table('profielbeheer_gbp_oauth_credentials')->where('id', $row->id)->first();
    expect($raw)->not->toBeNull()
        ->and((string) $raw->access_token)->not->toBe('ya29.access-plain')
        ->and((string) $raw->refresh_token)->not->toBe('1//refresh-plain')
        ->and((string) $raw->access_token)->not->toContain('ya29.access-plain');

    // toArray verbergt secrets.
    $array = $row->toArray();
    expect($array)->not->toHaveKey('access_token')
        ->and($array)->not->toHaveKey('refresh_token');
});

test('accessToken ververst verlopen token via refresh_token', function (): void {
    GbpOAuthCredential::query()->create([
        'label' => GbpOAuthCredential::AGENCY_LABEL,
        'access_token' => 'ya29.old',
        'refresh_token' => '1//refresh-keep',
        'access_token_expires_at' => now()->subMinutes(5),
        'scopes' => GbpOAuthService::SCOPE,
        'connected_at' => now()->subDay(),
    ]);

    Http::fake([
        'oauth2.googleapis.com/token' => Http::response([
            'access_token' => 'ya29.fresh',
            'expires_in' => 3600,
            'token_type' => 'Bearer',
        ], 200),
    ]);

    $token = app(GbpOAuthService::class)->accessToken();

    expect($token)->toBe('ya29.fresh');

    $row = GbpOAuthCredential::agency();
    expect($row)->not->toBeNull()
        ->and($row->access_token)->toBe('ya29.fresh')
        ->and($row->refresh_token)->toBe('1//refresh-keep');

    Http::assertSent(function ($request): bool {
        return $request->url() === 'https://oauth2.googleapis.com/token'
            && $request['grant_type'] === 'refresh_token'
            && $request['refresh_token'] === '1//refresh-keep'
            && $request['client_id'] === 'gbp-client';
    });
});

test('accessToken geeft null als OAuth niet geconfigureerd is', function (): void {
    config([
        'services.google_business_profile.client_id' => '',
        'services.google_business_profile.client_secret' => '',
    ]);

    expect(app(GbpOAuthService::class)->accessToken())->toBeNull();
});
