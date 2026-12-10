<?php

declare(strict_types=1);

use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Services\AccessInstructionBuilder;
use App\Domains\Profielbeheer\Support\AgencyCreateConsent;
use App\Domains\Profielbeheer\Support\CaseTasks;
use App\Domains\Profielbeheer\Support\HelpPanel;
use App\Domains\Profielbeheer\Support\MailTemplateRenderer;
use App\Livewire\Customer\ProfielbeheerFlow;
use App\Mail\ProfielbeheerAccessMail;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    Http::fake();
    config(['profielbeheer.internal_token' => 'test-token-pb']);
    config(['profielbeheer.notify_mail_to' => 'info@jpwebcreation.nl']);
});

test('help timer is 90s for review/route/agreement and 180s for access', function () {
    expect(HelpPanel::stuckSecondsForScreen('review'))->toBe(90)
        ->and(HelpPanel::stuckSecondsForScreen('profile_question'))->toBe(90)
        ->and(HelpPanel::stuckSecondsForScreen('claim_question'))->toBe(90)
        ->and(HelpPanel::stuckSecondsForScreen('agreement'))->toBe(90)
        ->and(HelpPanel::stuckSecondsForScreen('access'))->toBe(180);
});

test('page load alone does not mark seen; first tick does', function () {
    $case = ProfielbeheerCase::factory()->create([
        'website_url' => 'https://example.nl',
        'confirmed_fields' => ['_website_confirmed' => true],
    ]);

    Livewire::test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->assertSet('helpOpen', false);

    expect(HelpPanel::wasSeen($case->fresh(), 'review'))->toBeFalse()
        ->and(HelpPanel::lastTickAt($case->fresh(), 'review'))->toBeNull();

    Livewire::test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->call('recordCustomerTick');

    expect(HelpPanel::wasSeen($case->fresh(), 'review'))->toBeTrue()
        ->and(HelpPanel::lastTickAt($case->fresh(), 'review'))->not->toBeNull();
});

test('return help opens only when last tick was more than 10 minutes ago', function () {
    $case = ProfielbeheerCase::factory()->create([
        'website_url' => 'https://example.nl',
        'confirmed_fields' => [
            '_website_confirmed' => true,
            '_steps_seen' => ['review' => now()->subHour()->toIso8601String()],
            '_steps_tick' => ['review' => now()->subMinutes(11)->toIso8601String()],
        ],
    ]);

    Livewire::test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->assertSet('screen', 'review')
        ->assertSet('helpOpen', true);

    $caseRecent = ProfielbeheerCase::factory()->create([
        'website_url' => 'https://example.nl',
        'confirmed_fields' => [
            '_website_confirmed' => true,
            '_steps_seen' => ['review' => now()->subMinutes(2)->toIso8601String()],
            '_steps_tick' => ['review' => now()->subMinutes(2)->toIso8601String()],
        ],
    ]);

    Livewire::test(ProfielbeheerFlow::class, ['code' => $caseRecent->code])
        ->assertSet('helpOpen', false);
});

test('geen_profiel access has no timer or return help', function () {
    $case = ProfielbeheerCase::factory()->create([
        'profile_presence' => ProfilePresence::GeenProfiel,
        'terms_confirmed_at' => now()->subHour(),
        'accepted_at' => now()->subHour(),
        'confirmed_fields' => [
            '_steps_tick' => ['access' => now()->subHour()->toIso8601String()],
            '_steps_seen' => ['access' => now()->subHour()->toIso8601String()],
        ],
        'access_status' => [
            'gbp' => [
                'received' => false,
                'requested_at' => now()->subHour()->toIso8601String(),
            ],
        ],
    ]);

    expect(HelpPanel::timerAllowed($case, 'access'))->toBeFalse();

    Livewire::withQueryParams(['stap' => 'toegang'])
        ->test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->assertSet('screen', 'access')
        ->assertSet('helpOpen', false)
        ->assertSet('helpStuckMs', 180_000)
        ->call('openHelpFromTimer')
        ->assertSet('helpOpen', false);
});

