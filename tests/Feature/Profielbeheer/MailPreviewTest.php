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
});

test('mail template renderer vult trial en no-trial aanbod', function () {
    $renderer = app(MailTemplateRenderer::class);
    $raw = (string) file_get_contents(resource_path('profielbeheer/mail-templates/mail/aanbod.txt'));

    $jamie = $renderer->render($raw, [
        'voornaam' => 'Jamie',
        'jamie_openingsregel' => true,
        'trial_months' => 2,
        'formulier_url' => 'https://example.test/c/jamie',
    ]);
    $kwast = $renderer->render($raw, [
        'voornaam' => 'Mark',
        'trial_months' => 0,
        'formulier_url' => 'https://example.test/c/kwast',
    ]);

    expect($jamie['subject'])->toContain('twee maanden gratis')
        ->and($jamie['body'])->toContain('twee maanden')
        ->and($jamie['body'])->toContain('reviewkaart')
        ->and($kwast['body'])->toContain('€79')
        ->and($kwast['body'])->not->toContain('gratis')
        ->and($kwast['html'])->toContain('Mark');
});

test('committed mail preview html bestanden bestaan', function () {
    $required = [
        'jamie-aanbod.html',
        'de-kwast-aanbod.html',
        'de-kwast-start-brief.html',
        'jamie-toegang.html',
        'jamie-toegang-dag2.html',
        'jamie-toegang-dag5.html',
        'jamie-maandelijks.html',
        'jamie-fotos.html',
        'jamie-einde-proef.html',
        'de-kwast-toegang-dag2.html',
        'de-kwast-maandelijks.html',
    ];
    foreach ($required as $file) {
        expect(is_file(resource_path('profielbeheer/mail-previews/'.$file)))->toBeTrue($file);
    }
});
