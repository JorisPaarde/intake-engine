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
    config(['profielbeheer.manager_email' => 'info@jpwebcreation.nl']);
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

test('verification note ontbreekt bij verified; claim/create zetten verificatie in stappen', function () {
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
    $create = ProfielbeheerCase::factory()->create([
        'profile_presence' => 'geen_profiel',
        'verification_status' => VerificationStatus::WaitingClient,
        'access_route' => 'agency_create_client_owner',
        'terms_confirmed_at' => now(),
    ]);

    $verifiedInstructions = $builder->forCase($verified);
    $waitingInstructions = $builder->forCase($waiting);
    $createInstructions = $builder->forCase($create);

    expect($verifiedInstructions['verification_note'])->toBeNull()
        ->and($verifiedInstructions['screenshots'])->toBe([])
        ->and($verifiedInstructions['success'])->toContain('‘In behandeling’')
        ->and($verifiedInstructions['help_label'])->toBe('Zo voeg je iemand toe')
        ->and($verifiedInstructions['help_url'])->toContain('3403100')
        ->and($waitingInstructions['verification_note'])->toBeNull()
        ->and(implode(' ', $waitingInstructions['primary']['steps']))->toContain('Dit bedrijf claimen')
        ->and(implode(' ', $waitingInstructions['primary']['steps']))->not->toContain('Eigenaar worden')
        ->and(implode(' ', $waitingInstructions['primary']['steps']))->not->toContain('Claim dit bedrijf')
        ->and($waitingInstructions['help_label'])->toBe('Zo claim je je bedrijf')
        ->and($waitingInstructions['help_url'])->toContain('2911778')
        ->and($waitingInstructions['show_top_callback'])->toBeTrue()
        ->and($createInstructions['verification_note'])->toBeNull()
        ->and($createInstructions['intro'])->toContain('bevestigt dat het jouw bedrijf is')
        ->and($createInstructions['intro'])->not->toContain('rondt de verificatie af')
        ->and(implode(' ', $createInstructions['primary']['steps']))->toContain('Mensen en toegang')
        ->and(implode(' ', $createInstructions['primary']['steps']))->not->toContain('Daarna kan ik')
        ->and($createInstructions['help_label'])->toBe('Zo maak je een bedrijfsprofiel aan')
        ->and($createInstructions['show_create_consent'])->toBeFalse();
});

test('toegangsscherm toont route-specifieke Google-link en Bel mij terug bij claim', function () {
    $case = ProfielbeheerCase::factory()->create([
        'profile_presence' => 'niet_geclaimd',
        'verification_status' => VerificationStatus::WaitingClient,
        'access_route' => 'claim_then_manager',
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
        ->assertSee('Zo claim je je bedrijf', false)
        ->assertSee('Liever dat ik het met je doe?', false)
        ->assertSee('Bel mij terug', false)
        ->assertSee('Dit bedrijf claimen', false)
        ->assertDontSee('Eigenaar worden', false)
        ->assertDontSee('TODO:', false)
        ->assertDontSeeHtml('data-testid="lukt-het-niet"')
        ->assertDontSeeHtml('data-testid="bel-me-liever"');
});

test('geclaimd toegangsscherm legt Beheerder uit en heeft Toevoegen-callback', function () {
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
        ->assertSee('Een beheerder kan je profiel aanpassen, maar het niet verwijderen.', false)
        ->assertSee('Zo voeg je iemand toe', false)
        ->assertSeeHtml('data-testid="toevoegen-callback"')
        ->assertSee('Zie je ‘Toevoegen’ niet?', false)
        ->assertDontSee('TODO:', false)
        ->assertDontSee('Staat bij je profiel', false);
});

test('de kwast zonder terms toont akkoordknop; met terms de stappen', function () {
    $builder = app(AccessInstructionBuilder::class);

    $without = ProfielbeheerCase::factory()->create([
        'profile_presence' => 'geen_profiel',
        'terms_confirmed_at' => null,
        'confirmed_fields' => [],
    ]);
    $with = ProfielbeheerCase::factory()->create([
        'profile_presence' => 'geen_profiel',
        'terms_confirmed_at' => now(),
    ]);

    expect($builder->forCase($without)['show_create_consent'])->toBeTrue()
        ->and($builder->forCase($without)['create_consent_label'])->toBe('Ja, maak mijn profiel aan')
        ->and($builder->forCase($without)['primary']['steps'])->toBe([])
        ->and($builder->forCase($with)['show_create_consent'])->toBeFalse()
        ->and($builder->forCase($with)['primary']['steps'])->not->toBeEmpty();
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
