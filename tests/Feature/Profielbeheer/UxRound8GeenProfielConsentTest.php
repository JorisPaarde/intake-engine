<?php

declare(strict_types=1);

use App\Domains\Profielbeheer\Actions\AcceptProfielbeheerAgreement;
use App\Domains\Profielbeheer\Actions\MarkProfileCreated;
use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Services\AccessInstructionBuilder;
use App\Domains\Profielbeheer\Support\AccessMailGate;
use App\Domains\Profielbeheer\Support\AgencyCreateConsent;
use App\Domains\Profielbeheer\Support\CaseTasks;
use App\Domains\Profielbeheer\Support\MailTemplateRenderer;
use App\Livewire\Customer\ProfielbeheerFlow;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    Http::fake();
    config(['profielbeheer.internal_token' => 'test-token-pb']);
});

test('geen_profiel without consent shows checkbox and blocks confirm', function () {
    $case = ProfielbeheerCase::factory()->create([
        'profile_presence' => ProfilePresence::GeenProfiel,
        'terms_confirmed_at' => now(),
        'accepted_at' => now(),
        'agency_create_consent_at' => null,
    ]);

    Livewire::withQueryParams(['stap' => 'toegang'])
        ->test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->assertSet('screen', 'access')
        ->assertSee(AgencyCreateConsent::TEXT)
        ->assertSee(AgencyCreateConsent::BUTTON_LABEL)
        ->call('confirmAgencyCreate')
        ->assertHasErrors(['agencyCreateConsent' => AgencyCreateConsent::ERROR])
        ->assertSee(AgencyCreateConsent::ERROR)
        ->assertDispatched('focus-agency-create-consent')
        ->set('agencyCreateConsent', true)
        ->assertHasNoErrors('agencyCreateConsent');

    $case->refresh();
    expect($case->agency_create_consent_at)->toBeNull()
        ->and(CaseTasks::hasOpen($case, CaseTasks::TYPE_CREATE_PROFILE))->toBeFalse();
});

test('geen_profiel with consent checkbox creates timestamp task and day0', function () {
    $case = ProfielbeheerCase::factory()->create([
        'company_name' => 'Schildersbedrijf De Kwast',
        'profile_presence' => ProfilePresence::GeenProfiel,
        'terms_confirmed_at' => now(),
        'accepted_at' => now(),
        'agency_create_consent_at' => null,
        'confirmed_fields' => [
            'services' => "Binnen\nBuiten",
        ],
    ]);

    expect(AccessMailGate::shouldSendDay0($case))->toBeFalse();

    Livewire::withQueryParams(['stap' => 'toegang'])
        ->test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->set('agencyCreateConsent', true)
        ->call('confirmAgencyCreate')
        ->assertHasNoErrors()
        ->assertDontSee(AgencyCreateConsent::BUTTON_LABEL)
        ->assertSee('Je hoeft nu niets te doen');

    $case->refresh();
    expect($case->agency_create_consent_at)->not->toBeNull()
        ->and($case->agency_create_consent_text)->toBe(AgencyCreateConsent::TEXT)
        ->and(CaseTasks::hasOpen($case, CaseTasks::TYPE_CREATE_PROFILE))->toBeTrue()
        ->and(AccessMailGate::shouldSendDay0($case))->toBeTrue();

    $this->withToken('test-token-pb')
        ->getJson('/internal/profielbeheer/dagbord')
        ->assertOk()
        ->assertJsonPath('open_tasks.0.type', 'create_profile')
        ->assertJsonPath('open_tasks.0.agency_create_consent_text', AgencyCreateConsent::TEXT)
        ->assertJsonPath('open_tasks.0.data.agency_create_consent_version', AgencyCreateConsent::VERSION);

    $this->withToken('test-token-pb')
        ->getJson('/profielbeheer/'.$case->code.'/status.json')
        ->assertOk()
        ->assertJsonPath('agency_create_consent_text', AgencyCreateConsent::TEXT);
});

