<?php

declare(strict_types=1);

use App\Domains\Intake\Models\Intake;
use App\Domains\Intake\Support\DemoReadableEmail;
use Database\Seeders\IntakeTemplateSeeder;

beforeEach(function () {
    $this->seed(IntakeTemplateSeeder::class);
});

it('toont in de schildersdemo een leesbaar adres en bewaart het niet-bezorgbare adres', function () {
    $this->get('/demo/start?template=schilders&rol=klant')->assertRedirect();

    $intake = Intake::query()->latest('id')->firstOrFail();

    expect($intake->is_demo)->toBeTrue()
        ->and($intake->customer_email)->toEndWith('@demo.invalid')
        ->and(DemoReadableEmail::display($intake, $intake->customer_email))->toBe('familie.jansen@example.com');

    expect(DemoReadableEmail::display($intake, 'correctie@example.com'))->toBe('correctie@example.com');
});

it('zet de schildersdemo-ux teksten alleen in de demo', function () {
    $photo = (string) file_get_contents(resource_path('views/livewire/customer/partials/photo-question-field.blade.php'));
    $notice = (string) file_get_contents(resource_path('views/components/demo-scope-notice.blade.php'));
    $scroll = (string) file_get_contents(resource_path('js/customer.js'));

    expect($photo)->toContain('Gebruik een voorbeeldfoto')
        ->and($photo)->toContain('useSchildersDemoSamplePhoto')
        ->and($notice)->toContain('Dit was een demo. Je hebt afgerond wat je klant na de link invult.')
        ->and($notice)->toContain('text-[#8f3b27]')
        ->and($scroll)->toContain('data-keep-heading-on-error');
});
