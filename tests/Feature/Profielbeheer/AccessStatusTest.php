<?php

declare(strict_types=1);

use App\Domains\Profielbeheer\Enums\AccessType;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use Illuminate\Support\Facades\Artisan;

test('profielbeheer:access werkt en verschijnt in status json', function () {
    config(['profielbeheer.internal_token' => 'test-internal-token-pb']);
    $case = ProfielbeheerCase::factory()->create();

    expect(Artisan::call('profielbeheer:access', [
        'code' => $case->code,
        'type' => AccessType::GoogleBusinessProfile->value,
        'received' => '1',
    ]))->toBe(0);

    $this->withToken('test-internal-token-pb')
        ->getJson('/profielbeheer/'.$case->code.'/status.json')
        ->assertOk()
        ->assertJsonPath('access_status.gbp.received', true)
        ->assertJsonPath('access_status.gbp.label', 'Binnen');
});

test('access kan weer op niet-binnen gezet worden', function () {
    config(['profielbeheer.internal_token' => 'test-internal-token-pb']);
    $case = ProfielbeheerCase::factory()->create();

    Artisan::call('profielbeheer:access', [
        'code' => $case->code,
        'type' => 'photos',
        'received' => 'ja',
    ]);

    Artisan::call('profielbeheer:access', [
        'code' => $case->code,
        'type' => 'photos',
        'received' => 'nee',
    ]);

    $this->withToken('test-internal-token-pb')
        ->getJson('/profielbeheer/'.$case->code.'/status.json')
        ->assertJsonPath('access_status.photos.received', false);
});
