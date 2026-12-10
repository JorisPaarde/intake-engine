<?php

declare(strict_types=1);

use App\Domains\Profielbeheer\Models\ProfielbeheerCase;

beforeEach(function () {
    config(['profielbeheer.internal_token' => 'test-internal-token-pb']);
});

test('status.json zonder bearer is 401', function () {
    $case = ProfielbeheerCase::factory()->create([
        'company_name' => 'Geheim Schildersbedrijf',
        'kvk_number' => '12345678',
        'place_id' => 'ChIJsecretplaceid',
    ]);

    $this->getJson('/profielbeheer/'.$case->code.'/status.json')
        ->assertUnauthorized()
        ->assertExactJson(['message' => 'Unauthorized']);
});

test('status.json met verkeerde bearer is 401', function () {
    $case = ProfielbeheerCase::factory()->create();

    $this->withToken('wrong-token')
        ->getJson('/profielbeheer/'.$case->code.'/status.json')
        ->assertUnauthorized();
});

test('status.json met geldige bearer geeft bedrijfsvelden', function () {
    $case = ProfielbeheerCase::factory()->create([
        'company_name' => 'Zichtbaar Alleen Met Token',
        'kvk_number' => '87654321',
        'place_id' => 'ChIJauthorizedonly',
    ]);

    $this->withToken('test-internal-token-pb')
        ->getJson('/profielbeheer/'.$case->code.'/status.json')
        ->assertOk()
        ->assertJsonPath('company_name', 'Zichtbaar Alleen Met Token')
        ->assertJsonPath('kvk_number', '87654321')
        ->assertJsonPath('place_id', 'ChIJauthorizedonly');
});

test('onbekende code zonder bearer is 401 (geen leak via 404)', function () {
    $this->getJson('/profielbeheer/onbekendecode123/status.json')
        ->assertUnauthorized();
});

test('onbekende code met geldige bearer is 404', function () {
    $this->withToken('test-internal-token-pb')
        ->getJson('/profielbeheer/onbekendecode123/status.json')
        ->assertNotFound();
});
