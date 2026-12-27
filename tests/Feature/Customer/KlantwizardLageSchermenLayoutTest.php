<?php

declare(strict_types=1);

use App\Domains\Intake\Models\Intake;
use App\Domains\Intake\Models\IntakeTemplate;
use App\Domains\Intake\Support\SurveyTemplates;
use App\Enums\IntakeStatus;
use App\Livewire\Customer\IntakeWizard;
use App\Models\User;
use Database\Seeders\IntakeTemplateSeeder;
use Livewire\Livewire;

function lageSchermenSchildersIntake(array $overrides = []): Intake
{
    $version = IntakeTemplate::query()
        ->where('key', SurveyTemplates::SCHILDERS)
        ->firstOrFail()
        ->latestPublishedVersion();

    return Intake::factory()->create(array_merge([
        'created_by' => User::factory()->create()->id,
        'intake_template_version_id' => $version->id,
        'status' => IntakeStatus::Sent,
        'is_demo' => true,
        'customer_email' => 'lage-schermen@example.com',
        'customer_name' => 'Testklant Landscape',
        'address_postal_code' => '2037GR',
        'address_house_number' => 273,
        'address_line' => 'Bernadottelaan 273',
        'address_city' => 'Haarlem',
    ], $overrides));
}

function lageSchermenAircoIntake(array $overrides = []): Intake
{
    $version = IntakeTemplate::query()->where('key', 'airco')->firstOrFail()->latestPublishedVersion();

    return Intake::factory()->create(array_merge([
        'created_by' => User::factory()->create()->id,
        'intake_template_version_id' => $version->id,
        'status' => IntakeStatus::Sent,
        'is_demo' => true,
        'customer_email' => 'lage-schermen-airco@example.com',
        'customer_name' => 'Testklant Airco',
        'address_postal_code' => '2037GR',
        'address_house_number' => 273,
        'address_line' => 'Bernadottelaan 273',
        'address_city' => 'Haarlem',
    ], $overrides));
}

/**
 * Chrome (demobanner/kop) moet IN de scroll zitten; footer erbuiten.
 * Anders blijft op landscape (~844×390) bijna geen ruimte voor de vraag (regressie na #348).
 *
 * @param  callable(): Intake  $makeIntake
 */
function assertWizardChromeInsideScroll(callable $makeIntake): void
{
    $intake = $makeIntake();

    $html = Livewire::test(IntakeWizard::class, ['token' => $intake->access_token])
        ->assertOk()
        ->assertSeeHtml('data-testid="customer-wizard-shell"')
        ->assertSeeHtml('data-testid="customer-wizard-scroll"')
        ->assertSeeHtml('data-testid="customer-wizard-chrome"')
        ->assertSeeHtml('data-testid="customer-wizard-footer"')
        ->assertDontSeeHtml('fixed inset-x-0 bottom-0')
        ->html();

    $scrollPos = strpos($html, 'data-testid="customer-wizard-scroll"');
    $chromePos = strpos($html, 'data-testid="customer-wizard-chrome"');
    $footerPos = strpos($html, 'data-testid="customer-wizard-footer"');
    $scrollClosePos = strpos($html, '<!-- /customer-wizard-scroll -->');

    expect($scrollPos)->not->toBeFalse()
        ->and($chromePos)->not->toBeFalse()
        ->and($footerPos)->not->toBeFalse()
        ->and($scrollClosePos)->not->toBeFalse()
        ->and($chromePos)->toBeGreaterThan($scrollPos)
        ->and($chromePos)->toBeLessThan($scrollClosePos)
        ->and($footerPos)->toBeGreaterThan($scrollClosePos)
        ->and($html)->toContain('overflow-y-auto')
        ->and($html)->toContain('h-[100dvh]')
        ->and($html)->toContain('max-h-[100dvh]')
        ->and($html)->toContain('data-wizard-step=')
        ->and($html)->toContain('[@media(max-height:500px)]:h-auto');
}

test('klantwizard schilders: chrome in scroll, footer erbuiten (lage schermen)', function () {
    $this->seed(IntakeTemplateSeeder::class);
    $this->withoutVite();

    assertWizardChromeInsideScroll(fn (): Intake => lageSchermenSchildersIntake());
});

test('klantwizard airco: chrome in scroll, footer erbuiten (lage schermen)', function () {
    pinAircoTemplateVersion(33);
    $this->seed(IntakeTemplateSeeder::class);
    $this->withoutVite();

    assertWizardChromeInsideScroll(fn (): Intake => lageSchermenAircoIntake());
});

test('bedankpagina houdt postcode en plaats bij elkaar', function () {
    $this->seed(IntakeTemplateSeeder::class);
    $this->withoutVite();

    $intake = lageSchermenSchildersIntake(['is_demo' => false]);

    $html = Livewire::test(IntakeWizard::class, ['token' => $intake->access_token])
        ->set('completed', true)
        ->assertSeeHtml('data-testid="thank-you-address"')
        ->assertSeeHtml('whitespace-nowrap')
        ->assertSee('2037 GR')
        ->assertSee('Haarlem')
        ->html();

    expect($html)->toMatch('/whitespace-nowrap[^>]*>\s*2037 GR Haarlem\s*</')
        ->and($html)->toContain('Bernadottelaan 273');
});

test('validatiefout op Volgende dispatcht wizard-scroll-to-error zonder stapwissel', function () {
    $this->seed(IntakeTemplateSeeder::class);
    $this->withoutVite();

    $intake = lageSchermenSchildersIntake();
    $component = Livewire::test(IntakeWizard::class, ['token' => $intake->access_token]);
    $fromKey = (string) $component->get('activeStepKey');

    $component->call('next', $fromKey)
        ->assertSet('activeStepKey', $fromKey)
        ->assertSet('showMissing', true)
        ->assertDispatched('wizard-scroll-to-error')
        ->assertNotDispatched('wizard-scroll-top');
});

test('Volgende en Vorige dispatchen wizard-scroll-top bij echte stapwissel', function () {
    $this->seed(IntakeTemplateSeeder::class);
    $this->withoutVite();

    $intake = lageSchermenSchildersIntake();
    $component = Livewire::test(IntakeWizard::class, ['token' => $intake->access_token]);
    $fromKey = (string) $component->get('activeStepKey');

    $component
        ->set('form.paint_scope.value', 'exterior')
        ->call('next', $fromKey)
        ->assertNotSet('activeStepKey', $fromKey)
        ->assertDispatched('wizard-scroll-top');

    $component->call('previous')
        ->assertSet('activeStepKey', $fromKey)
        ->assertDispatched('wizard-scroll-top');
});

test('autosave binnen dezelfde stap dispatcht geen wizard-scroll-top', function () {
    $this->seed(IntakeTemplateSeeder::class);
    $this->withoutVite();

    $intake = lageSchermenSchildersIntake();
    $component = Livewire::test(IntakeWizard::class, ['token' => $intake->access_token]);
    $stepKey = (string) $component->get('activeStepKey');

    $component
        ->set('form.paint_scope.value', 'exterior')
        ->assertSet('activeStepKey', $stepKey)
        ->assertNotDispatched('wizard-scroll-top');
});
