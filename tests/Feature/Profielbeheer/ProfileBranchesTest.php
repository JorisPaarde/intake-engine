<?php

declare(strict_types=1);

use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use Illuminate\Support\Facades\Artisan;

test('profile presence takken zetten access_route', function (string $presence, string $route) {
    config(['profielbeheer.internal_token' => 'test-internal-token-pb']);
    $case = ProfielbeheerCase::factory()->create();

    expect(Artisan::call('profielbeheer:profile', [
        'code' => $case->code,
        'presence' => $presence,
    ]))->toBe(0);

    $this->withToken('test-internal-token-pb')
        ->getJson('/profielbeheer/'.$case->code.'/status.json')
        ->assertJsonPath('profile_presence', $presence)
        ->assertJsonPath('access_route', $route);
})->with([
    ['heeft_profiel', 'invite_manager'],
    ['niet_geclaimd', 'claim_then_manager'],
    ['geen_profiel', 'agency_create_client_owner'],
]);

test('model defaultAccessRoute matcht presence enum', function () {
    $case = new ProfielbeheerCase([
        'profile_presence' => ProfilePresence::NietGeclaimd,
    ]);

    expect($case->defaultAccessRoute())->toBe('claim_then_manager');
});
