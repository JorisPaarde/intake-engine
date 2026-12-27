<?php

declare(strict_types=1);

use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Support\MailTemplateRenderer;
use App\Domains\Profielbeheer\Support\SchildersProfielbeheer;

it('herkent een schilderscase aan branche of bedrijfsnaam', function () {
    $schilder = new ProfielbeheerCase([
        'company_name' => 'Schildersbedrijf De Kwast',
        'aanvraag' => ['branche' => 'schilder'],
    ]);
    $airco = new ProfielbeheerCase([
        'company_name' => 'Elderenbos Installatietechniek',
        'aanvraag' => ['branche' => 'airco'],
    ]);

    expect(SchildersProfielbeheer::matches($schilder))->toBeTrue()
        ->and(SchildersProfielbeheer::matches($airco))->toBeFalse();
});

it('laat reviewbeloften weg in de schildersmails en houdt de prijsregel', function () {
    $renderer = app(MailTemplateRenderer::class);
    $data = [
        'voornaam' => 'Mark',
        'formulier_url' => 'https://example.invalid/p',
        'no_trial' => true,
        'upload_url' => 'https://example.invalid/fotos',
        'whatsapp_url' => 'https://wa.me/31600000000',
        'access_just_received' => true,
        'maand' => 'november',
        'geen_cijfers' => true,
        'heeft_cijfers' => false,
        'heeft_werk' => false,
        'opzeg_url' => 'https://example.invalid/opzeggen',
    ];

    foreach (['start-brief-schilder', 'aanbod-schilder', 'fotos-schilder', 'maandoverzicht-schilder'] as $name) {
        $rendered = $renderer->render(
            (string) file_get_contents(resource_path("profielbeheer/mail-templates/mail/{$name}.txt")),
            $data,
        );
        expect(mb_strtolower($rendered['plain']))->not->toContain('review');
    }

    $start = $renderer->render(
        (string) file_get_contents(resource_path('profielbeheer/mail-templates/mail/start-brief-schilder.txt')),
        $data,
    );
    expect($start['plain'])->toContain('€79 per maand excl. btw')
        ->and($start['plain'])->toContain('Je zegt per maand op.')
        ->and($start['plain'])->toContain('Dat is optioneel');

    $fotos = $renderer->render(
        (string) file_get_contents(resource_path('profielbeheer/mail-templates/mail/fotos-schilder.txt')),
        $data,
    );
    expect($fotos['plain'])->toContain('Heb je nu geen foto')
        ->and($fotos['plain'])->not->toContain('nodig');

    $maand = $renderer->render(
        (string) file_get_contents(resource_path('profielbeheer/mail-templates/mail/maandoverzicht-schilder.txt')),
        $data,
    );
    expect($maand['plain'])->toContain('niet beschikbaar')
        ->and($maand['plain'])->not->toContain('420')
        ->and($maand['plain'])->not->toContain('—');
});

it('houdt reviewtekst in de bestaande niet-schilders templates', function () {
    $start = (string) file_get_contents(resource_path('profielbeheer/mail-templates/mail/start-brief.txt'));
    expect($start)->toContain('ik beantwoord je reviews');
});
