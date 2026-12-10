<?php

declare(strict_types=1);

use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Services\AccessInstructionBuilder;
use App\Domains\Profielbeheer\Support\AccessMailGate;
use App\Domains\Profielbeheer\Support\AgencyCreateConsent;
use App\Domains\Profielbeheer\Support\MailTemplateRenderer;
use App\Livewire\Customer\ProfielbeheerFlow;
use Livewire\Livewire;

test('access instructies gebruiken manager-uitnodiging als primaire claimactie', function () {
    $case = ProfielbeheerCase::factory()->create([
        'profile_presence' => ProfilePresence::HeeftProfiel,
        'access_route' => 'invite_manager',
    ]);

    $copy = app(AccessInstructionBuilder::class)->forCase($case);

    expect($copy['route'])->toBe('invite_manager')
        ->and($copy['title'])->toContain('beheerder')
        ->and($copy['intro'])->toContain('nodigt mij uit als beheerder')
        ->and($copy['intro'])->toContain('Jij blijft eigenaar van je profiel')
        ->and($copy['intro'])->toContain('Ik krijg alleen toegang om het bij te houden')
        ->and($copy['intro'])->not->toContain('Je hebt je wachtwoord niet nodig')
        ->and($copy['intro'])->not->toContain('Goedkeuren')
        ->and($copy['intro'])->not->toMatch('/kies.*(Eigenaar|eigenaar).*Beheerder/iu')
        ->and($copy['manager_role_note'])->toBeNull()
        ->and($copy['primary']['steps'][0] ?? '')->toContain('Google-account')
        ->and(implode(' ', $copy['primary']['steps']))->toContain('Beheerder')
        ->and(implode(' ', $copy['primary']['steps']))->toContain('Uitnodigen')
        ->and(implode(' ', $copy['primary']['steps']))->not->toContain('Goedkeuren')
        ->and(implode(' ', $copy['primary']['steps']))->not->toContain('Eigenaar')
        ->and($copy['show_top_callback'])->toBeFalse()
        ->and($copy['fallback'])->toBeNull()
        ->and($copy['toevoegen_help_url'])->toBeNull();
});

test('niet-geclaimd stappen zijn 4 en zonder dubbele open-maps', function () {
    $case = ProfielbeheerCase::factory()->create([
        'profile_presence' => ProfilePresence::NietGeclaimd,
        'access_route' => 'claim_then_manager',
    ]);

    $copy = app(AccessInstructionBuilder::class)->forCase($case);
    $steps = $copy['primary']['steps'];

    expect($steps)->toHaveCount(4)
        ->and($steps[0])->toContain('Dit bedrijf claimen')
        ->and($steps[0])->toContain('Nu beheren')
        ->and($steps[0])->not->toStartWith('Open Google Maps op je telefoon')
        ->and($steps[2])->toContain('Heeft Google bevestigd')
        ->and($steps[2])->toContain('Instellingen voor bedrijfsprofiel')
        ->and($steps[3])->toContain('Uitnodigen');
});

test('niet-geclaimd toont claimstappen; geen_profiel is idle zonder top-callback', function (ProfilePresence $presence, string $route) {
    $case = ProfielbeheerCase::factory()->create([
        'profile_presence' => $presence,
        'access_route' => $route,
        'terms_confirmed_at' => now(),
        'agency_create_consent_at' => $presence === ProfilePresence::GeenProfiel ? now() : null,
        'agency_create_consent_text' => $presence === ProfilePresence::GeenProfiel
            ? AgencyCreateConsent::TEXT
            : null,
        'confirmed_fields' => ['_agency_create_ok' => true],
    ]);

    $copy = app(AccessInstructionBuilder::class)->forCase($case);

    expect($copy['show_top_callback'])->toBeFalse()
        ->and($copy['route'])->toBe($route);

    if ($presence === ProfilePresence::NietGeclaimd) {
        expect(implode(' ', $copy['primary']['steps']))->toContain('Uitnodigen');
    } else {
        expect($copy['customer_idle'])->toBeTrue()
            ->and($copy['intro'])->toContain('Ik maak je Google-profiel voor je aan')
            ->and($copy['show_create_consent'])->toBeFalse();
    }
})->with([
    [ProfilePresence::NietGeclaimd, 'claim_then_manager'],
    [ProfilePresence::GeenProfiel, 'agency_create_client_owner'],
]);

test('heeft_profiel toont geen aparte toevoegen-uitleg meer', function () {
    $case = ProfielbeheerCase::factory()->create([
        'profile_presence' => ProfilePresence::HeeftProfiel,
        'access_route' => 'invite_manager',
    ]);

    $copy = app(AccessInstructionBuilder::class)->forCase($case);

    expect($copy['toevoegen_help_url'])->toBeNull()
        ->and($copy['toevoegen_help_label'])->toBeNull()
        ->and(implode(' ', $copy['primary']['steps']))->not->toContain('Gebruikers');
});

