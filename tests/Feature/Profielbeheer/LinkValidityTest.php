<?php

declare(strict_types=1);

use App\Domains\Intake\Models\Intake;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Models\User;
use Database\Seeders\IntakeTemplateSeeder;
use Illuminate\Support\Facades\Artisan;

beforeEach(function () {
    $this->seed(IntakeTemplateSeeder::class);
    $this->user = User::factory()->create();
    config(['profielbeheer.pilot_creator_email' => $this->user->email]);
});

test('onbekende code met bearer geeft 404 op status.json', function () {
    config(['profielbeheer.internal_token' => 'test-internal-token-pb']);

    $this->withToken('test-internal-token-pb')
        ->getJson('/profielbeheer/onbekendecode123/status.json')
        ->assertNotFound();
});

test('profielbeheer entry opent de flow voor een geldige code', function () {
    Artisan::call('profielbeheer:create-pilot', ['persona' => 'jamie']);
    $case = ProfielbeheerCase::query()->latest('id')->first();

    expect($case)->not->toBeNull();

    $this->get('/profielbeheer/'.$case->code)
        ->assertOk()
        ->assertSee('Klopt dit?', false)
        ->assertDontSee('Heb je een website?', false)
        ->assertDontSee('>Profielbeheer<', false)
        ->assertSee('Je Google-profiel', false);
});

test('profielbeheer entry is 410 als klanttoken vervallen is', function () {
    $case = ProfielbeheerCase::factory()->create();
    $case->intake->update([
        'token_revoked_at' => now(),
    ]);

    $this->get('/profielbeheer/'.$case->code)
        ->assertStatus(410);
});

test('create-pilot jamie zet place_id en heeft_profiel', function () {
    Artisan::call('profielbeheer:create-pilot', ['persona' => 'jamie']);
    $case = ProfielbeheerCase::query()->latest('id')->first();

    expect($case->place_id)->toBe('ChIJOflgSgENxkcR9IdXr7v22yE')
        ->and($case->profile_presence->value)->toBe('heeft_profiel');
});

test('create-pilot de-kwast is geen_profiel zonder place_id', function () {
    Artisan::call('profielbeheer:create-pilot', ['persona' => 'de-kwast']);
    $case = ProfielbeheerCase::query()->latest('id')->first();

    expect($case->place_id)->toBeNull()
        ->and($case->profile_presence->value)->toBe('geen_profiel')
        ->and($case->intake->address_city)->toBe('Purmerend');
});

test('status route en artisan status geven dezelfde code terug', function () {
    config(['profielbeheer.internal_token' => 'test-internal-token-pb']);
    $intake = Intake::factory()->create(['created_by' => $this->user->id]);
    $case = ProfielbeheerCase::factory()->create(['intake_id' => $intake->id]);

    $http = $this->withToken('test-internal-token-pb')
        ->getJson('/profielbeheer/'.$case->code.'/status.json')
        ->assertOk()
        ->json('code');

    Artisan::call('profielbeheer:status', ['code' => $case->code]);
    $cli = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);

    expect($http)->toBe($case->code)
        ->and($cli['code'])->toBe($case->code);
});

test('create-pilot slaagt zonder fixture-map (staging-rsync)', function () {
    config(['profielbeheer.fixtures_path' => sys_get_temp_dir().'/pb-missing-fixtures-'.uniqid()]);
    expect(Artisan::call('profielbeheer:create-pilot', ['persona' => 'jamie']))->toBe(0);
    $case = ProfielbeheerCase::query()->latest('id')->first();
    expect($case)->not->toBeNull()
        ->and($case->trialMonths())->toBe(2)
        ->and($case->profile_presence->value)->toBe('heeft_profiel');
});
