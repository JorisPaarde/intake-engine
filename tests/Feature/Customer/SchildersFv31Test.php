<?php

declare(strict_types=1);

test('FV3-1: het schilderscontrole-overzicht zet waarden op mobiel onder het label', function () {
    $html = file_get_contents(resource_path('views/livewire/customer/partials/review-answers.blade.php'));

    expect($html)->toContain('flex flex-col gap-1 py-2 sm:flex-row')
        ->and($html)->toContain('fv3-1-review-value')
        ->and($html)->not->toContain('max-w-[60%] break-words text-right');
});
