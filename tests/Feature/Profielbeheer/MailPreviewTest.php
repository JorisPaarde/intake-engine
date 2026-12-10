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
        ->assertSee('Je tikt alleen aan of je gegevens kloppen', false)
        ->assertDontSee('mijn gegevens', false)
        ->assertDontSee('PROFIELBEHEER_INTERNAL_TOKEN', false);

    $this->withToken('test-internal-token-pb')
        ->get('/internal/profielbeheer/mail-previews/jamie-aanbod.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSee('Jamie', false)
        ->assertSee('je gegevens kloppen', false);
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
        ->and($jamie['body'])->toContain('Je tikt alleen aan of je gegevens kloppen')
        ->and($jamie['body'])->not->toContain('mijn gegevens')
        ->and($jamie['html'])->toContain('class="btn"')
        ->and($jamie['html'])->toContain('min-height:44px')
        ->and($kwast['body'])->toContain('€79')
        ->and($kwast['body'])->toContain('Google-bedrijfsprofiel')
        ->and($kwast['body'])->not->toContain('gratis')
        ->and($kwast['html'])->toContain('Mark')
        ->and($kwast['plain'])->toContain('Groet,')
        ->and($kwast['plain'])->toContain('Joris');
});

test('fotomail jamie zonder toegang-zin en schilder met toegang-zin', function () {
    $renderer = app(MailTemplateRenderer::class);
    $raw = (string) file_get_contents(resource_path('profielbeheer/mail-templates/mail/fotos.txt'));

    $jamie = $renderer->render($raw, [
        'voornaam' => 'Jamie',
        'no_access_step' => true,
        'access_just_received' => false,
        'upload_url' => 'https://example.test/p/jamie?stap=fotos',
        'telefoon_wa' => '31621228884',
        'whatsapp_tekst' => 'foto',
    ]);
    $schilder = $renderer->render($raw, [
        'voornaam' => 'Mark',
        'access_just_received' => true,
        'upload_url' => 'https://example.test/p/kwast?stap=fotos',
        'telefoon_wa' => '31621228884',
        'whatsapp_tekst' => 'foto',
    ]);

    expect($jamie['subject'])->toBe('Stuur me foto\'s van je werk')
        ->and($jamie['body'])->toContain('Bedankt voor je ja')
        ->and($jamie['body'])->not->toContain('Je toegang is binnen')
        ->and($jamie['plain'])->toContain("Foto's uploaden:")
        ->and($jamie['plain'])->toContain('https://example.test/p/jamie?stap=fotos')
        ->and(substr_count($jamie['plain'], 'Stuur ze via WhatsApp:'))->toBe(1)
        ->and($schilder['subject'])->toContain('toegang is binnen')
        ->and($schilder['body'])->toContain('Je toegang is binnen, bedankt')
        ->and($schilder['body'])->not->toContain('gratis');
});

test('maandmail review enkelvoud en opzeg-url zonder punt', function () {
    $renderer = app(MailTemplateRenderer::class);
    $raw = (string) file_get_contents(resource_path('profielbeheer/mail-templates/mail/maandelijks.txt'));

    $one = $renderer->render($raw, [
        'voornaam' => 'Mark',
        'maand' => 'november',
        'nieuwe_reviews' => '1',
        'cta_label' => 'Stuur foto\'s',
        'cta_url' => 'https://wa.me/31621228884',
        'review_link' => 'https://g.page/r/voorbeeld',
        'opzeg_url' => 'https://example.test/p/x#opzeggen',
    ]);
    $two = $renderer->render($raw, [
        'voornaam' => 'Jamie',
        'maand' => 'november',
        'nieuwe_reviews' => '2',
        'cta_label' => 'Stuur foto\'s',
        'cta_url' => 'https://wa.me/31621228884',
        'review_link' => 'https://g.page/r/voorbeeld',
        'opzeg_url' => 'https://example.test/p/x#opzeggen',
    ]);

    expect($one['body'])->toContain('1 nieuwe review')
        ->and($one['body'])->not->toContain('1 nieuwe reviews')
        ->and($two['body'])->toContain('2 nieuwe reviews')
        ->and($one['plain'])->toContain("Opzeggen:\nhttps://example.test/p/x#opzeggen")
        ->and($one['html'])->toContain('>Opzeggen</a>')
        ->and($one['plain'])->not->toContain('#opzeggen.')
        ->and($one['html'])->toContain('min-height:44px');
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
        'de-kwast-fotos',
        'bibalie-fotos',
        'jamie-einde-proef',
        'de-kwast-toegang-dag2',
        'de-kwast-maandelijks',
    ];
    foreach ($required as $name) {
        expect(is_file(resource_path('profielbeheer/mail-previews/'.$name.'.html')))->toBeTrue($name.'.html')
            ->and(is_file(resource_path('profielbeheer/mail-previews/'.$name.'.txt')))->toBeTrue($name.'.txt');
    }
});
