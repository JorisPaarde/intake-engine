<?php

declare(strict_types=1);

use App\Domains\Profielbeheer\Models\GbpOAuthCredential;
use App\Domains\Profielbeheer\Services\Gbp\GbpOAuthService;
use App\Models\User;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    config([
        'devadmin.enabled' => true,
        'services.google_business_profile.enabled' => true,
        'services.google_business_profile.client_id' => 'client-id',
        'services.google_business_profile.client_secret' => 'client-secret',
        'services.google_business_profile.redirect_uri' => 'https://example.test/dev/gbp-oauth/callback',
    ]);
});

test('gbp oauth pagina vereist login', function (): void {
    $this->get(route('dev.gbp-oauth'))->assertRedirect(route('login'));
});

test('gbp oauth pagina is 404 als dev-admin uit staat', function (): void {
    config(['devadmin.enabled' => false]);
    $user = User::factory()->create();

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('dev.gbp-oauth'))
        ->assertNotFound();
});

test('ingelogde user ziet gbp oauth statuspagina', function (): void {
    $user = User::factory()->create(['email' => 'info@jpwebcreation.nl']);

    $this->actingAs($user)
        ->get(route('dev.gbp-oauth'))
        ->assertOk()
        ->assertSee('Google Bedrijfsprofiel koppelen', false)
        ->assertSee('Koppel Google-account', false);
});

test('redirect stuurt naar Google OAuth', function (): void {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('dev.gbp-oauth.redirect'));

    $response->assertRedirect();
    expect((string) $response->headers->get('Location'))
        ->toStartWith('https://accounts.google.com/o/oauth2/v2/auth?');
    expect(session('gbp_oauth_state'))->toBeString()->not->toBe('');
});

test('callback met geldige state wisselt code om en koppelt account', function (): void {
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response([
            'access_token' => 'ya29.from-callback',
            'refresh_token' => '1//from-callback',
            'expires_in' => 3600,
            'scope' => GbpOAuthService::SCOPE,
            'token_type' => 'Bearer',
        ], 200),
    ]);

    $user = User::factory()->create();
    $state = 'test-state-token-abc';

    $response = $this->actingAs($user)
        ->withSession(['gbp_oauth_state' => $state])
        ->get(route('dev.gbp-oauth.callback', [
            'code' => 'auth-code',
            'state' => $state,
        ]));

    $response->assertRedirect(route('dev.gbp-oauth'))
        ->assertSessionHas('status');

    $row = GbpOAuthCredential::agency();
    expect($row)->not->toBeNull()
        ->and($row->access_token)->toBe('ya29.from-callback')
        ->and($row->refresh_token)->toBe('1//from-callback');
});

test('callback met verkeerde state wordt geweigerd', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->withSession(['gbp_oauth_state' => 'expected'])
        ->get(route('dev.gbp-oauth.callback', [
            'code' => 'auth-code',
            'state' => 'wrong',
        ]))
        ->assertRedirect(route('dev.gbp-oauth'))
        ->assertSessionHas('status');

    expect(GbpOAuthCredential::agency())->toBeNull();
});