test('akkoord vinkje: first fail is error only, second opens help', function () {
    $case = ProfielbeheerCase::factory()->create([
        'website_url' => 'https://example.nl',
        'confirmed_fields' => [
            '_website_confirmed' => true,
            '_review_complete' => true,
            '_decisions' => [
                'company' => 'ok',
                'work' => 'ok',
                'where_when' => 'ok',
            ],
        ],
    ]);

    Livewire::test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->set('screen', 'agreement')
        ->set('termsAccepted', false)
        ->call('acceptOffer')
        ->assertHasErrors('termsAccepted')
        ->assertSee('Vink dit aan om te starten.')
        ->assertSet('helpOpen', false)
        ->call('acceptOffer')
        ->assertHasErrors('termsAccepted')
        ->assertSet('helpOpen', true);
});

test('weet ik niet on route and claim goes to review with route_unknown task and no auto help', function () {
    $routeCase = ProfielbeheerCase::factory()->create([
        'profile_presence' => ProfilePresence::Onbekend,
        'website_url' => 'https://example.nl',
        'confirmed_fields' => ['_website_confirmed' => true],
    ]);

    Livewire::test(ProfielbeheerFlow::class, ['code' => $routeCase->code])
        ->assertSet('screen', 'profile_question')
        ->call('answerUnknownProfile')
        ->assertSet('screen', 'review')
        ->assertSet('helpOpen', false)
        ->assertSet('routeUnknownNote', 'Geen probleem. Ik zoek het voor je uit. Jij kunt gewoon verder.')
        ->assertSee('Geen probleem. Ik zoek het voor je uit. Jij kunt gewoon verder.');

    expect(CaseTasks::hasOpen($routeCase->fresh(), CaseTasks::TYPE_ROUTE_UNKNOWN))->toBeTrue()
        ->and($routeCase->fresh()->profile_presence)->toBe(ProfilePresence::Onbekend);

    $claimCase = ProfielbeheerCase::factory()->create([
        'profile_presence' => ProfilePresence::HeeftProfiel,
        'is_claimed' => null,
        'website_url' => 'https://example.nl',
        'confirmed_fields' => ['_website_confirmed' => true],
    ]);

    Livewire::test(ProfielbeheerFlow::class, ['code' => $claimCase->code])
        ->assertSet('screen', 'claim_question')
        ->assertSee('Beheren betekent: jij kunt inloggen')
        ->call('answerUnknownClaim')
        ->assertSet('screen', 'review')
        ->assertSet('helpOpen', false)
        ->assertSee('Geen probleem. Ik zoek het voor je uit. Jij kunt gewoon verder.');

    expect(CaseTasks::hasOpen($claimCase->fresh(), CaseTasks::TYPE_ROUTE_UNKNOWN))->toBeTrue();

    $this->withToken('test-token-pb')
        ->getJson('/internal/profielbeheer/tasks')
        ->assertOk()
        ->assertJsonFragment(['label' => CaseTasks::LABEL_ROUTE_UNKNOWN]);
});

test('route switch not mine shows status and resends claim access mail when heeft_profiel mail was due', function () {
    Mail::fake();

    $case = ProfielbeheerCase::factory()->create([
        'profile_presence' => ProfilePresence::HeeftProfiel,
        'is_claimed' => true,
        'access_route' => 'invite_manager',
        'terms_confirmed_at' => now(),
        'accepted_at' => now(),
    ]);
    $case->intake->update([
        'customer_email' => 'klant@example.invalid',
        'customer_name' => 'Henk Test',
    ]);

    Livewire::withQueryParams(['stap' => 'toegang'])
        ->test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->assertSet('screen', 'access')
        ->call('markProfileNotMine')
        ->assertSet('screen', 'access')
        ->assertSet('routeSwitchStatus', 'Duidelijk. Dan claim je het eerst. Ik heb de stappen voor je aangepast.')
        ->assertSee('Duidelijk. Dan claim je het eerst. Ik heb de stappen voor je aangepast.')
        ->assertSeeHtml('role="status"');

    $case->refresh();
    expect($case->profile_presence)->toBe(ProfilePresence::NietGeclaimd)
        ->and($case->access_route)->toBe('claim_then_manager');

    Mail::assertSent(ProfielbeheerAccessMail::class, function (ProfielbeheerAccessMail $mail): bool {
        return $mail->hasTo('klant@example.invalid')
            && str_contains((string) $mail->envelope()->subject, 'claim');
    });
});

