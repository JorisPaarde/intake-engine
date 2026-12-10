<?php

declare(strict_types=1);

use App\Domains\Profielbeheer\Actions\IngestWebsiteFixturesForCase;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Support\WebsiteFixtureCatalog;

test('jamie-fixture manifest levert verwachte website-paden', function () {
    $catalog = app(WebsiteFixtureCatalog::class);
    $pages = $catalog->listHtmlPages('nuaircolatenplaatsen.nl');
    $files = array_column($pages, 'file');

    expect($files)->toContain('home.html', 'afspraak.html', 'product-daikin.html')
        ->and(count($files))->toBeGreaterThanOrEqual(7);
});

test('ingest slaat website_pages met bron-url op case op', function () {
    $case = ProfielbeheerCase::factory()->create();
    app(IngestWebsiteFixturesForCase::class)->handle($case, 'nuaircolatenplaatsen.nl');

    $case->refresh();
    $home = collect($case->website_pages ?? [])->firstWhere('file', 'home.html');

    expect($home)->not->toBeNull()
        ->and($home['source_url'] ?? '')->toBe('https://nuaircolatenplaatsen.nl/');
});

test('schildersbedrijf-de-kwast heeft alleen home fixture', function () {
    $catalog = app(WebsiteFixtureCatalog::class);
    $pages = $catalog->listHtmlPages('schildersbedrijf-de-kwast');

    expect($pages)->toHaveCount(1)
        ->and($pages[0]['file'])->toBe('home.html');
});