test('access-mails blijven achterwege zodra toegang in de case staat', function () {
    $case = ProfielbeheerCase::factory()->create([
        'access_status' => [
            'manager_confirmed' => true,
            'manager_confirmed_at' => '2026-11-29T00:00:00+01:00',
            'gbp' => [
                'received' => true,
                'received_at' => '2026-11-29T00:00:00+01:00',
            ],
        ],
    ]);

    expect(AccessMailGate::shouldSend($case))->toBeFalse()
        ->and(AccessMailGate::accessStepDone($case))->toBeTrue();
});

test('jamie-persona zet access_status zodat access-mails en -stap worden overgeslagen', function () {
    $status = config('profielbeheer.personas.jamie.access_status');

    expect($status)->toBeArray()
        ->and($status['manager_confirmed'] ?? false)->toBeTrue()
        ->and($status['manager_confirmed_at'] ?? null)->toStartWith('2026-11-29');

    $case = ProfielbeheerCase::factory()->create([
        'access_status' => $status,
    ]);

    expect(AccessMailGate::shouldSend($case))->toBeFalse()
        ->and(AccessMailGate::accessStepDone($case))->toBeTrue();
});

test('na bevestigde toegang gaat de flow naar foto’s in plaats van access', function () {
    $case = ProfielbeheerCase::factory()->create([
        'website_url' => 'https://example.nl',
        'confirmed_fields' => [
            '_website_confirmed' => true,
            '_decisions' => [
                'company' => 'ok',
                'work' => 'ok',
                'where_when' => 'ok',
            ],
        ],
        'access_status' => [
            'manager_confirmed' => true,
            'manager_confirmed_at' => '2026-11-29T00:00:00+01:00',
            'gbp' => ['received' => true],
        ],
    ]);

    Livewire::test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->call('openAccess')
        ->assertSet('screen', 'photos');
});

test('gelukt-tekst bij toegang klaar wijst naar foto’s', function () {
    $case = ProfielbeheerCase::factory()->create([
        'profile_presence' => ProfilePresence::HeeftProfiel,
        'access_status' => [
            'manager_confirmed' => true,
            'gbp' => ['received' => true],
        ],
    ]);

    Livewire::test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->set('screen', 'done')
        ->assertSee('Stuur me nu foto’s van je werk.', false)
        ->assertDontSee('De volgende stap is mij toegang geven', false);
});

test('gelukt-tekst zonder toegang noemt Google-profiel voor geen_profiel', function () {
    $case = ProfielbeheerCase::factory()->create([
        'profile_presence' => ProfilePresence::GeenProfiel,
        'access_status' => null,
    ]);

    Livewire::test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->set('screen', 'done')
        ->assertSee('De volgende stap is je Google-profiel.', false);
});

test('access mail-template is uitnodigen zonder Goedkeuren en zonder pad-profielbeheer', function () {
    $raw = (string) file_get_contents(resource_path('profielbeheer/mail-templates/mail/toegang-heeft-profiel.txt'));
    $rendered = app(MailTemplateRenderer::class)->render($raw, [
        'voornaam' => 'Jamie',
        'uitleg_url' => 'https://example.test/p/abc',
        'terugbel_url' => 'https://example.test/p/abc#terugbellen',
        'telefoon_wa' => '31621228884',
    ]);

    expect($rendered['plain'])->toContain('nodigt mij uit als beheerder')
        ->and($rendered['plain'])->not->toContain('Goedkeuren')
        ->and($rendered['plain'])->toContain('Groet,')
        ->and($rendered['plain'])->toContain('Joris')
        ->and($rendered['html'])->toContain('class="btn"')
        ->and($rendered['html'])->not->toContain('/profielbeheer/')
        ->and($rendered['plain'])->not->toContain('/profielbeheer/');
});

test('geen_profiel day0 mail is ik-vorm zonder uitnodig-stappen voor de klant', function () {
    $raw = (string) file_get_contents(resource_path('profielbeheer/mail-templates/mail/toegang-geen-profiel.txt'));
    $rendered = app(MailTemplateRenderer::class)->render($raw, [
        'voornaam' => 'Mark',
        'uitleg_url' => 'https://example.test/p/abc',
        'terugbel_url' => 'https://example.test/p/abc#terugbellen',
    ]);

    expect($rendered['plain'])->toContain('Ik maak je Google-profiel voor je aan')
        ->and($rendered['plain'])->toContain('uitnodiging van Google')
        ->and($rendered['plain'])->toContain('video of een code per post')
        ->and($rendered['plain'])->toContain('Groet,')
        ->and($rendered['plain'])->not->toContain('nodig mij uit');
});
