<?php

declare(strict_types=1);

use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Services\AccessInstructionBuilder;
use App\Domains\Profielbeheer\Support\HelpPanel;
use App\Domains\Profielbeheer\Support\MailTemplateRenderer;
use App\Livewire\Customer\ProfielbeheerFlow;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    Http::fake();
    config(['profielbeheer.internal_token' => 'test-token-pb']);
    config(['profielbeheer.notify_mail_to' => 'info@jpwebcreation.nl']);
});

test('access help timer is 180 seconds and other screens stay at 90', function () {
    expect(HelpPanel::stuckSecondsForScreen('access'))->toBe(180)
        ->and(HelpPanel::stuckSecondsForScreen('review'))->toBe(90)
        ->and(HelpPanel::stuckSecondsForScreen('agreement'))->toBe(90)
        ->and(HelpPanel::STUCK_SECONDS_ACCESS)->toBe(180);

    $case = ProfielbeheerCase::factory()->create([
        'profile_presence' => ProfilePresence::HeeftProfiel,
        'is_claimed' => true,
        'terms_confirmed_at' => now(),
        'accepted_at' => now(),
        'confirmed_fields' => [
            '_website_confirmed' => true,
            '_review_complete' => true,
        ],
    ]);

    Livewire::withQueryParams(['stap' => 'toegang'])
        ->test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->assertSet('screen', 'access')
        ->assertSet('helpStuckMs', 180_000);

    $reviewCase = ProfielbeheerCase::factory()->create([
        'website_url' => 'https://example.nl',
        'confirmed_fields' => ['_website_confirmed' => true],
    ]);

    Livewire::test(ProfielbeheerFlow::class, ['code' => $reviewCase->code])
        ->assertSet('screen', 'review')
        ->assertSet('helpStuckMs', 90_000);
});

test('onbekend done has no Laat zien hoe and uses waiting copy', function () {
    $case = ProfielbeheerCase::factory()->create([
        'profile_presence' => ProfilePresence::Onbekend,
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
        'terms_confirmed_at' => now(),
        'accepted_at' => now(),
    ]);

    Livewire::test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->assertSet('screen', 'done')
        ->assertSee('Gelukt, bedankt', false)
        ->assertSee('Ik zoek uit hoe jouw Google-profiel ervoor staat en bel je daarover. Je hoeft nu niets te doen.', false)
        ->assertDontSee('Ik heb je gegevens.', false)
        ->assertDontSee('Laat zien hoe', false)
        ->assertDontSeeHtml('data-testid="goto-access"');
});

test('onbekend access screen shows only waiting copy without route buttons', function () {
    $instructions = app(AccessInstructionBuilder::class)->forCase(
        ProfielbeheerCase::factory()->create(['profile_presence' => ProfilePresence::Onbekend])
    );

    expect($instructions['title'])->toBe('Ik zoek het voor je uit')
        ->and($instructions['intro'])->toBe('Ik kijk of je al een Google-profiel hebt en laat het je weten. Je hoeft nu niets te doen.')
        ->and($instructions['customer_idle'])->toBeTrue()
        ->and($instructions['primary']['title'])->toBe('')
        ->and($instructions['show_create_consent'])->toBeFalse();

    $case = ProfielbeheerCase::factory()->create([
        'profile_presence' => ProfilePresence::Onbekend,
        'terms_confirmed_at' => now(),
        'accepted_at' => now(),
    ]);

    Livewire::withQueryParams(['stap' => 'toegang'])
        ->test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->assertSet('screen', 'access')
        ->assertSee('Ik zoek het voor je uit', false)
        ->assertSee('Ik kijk of je al een Google-profiel hebt en laat het je weten. Je hoeft nu niets te doen.', false)
        ->assertDontSee('Heb je al een Google-bedrijfsprofiel?', false)
        ->assertDontSee('Kies één antwoord', false)
        ->assertDontSee('Nog niet binnen', false)
        ->assertDontSee('Zie je ‘Toevoegen’ niet?', false);
});

test('help bar has close control and page wrapper padding hook', function () {
    $case = ProfielbeheerCase::factory()->create([
        'website_url' => 'https://example.nl',
        'confirmed_fields' => [
            '_website_confirmed' => true,
            '_steps_tick' => ['review' => now()->subMinutes(11)->toIso8601String()],
            '_steps_seen' => ['review' => now()->subHour()->toIso8601String()],
        ],
    ]);

    Livewire::test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->assertSet('helpOpen', true)
        ->assertSeeHtml('data-testid="help-close"')
        ->assertSeeHtml('aria-label="Hulp sluiten"')
        ->assertSee('Lukt het niet? Ik help je graag.', false)
        ->assertSee('Bel me terug', false)
        ->assertSee('Stuur me een mailtje', false)
        ->call('toggleHelp')
        ->assertSet('helpOpen', false);
});

test('html access mails use Bel mij terug link not bare terugbel URL in visible text', function () {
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
        'mail/toegang-profiel-klaar.txt',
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
        $rendered = $renderer->render($raw, $data);
        expect($rendered['html'])
            ->toContain('>Bel mij terug</a>')
            ->toContain('class="text-link"')
            ->toContain('href="https://example.test/p/abc#terugbellen"')
            ->and($rendered['plain'])->toContain("https://example.test/p/abc#terugbellen\n");
        // HTML must not show the kale URL as visible link text for terugbellen.
        expect($rendered['html'])->not->toMatch('/>(https?:\/\/[^<]*#terugbellen)</');
    }
});

test('review Klopt and Aanpassen sit in one row without full-width Aanpassen', function () {
    $case = ProfielbeheerCase::factory()->create([
        'company_name' => 'Schildersbedrijf Test',
        'website_url' => 'https://example.nl',
        'confirmed_fields' => [
            '_website_confirmed' => true,
            'company_name' => 'Schildersbedrijf Test',
            'address' => 'Voorbeeldstraat 1, 1234 AB Amsterdam',
            'phone' => '06 12345678',
            'website' => 'https://example.nl',
        ],
    ]);

    $html = Livewire::test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->assertSet('screen', 'review')
        ->html();

    expect($html)->toContain('data-testid="block-actions-company"')
        ->and($html)->toContain('data-testid="ok-company"')
        ->and($html)->toContain('data-testid="edit-company"')
        ->and($html)->toContain('data-testid="skip-company"');

    // Aanpassen must not force full width (that stacked the row on 390).
    expect($html)->not->toMatch('/data-testid="edit-company"[^>]*\bw-full\b/')
        ->and($html)->toMatch('/flex flex-wrap items-center gap-2" data-testid="block-actions-company"/');
});