test('other routes do not require agency create consent', function () {
    foreach ([ProfilePresence::HeeftProfiel, ProfilePresence::NietGeclaimd] as $presence) {
        $case = ProfielbeheerCase::factory()->create([
            'profile_presence' => $presence,
            'terms_confirmed_at' => now(),
            'accepted_at' => now(),
            'is_claimed' => $presence === ProfilePresence::HeeftProfiel,
        ]);

        $copy = app(AccessInstructionBuilder::class)->forCase($case);
        expect($copy['show_create_consent'])->toBeFalse()
            ->and($copy['create_consent_text'])->toBeNull()
            ->and($copy['verification_video'])->toBeNull();

        Livewire::withQueryParams(['stap' => 'toegang'])
            ->test(ProfielbeheerFlow::class, ['code' => $case->code])
            ->assertDontSee(AgencyCreateConsent::TEXT)
            ->assertDontSee(AgencyCreateConsent::BUTTON_LABEL);
    }
});

test('profile-created access and mail include verification video steps', function () {
    $case = ProfielbeheerCase::factory()->create([
        'profile_presence' => ProfilePresence::GeenProfiel,
        'terms_confirmed_at' => now(),
        'accepted_at' => now(),
        'agency_create_consent_at' => now(),
        'agency_create_consent_text' => AgencyCreateConsent::TEXT,
    ]);
    CaseTasks::ensureCreateProfileTask($case);
    app(MarkProfileCreated::class)->handle($case->fresh());
    $case->refresh();

    $copy = app(AccessInstructionBuilder::class)->forCase($case);
    expect($copy['title'])->toBe('Je Google-profiel staat klaar')
        ->and($copy['intro'])->toBe('Ik blijf beheerder, zodat ik het bij kan houden.')
        ->and($copy['primary']['title'])->toBe('Je doet twee dingen:')
        ->and($copy['primary']['steps'])->toBe([
            'Accepteer de uitnodiging van Google om eigenaar te worden. Tik in de mail van Google op Accepteren.',
            'Maak de verificatievideo.',
        ])
        ->and($copy['waiting_message'])->toBeNull()
        ->and($copy['closing_message'])->toBe('Klaar met de video? Dan hoef je niets meer te doen. Google kijkt je video na. Ik houd het voor je in de gaten en laat het je weten.')
        ->and($copy['closing_message'])->not->toContain('werkdag')
        ->and($copy['show_access_status'])->toBeFalse()
        ->and($copy['verification_video'])->not->toBeNull()
        ->and($copy['verification_video']['title'])->toBe('Zo maak je de verificatievideo')
        ->and($copy['verification_video']['steps'][0])->toContain('Nu laten verifiëren')
        ->and($copy['verification_video']['steps'][0])->toContain('Zakelijke video')
        ->and($copy['verification_video']['steps'][1])->toContain('30 seconden')
        ->and($copy['verification_video']['steps'][2])->toContain('straatnaambord')
        ->and($copy['verification_video']['steps'][3])->toContain('Geen gezichten')
        ->and($copy['verification_video']['help_label'])->toBe('Uitleg van Google')
        ->and($copy['verification_video']['help_url'])->toBe('https://support.google.com/business/answer/14271705');

    Livewire::withQueryParams(['stap' => 'toegang'])
        ->test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->assertSee('Je Google-profiel staat klaar')
        ->assertDontSee('Ik maak je Google-profiel aan')
        ->assertDontSee('Nog niet binnen')
        ->assertSee('Je doet twee dingen:')
        ->assertSee('Accepteer de uitnodiging van Google om eigenaar te worden. Tik in de mail van Google op Accepteren.')
        ->assertSee('Maak de verificatievideo.')
        ->assertSee('Ik blijf beheerder, zodat ik het bij kan houden.')
        ->assertSee('Zo maak je de verificatievideo')
        ->assertSeeHtml('list-[lower-alpha]')
        ->assertSee('Nu laten verifiëren')
        ->assertSee('straatnaambord')
        ->assertSee('Minstens 30 seconden')
        ->assertSee('Klaar met de video? Dan hoef je niets meer te doen.')
        ->assertDontSee('5 werkdagen')
        ->assertSee('Lukt het niet?')
        ->assertSee('Uitleg van Google');

    $rendered = app(MailTemplateRenderer::class)->render(
        (string) file_get_contents(resource_path('profielbeheer/mail-templates/mail/toegang-profiel-klaar.txt')),
        [
            'voornaam' => 'Mark',
            'uitleg_url' => 'https://example.test/p/abc?stap=toegang',
            'terugbel_url' => 'https://example.test/p/abc#terugbellen',
            'telefoon' => '06 21 22 88 84',
        ]
    );
    expect($rendered['plain'])->toContain('Hoi Mark,')
        ->and($rendered['plain'])->not->toMatch('/Hoi Mark,\s*\n\s*Je Google-profiel staat klaar\./')
        ->and($rendered['plain'])->toContain('Ik blijf beheerder, zodat ik het bij kan houden.')
        ->and($rendered['plain'])->toContain('Je doet twee dingen:')
        ->and($rendered['plain'])->toContain('Tik in de mail van Google op Accepteren.')
        ->and($rendered['plain'])->toContain('Zo maak je de verificatievideo')
        ->and($rendered['plain'])->toContain('a) Open je bedrijfsprofiel')
        ->and($rendered['plain'])->toContain('b) Minstens 30 seconden')
        ->and($rendered['plain'])->toContain('c) Laat drie dingen zien')
        ->and($rendered['plain'])->toContain('d) Geen gezichten')
        ->and($rendered['plain'])->not->toContain('1. Open je bedrijfsprofiel')
        ->and($rendered['plain'])->toContain('Nu laten verifiëren')
        ->and($rendered['plain'])->toContain('straatnaambord')
        ->and($rendered['plain'])->toContain('Klaar met de video? Dan hoef je niets meer te doen. Google kijkt je video na. Ik houd het voor je in de gaten en laat het je weten.')
        ->and($rendered['plain'])->not->toContain('werkdag')
        ->and(substr_count($rendered['plain'], 'uitnodiging van Google om eigenaar te worden'))->toBe(1)
        ->and($rendered['plain'])->toContain("https://support.google.com/business/answer/14271705\n")
        ->and($rendered['html'])->toContain('>Uitleg van Google</a>')
        ->and($rendered['html'])->toContain('a) Open je bedrijfsprofiel')
        ->and($rendered['html'])->not->toMatch('/>(https?:\/\/support\.google\.com[^<]*)</');
});