test('waiting copy for heeft_profiel and niet_geclaimd; geen_profiel keeps idle without gelukt-als', function () {
    $heeft = app(AccessInstructionBuilder::class)->forCase(
        ProfielbeheerCase::factory()->create(['profile_presence' => ProfilePresence::HeeftProfiel])
    );
    $niet = app(AccessInstructionBuilder::class)->forCase(
        ProfielbeheerCase::factory()->create(['profile_presence' => ProfilePresence::NietGeclaimd])
    );
    $geenNeedsConsent = app(AccessInstructionBuilder::class)->forCase(
        ProfielbeheerCase::factory()->create([
            'profile_presence' => ProfilePresence::GeenProfiel,
            'agency_create_consent_at' => null,
        ])
    );
    $geen = app(AccessInstructionBuilder::class)->forCase(
        ProfielbeheerCase::factory()->create([
            'profile_presence' => ProfilePresence::GeenProfiel,
            'agency_create_consent_at' => now(),
            'agency_create_consent_text' => AgencyCreateConsent::TEXT,
        ])
    );

    $waiting = 'Doe eerst de stappen hierboven. Daarna kan Google er even over doen. Ik zie het zodra het binnen is en laat het je weten.';

    expect($heeft['waiting_message'])->toBe($waiting)
        ->and($niet['waiting_message'])->toBe($waiting)
        ->and($geenNeedsConsent['waiting_message'])->toBeNull()
        ->and($geenNeedsConsent['show_create_consent'])->toBeTrue()
        ->and($geen['waiting_message'])->toBe('Je hoeft nu niets te doen. Ik regel het aanmaken en laat het je weten.')
        ->and($geen['success'])->toBe('');
});

test('plain-text access mails day 0/2/5 keep terugbel URL alone on its line', function () {
    $renderer = app(MailTemplateRenderer::class);
    $data = [
        'voornaam' => 'Jamie',
        'uitleg_url' => 'https://example.test/p/abc',
        'terugbel_url' => 'https://example.test/p/abc#terugbellen',
        'telefoon' => '06 21 22 88 84',
        'info_email' => 'info@jpwebcreation.nl',
    ];

    $files = [
        'mail/toegang-heeft-profiel.txt',
        'mail/toegang-niet-geclaimd.txt',
        'mail/toegang-geen-profiel.txt',
        'mail/toegang.txt',
        'reminders/toegang-heeft-profiel-dag2.txt',
        'reminders/toegang-niet-geclaimd-dag2.txt',
        'reminders/toegang-geen-profiel-dag2.txt',
        'reminders/toegang-dag2.txt',
        'reminders/toegang-heeft-profiel-dag5.txt',
        'reminders/toegang-niet-geclaimd-dag5.txt',
        'reminders/toegang-geen-profiel-dag5.txt',
        'reminders/toegang-dag5.txt',
    ];

    foreach ($files as $rel) {
        $raw = (string) file_get_contents(resource_path('profielbeheer/mail-templates/'.$rel));
        $plain = $renderer->render($raw, $data)['plain'];
        expect($plain)->toContain("https://example.test/p/abc#terugbellen\n")
            ->and($plain)->not->toContain('https://example.test/p/abc#terugbellen.')
            ->and($plain)->not->toMatch('/#terugbellen of bel/');
    }
});
