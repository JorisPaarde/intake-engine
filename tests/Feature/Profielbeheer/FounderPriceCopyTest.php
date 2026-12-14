<?php

declare(strict_types=1);

use App\Domains\Profielbeheer\Support\MailTemplateRenderer;

it('noemt de oprichtersprijs en de latere instapprijs in commerciële mails', function (string $name, array $data) {
    $rendered = app(MailTemplateRenderer::class)->render(
        file_get_contents(resource_path("profielbeheer/mail-templates/mail/{$name}.txt")),
        ['voornaam' => 'Testschilder', 'formulier_url' => 'https://example.invalid/test', ...$data],
    );

    expect($rendered['plain'])->toContain(
        '€79 per maand excl. btw: de oprichtersprijs voor de eerste 10 schilders',
        'wie later instapt betaalt €99 per maand excl. btw',
    );
})->with([
    'start-brief' => ['start-brief', []],
    'aanbod zonder proef' => ['aanbod', ['no_trial' => true]],
    'aanbod met proef' => ['aanbod', ['has_trial' => true, 'trial_label' => 'twee maanden']],
    'einde-proef' => ['einde-proef', []],
]);

it('bevestigt de oprichtersprijs na doorgaan zonder de instapprijs te herhalen', function () {
    $rendered = app(MailTemplateRenderer::class)->render(
        file_get_contents(resource_path('profielbeheer/mail-templates/mail/einde-proef-bedankt.txt')),
        ['voornaam' => 'Testschilder', 'factuur_start' => '1 februari'],
    );

    expect($rendered['plain'])
        ->toContain('factuur van €79 excl. btw. Dat is de oprichtersprijs voor de eerste 10 schilders')
        ->not->toContain('€99');
});

it('noemt geen prijs in de maandmail', function () {
    $rendered = app(MailTemplateRenderer::class)->render(
        file_get_contents(resource_path('profielbeheer/mail-templates/mail/maandelijks.txt')),
        ['voornaam' => 'Testschilder', 'maand' => 'november'],
    );

    expect($rendered['plain'])->not->toContain('€');
});
