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

test('access steps only offer Beheerder never Eigenaar as choosable role', function () {
    foreach ([
        ProfilePresence::HeeftProfiel,
        ProfilePresence::NietGeclaimd,
        ProfilePresence::GeenProfiel,
    ] as $presence) {
        $copy = app(AccessInstructionBuilder::class)->forCase(
            ProfielbeheerCase::factory()->create(['profile_presence' => $presence])
        );

        $blob = strtolower(implode("\n", [
            $copy['intro'],
            $copy['manager_role_note'] ?? '',
            $copy['primary']['title'],
            $copy['primary']['body'],
            ...$copy['primary']['steps'],
            ...(($copy['fallback']['steps'] ?? []) ?: []),
        ]));

        expect($blob)->not->toMatch('/kies[^.\n]{0,40}eigenaar/iu')
            ->and($blob)->not->toContain('primaire eigenaar kiezen')
            ->and($blob)->not->toContain('eigenaar of beheerder');

        if ($presence !== ProfilePresence::GeenProfiel) {
            expect($blob)->toContain('beheerder');
            expect(implode(' ', $copy['primary']['steps']))->toContain('Beheerder');
        } else {
            expect($copy['intro'])->toContain('Jij wordt eigenaar')
                ->and($copy['intro'])->toContain('Ik blijf beheerder')
                ->and($copy['intro'])->not->toContain('voeg jou toe als beheerder');
        }
    }
});

test('all access mail templates use Beheerder and never offer Eigenaar as role choice', function () {
    $renderer = app(MailTemplateRenderer::class);
    $data = [
        'voornaam' => 'Jamie',
        'uitleg_url' => 'https://example.test/p/abc',
        'terugbel_url' => 'https://example.test/p/abc#terugbellen',
        'opzeg_url' => 'https://example.test/p/abc#opzeggen',
        'doorgaan_url' => 'https://example.test/p/abc',
        'review_link' => 'https://g.page/r/voorbeeld',
        'telefoon' => '06 21 22 88 84',
        'info_email' => 'info@jpwebcreation.nl',
        'maand' => 'november',
        'cta_label' => 'Stuur foto’s',
        'cta_url' => 'https://example.test/p/abc?stap=fotos',
        'prijs_maand_excl' => '€79',
        'btw' => 'excl. btw',
        'factuur_start' => '1 januari',
    ];

    $files = [
        'mail/toegang-heeft-profiel.txt',
        'mail/toegang-niet-geclaimd.txt',
        'mail/toegang-geen-profiel.txt',
        'mail/toegang-profiel-klaar.txt',
        'mail/toegang.txt',
        'reminders/toegang-heeft-profiel-dag2.txt',
        'reminders/toegang-heeft-profiel-dag5.txt',
        'reminders/toegang-niet-geclaimd-dag2.txt',
        'reminders/toegang-niet-geclaimd-dag5.txt',
        'reminders/toegang-geen-profiel-dag2.txt',
        'reminders/toegang-geen-profiel-dag5.txt',
        'reminders/toegang-dag2.txt',
        'reminders/toegang-dag5.txt',
        'reminders/toegang-dag2-request-access.txt',
        'reminders/toegang-dag5-request-access.txt',
    ];

    foreach ($files as $rel) {
        $raw = (string) file_get_contents(resource_path('profielbeheer/mail-templates/'.$rel));
        $rendered = $renderer->render($raw, $data);
        $plain = $rendered['plain'];
        $html = $rendered['html'];

        expect($plain)->not->toMatch('/kies[^.\n]{0,40}[Ee]igenaar/')
            ->and($html)->not->toMatch('/kies[^.<]{0,40}[Ee]igenaar/')
            ->and($plain)->not->toContain('Eigenaar of beheerder')
            ->and($html)->not->toContain('Eigenaar of beheerder');

        if (str_contains($rel, 'geen-profiel') || str_contains($rel, 'profiel-klaar')) {
            // Agency creates the profile; customer accepts owner invite; Joris stays beheerder.
            expect($plain)->toContain('eigenaar')
                ->and($plain)->toContain('beheerder')
                ->and($plain)->not->toContain('voeg jou toe als beheerder');
        } else {
            expect($plain)->toContain('Beheerder')
                ->and($plain)->toContain('beheerder');
        }

        // HTML must not show kale terugbel/opzeg URLs as link text.
        expect($html)->not->toMatch('/>(https?:\/\/[^<]*#terugbellen)</')
            ->and($html)->not->toMatch('/>(https?:\/\/[^<]*#opzeggen)</');
    }
});

test('html non-access mails use Liever stoppen and Opzeggen link text', function () {
    $renderer = app(MailTemplateRenderer::class);
    $data = [
        'voornaam' => 'Jamie',
        'opzeg_url' => 'https://example.test/p/abc#opzeggen',
        'doorgaan_url' => 'https://example.test/p/abc',
        'review_link' => 'https://g.page/r/voorbeeld',
        'telefoon' => '06 21 22 88 84',
        'maand' => 'november',
        'cta_label' => 'Stuur foto’s',
        'cta_url' => 'https://example.test/p/abc?stap=fotos',
        'prijs_maand_excl' => '€79',
        'btw' => 'excl. btw',
        'factuur_start' => '1 januari',
        'samenvatting_werk' => 'twee berichten',
    ];

    $einde = $renderer->render(
        (string) file_get_contents(resource_path('profielbeheer/mail-templates/mail/einde-proef.txt')),
        $data
    );
    expect($einde['html'])->toContain('>Liever stoppen?</a>')
        ->and($einde['plain'])->toContain("https://example.test/p/abc#opzeggen\n");

    $maand = $renderer->render(
        (string) file_get_contents(resource_path('profielbeheer/mail-templates/mail/maandelijks.txt')),
        $data
    );
    expect($maand['html'])->toContain('>Opzeggen</a>')
        ->and($maand['html'])->toContain('>Reviewlink</a>')
        ->and($maand['html'])->not->toMatch('/>(https?:\/\/g\.page[^<]*)</');
});

test('helpStuckMs becomes 180000 after Livewire screen switch to access', function () {
    $case = ProfielbeheerCase::factory()->create([
        'profile_presence' => ProfilePresence::HeeftProfiel,
        'is_claimed' => true,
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
        'access_status' => [
            'gbp' => ['received' => false, 'requested_at' => now()->toIso8601String()],
        ],
    ]);

    $component = Livewire::test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->assertSet('screen', 'done')
        ->assertSet('helpStuckMs', 90_000)
        ->call('openAccess')
        ->assertSet('screen', 'access')
        ->assertSet('helpStuckMs', 180_000);

    expect(HelpPanel::stuckSecondsForScreen('access'))->toBe(180)
        ->and($component->get('helpStuckMs'))->toBe(180_000);

    Livewire::withQueryParams(['stap' => 'toegang'])
        ->test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->assertSet('screen', 'access')
        ->assertSet('helpStuckMs', 180_000);
});
