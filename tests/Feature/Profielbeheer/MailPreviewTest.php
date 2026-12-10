<?php

declare(strict_types=1);

use App\Domains\Profielbeheer\Support\MailTemplateRenderer;

beforeEach(function () {
    config(['profielbeheer.internal_token' => 'test-internal-token-pb']);
});

test('mail preview index en html eisen bearer en serveren jamie aanbod', function () {
    $this->getJson('/internal/profielbeheer/mail-previews')->assertUnauthorized();

    $this->withToken('test-internal-token-pb')
        ->getJson('/internal/profielbeheer/mail-previews')
        ->assertOk()
        ->assertJsonPath('missing', [])
        ->assertJsonStructure(['previews']);

    $this->withToken('test-internal-token-pb')
        ->get('/internal/profielbeheer/mail-previews/jamie-aanbod.html')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/html; charset=UTF-8')
        ->assertSee('Jamie', false)
        ->assertSee('twee maanden', false)
        ->assertDontSee('PROFIELBEHEER_INTERNAL_TOKEN', false);

    $this->withToken('test-internal-token-pb')
        ->get('/internal/profielbeheer/mail-previews/jamie-aanbod.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSee('Jamie', false);
});

test('jamie toegang-preview markeert send skipped wanneer access al klaar is', function () {
    $index = json_decode((string) file_get_contents(resource_path('profielbeheer/mail-previews/index.json')), true);
    $jamieToegang = collect($index['previews'] ?? [])->firstWhere('name', 'jamie-toegang');

    expect($jamieToegang)->not->toBeNull()
        ->and($jamieToegang['status'] ?? null)->toBe('present_send_skipped');

    $html = (string) file_get_contents(resource_path('profielbeheer/mail-previews/jamie-toegang.html'));
    $txt = (string) file_get_contents(resource_path('profielbeheer/mail-previews/jamie-toegang.txt'));

    expect($html)->toContain('send:skipped')
        ->and($txt)->toContain('SEND: SKIPPED')
        ->and($html)->not->toContain('/profielbeheer/')
        ->and($txt)->not->toContain('/profielbeheer/');
});

test('mail template renderer vult trial en no-trial aanbod', function () {
    $renderer = app(MailTemplateRenderer::class);
    $raw = (string) file_get_contents(resource_path('profielbeheer/mail-templates/mail/aanbod.txt'));

    $jamie = $renderer->render($raw, [
        'voornaam' => 'Jamie',
        'jamie_openingsregel' => true,
        'trial_months' => 2,
        'formulier_url' => 'https://example.test/p/jamie',
    ]);
    $kwast = $renderer->render($raw, [
        'voornaam' => 'Mark',
        'trial_months' => 0,
        'formulier_url' => 'https://example.test/p/kwast',
    ]);

    expect($jamie['subject'])->toContain('twee maanden gratis')
        ->and($jamie['body'])->toContain('twee maanden')
        ->and($jamie['body'])->toContain('reviewkaart')
        ->and($jamie['html'])->toContain('class="btn"')
        ->and($jamie['html'])->toContain('min-height:44px')
        ->and($kwast['body'])->toContain('€79')
        ->and($kwast['body'])->toContain('Google-bedrijfsprofiel')
        ->and($kwast['body'])->not->toContain('gratis')
        ->and($kwast['html'])->toContain('Mark')
        ->and($kwast['plain'])->toContain('Groet,')
        ->and($kwast['plain'])->toContain('Joris');
});

test('committed mail preview html en txt bestanden bestaan', function () {
    $required = [
        'jamie-aanbod',
        'de-kwast-aanbod',
        'de-kwast-start-brief',
        'jamie-toegang',
        'jamie-toegang-dag2',
        'jamie-toegang-dag5',
        'jamie-maandelijks',
        'jamie-fotos',
        'jamie-einde-proef',
        'de-kwast-toegang-dag2',
        'de-kwast-maandelijks',
    ];
    foreach ($required as $name) {
        expect(is_file(resource_path('profielbeheer/mail-previews/'.$name.'.html')))->toBeTrue($name.'.html')
            ->and(is_file(resource_path('profielbeheer/mail-previews/'.$name.'.txt')))->toBeTrue($name.'.txt');
    }
});
