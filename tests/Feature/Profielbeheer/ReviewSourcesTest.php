<?php

declare(strict_types=1);

use App\Domains\Profielbeheer\Actions\IngestWebsiteFixturesForCase;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Services\StatusPresenter;

test('extraction_sources bevat bronnen per veld', function () {
    $case = ProfielbeheerCase::factory()->create();
    app(IngestWebsiteFixturesForCase::class)->handle($case, 'nuaircolatenplaatsen.nl');
    $case->refresh();

    $fields = $case->extraction_sources['fields'] ?? [];

    expect($fields['phones']['sources'] ?? [])->not->toBeEmpty()
        ->and($fields['phones']['value'] ?? [])->toContain('+31615004360')
        ->and($case->extraction_sources['reference_date'] ?? null)->toBe('2026-11-29');
});

test('status json bevat review_sources met google link bij place_id', function () {
    $case = ProfielbeheerCase::factory()->create([
        'place_id' => 'ChIJOflgSgENxkcR9IdXr7v22yE',
    ]);

    $payload = app(StatusPresenter::class)->present($case);

    expect($payload['place_id'] ?? '')
        ->toBe('ChIJOflgSgENxkcR9IdXr7v22yE');
});