test('geen_profiel consent screen keeps create title', function () {
    $case = ProfielbeheerCase::factory()->create([
        'profile_presence' => ProfilePresence::GeenProfiel,
        'terms_confirmed_at' => now(),
        'accepted_at' => now(),
        'agency_create_consent_at' => null,
    ]);

    $copy = app(AccessInstructionBuilder::class)->forCase($case);
    expect($copy['title'])->toBe('Ik maak je Google-profiel aan')
        ->and($copy['verification_video'])->toBeNull()
        ->and($copy['closing_message'])->toBeNull();

    Livewire::withQueryParams(['stap' => 'toegang'])
        ->test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->assertSee('Ik maak je Google-profiel aan')
        ->assertDontSee('Je Google-profiel staat klaar');
});

test('agreement alone does not create create_profile without consent', function () {
    $case = ProfielbeheerCase::factory()->create([
        'profile_presence' => ProfilePresence::GeenProfiel,
        'accepted_at' => null,
        'terms_confirmed_at' => null,
        'agency_create_consent_at' => null,
    ]);

    app(AcceptProfielbeheerAgreement::class)->handle($case);
    $case->refresh();

    expect(CaseTasks::hasOpen($case, CaseTasks::TYPE_CREATE_PROFILE))->toBeFalse()
        ->and(AccessMailGate::shouldSendDay0($case))->toBeFalse();
});
