<?php

declare(strict_types=1);

use App\Domains\Profielbeheer\Actions\CompareWebsiteExtractionToHandReference;
use App\Domains\Profielbeheer\Support\WebsiteFixtureCatalog;
use Illuminate\Support\Facades\Artisan;

test('nuaircolatenplaatsen extractie komt overeen met hand-reference 29 nov 2026', function () {
    $diffs = app(CompareWebsiteExtractionToHandReference::class)
        ->handle('nuaircolatenplaatsen.nl');

    expect($diffs)->toBe([]);
});

test('artisan profielbeheer:extract-compare is groen op fixtures', function () {
    expect(Artisan::call('profielbeheer:extract-compare'))->toBe(0);
});

test('de-kwast home fixture extraheert telefoon en mail', function () {
    $bundle = app(WebsiteFixtureCatalog::class)->extractSiteBundle('schildersbedrijf-de-kwast');

    expect($bundle['aggregate']['phones'] ?? [])->toContain('+31612345678')
        ->and($bundle['aggregate']['emails'] ?? [])->toContain('mark@schildersbedrijf-de-kwast.example')
        ->and($bundle['aggregate']['work_area_cities'] ?? [])->toContain('Purmerend');
});
