<?php

declare(strict_types=1);

use App\Domains\Profielbeheer\Enums\VerificationStatus;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Services\AccessInstructionBuilder;
use App\Livewire\Customer\ProfielbeheerFlow;
use App\Models\User;
use Database\Seeders\IntakeTemplateSeeder;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(IntakeTemplateSeeder::class);
    $this->user = User::factory()->create();
    config(['profielbeheer.pilot_creator_email' => $this->user->email]);
});

test('jamie met bekende website opent direct Klopt dit?', function () {
    Artisan::call('profielbeheer:create-pilot', ['persona' => 'jamie']);
    $case = ProfielbeheerCase::query()->latest('id')->firstOrFail();

    Livewire::test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->assertSet('screen', 'review')
        ->assertSee('Klopt dit?', false)
        ->assertDontSee('Heb je een website?', false)
        ->assertSee('Lukt het niet?', false)
        ->assertSee('Bel me liever', false)
        ->assertDontSee('Liever bellen?', false);
});

test('verification note ontbreekt bij verified en staat bij waiting_client', function () {
    $builder = app(AccessInstructionBuilder::class);

    $verified = ProfielbeheerCase::factory()->create([
        'profile_presence' => 'heeft_profiel',
        'verification_status' => VerificationStatus::Verified,
        'access_route' => 'request_access',
    ]);
    $waiting = ProfielbeheerCase::factory()->create([
        'profile_presence' => 'niet_geclaimd',
        'verification_status' => VerificationStatus::WaitingClient,
        'access_route' => 'claim_then_manager',
    ]);

    $verifiedInstructions = $builder->forCase($verified);
    $waitingInstructions = $builder->forCase($waiting);

    expect($verifiedInstructions['verification_note'])->toBeNull()
        ->and($verifiedInstructions['screenshots'])->toBe([])
        ->and($verifiedInstructions['success'])->toContain('‘In behandeling’')
        ->and($verifiedInstructions['success'])->not->toContain('IN BEHANDELING')
        ->and($waitingInstructions['verification_note'])->toContain('‘Geverifieerd worden’')
        ->and($waitingInstructions['help_url'])->toContain('support.google.com/business');
});

test('toegangsscherm toont Uitleg van Google zonder TODO-placeholders', function () {
    $case = ProfielbeheerCase::factory()->create([
        'profile_presence' => 'heeft_profiel',
        'verification_status' => VerificationStatus::Verified,
        'access_route' => 'request_access',
        'accepted_at' => now(),
        'terms_confirmed_at' => now(),
        'confirmed_fields' => [
            '_website_confirmed' => true,
            '_no_website_done' => true,
        ],
    ]);

    Livewire::withQueryParams(['stap' => 'toegang'])
        ->test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->assertSet('screen', 'access')
        ->assertSee('Uitleg van Google', false)
        ->assertSee('Lukt het niet?', false)
        ->assertDontSee('TODO:', false)
        ->assertDontSee('Staat bij je profiel', false);
});

test('gelukt-scherm belooft geen mail en heeft Laat zien hoe', function () {
    $case = ProfielbeheerCase::factory()->create([
        'website_url' => null,
        'accepted_at' => now(),
        'terms_confirmed_at' => now(),
        'confirmed_fields' => [
            '_website_confirmed' => true,
            '_no_website_done' => true,
        ],
    ]);

    Livewire::test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->assertSet('screen', 'done')
        ->assertSee('Gelukt, bedankt', false)
        ->assertSee('De volgende stap is mij toegang geven tot je Google-profiel.', false)
        ->assertDontSee('Je krijgt zo een mail', false)
        ->assertSee('Laat zien hoe', false)
        ->assertSee('Lukt het niet?', false);
});

test('bijna klaar heeft Lukt het niet zonder Liever bellen op de kaart', function () {
    $case = ProfielbeheerCase::factory()->create([
        'trial_months' => 0,
        'website_url' => null,
        'confirmed_fields' => [
            '_website_confirmed' => true,
            '_no_website_done' => true,
            '_decisions' => [
                'company' => 'ok',
                'work' => 'ok',
                'where_when' => 'ok',
            ],
        ],
    ]);

    Livewire::test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->set('screen', 'agreement')
        ->assertSeeHtml('data-testid="lukt-het-niet"')
        ->assertDontSee('Liever bellen?', false)
        ->assertSee('Bel me liever', false);
});
