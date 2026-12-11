<?php

declare(strict_types=1);

use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Support\GbpLocationId;
use Illuminate\Support\Facades\Artisan;

test('gbp location id normaliseert resource-namen', function (): void {
    expect(GbpLocationId::normalize('locations/12345'))->toBe('12345')
        ->and(GbpLocationId::normalize('accounts/abc/locations/999'))->toBe('999')
        ->and(GbpLocationId::normalize(' 12345 '))->toBe('12345')
        ->and(GbpLocationId::resourceName('locations/12345'))->toBe('locations/12345')
        ->and(GbpLocationId::normalize(''))->toBeNull();
});

test('profielbeheer:gbp-set-location koppelt en wist location', function (): void {
    $case = ProfielbeheerCase::factory()->create();

    $exit = Artisan::call('profielbeheer:gbp-set-location', [
        'code' => $case->code,
        'location' => 'locations/987654321',
    ]);

    expect($exit)->toBe(0);
    $case->refresh();
    expect($case->gbp_location_id)->toBe('987654321');

    $exit = Artisan::call('profielbeheer:gbp-set-location', [
        'code' => $case->code,
        'location' => 'x',
        '--clear' => true,
    ]);

    expect($exit)->toBe(0);
    $case->refresh();
    expect($case->gbp_location_id)->toBeNull();
});
