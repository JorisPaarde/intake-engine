<?php

declare(strict_types=1);

use App\Domains\Intake\Actions\SaveIntakeAnswer;
use App\Domains\Intake\Models\Intake;
use App\Domains\Intake\Models\IntakeTemplate;
use App\Domains\Intake\Support\SurveyTemplates;
use App\Enums\IntakeStatus;
use App\Livewire\Customer\IntakeWizard;
use App\Models\User;
use Database\Seeders\IntakeTemplateSeeder;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(IntakeTemplateSeeder::class);
    Storage::fake((string) config('filesystems.media', 'local'));
    $this->withoutVite();
});

function urc24Intake(): Intake
{
    $version = IntakeTemplate::query()->where('key', SurveyTemplates::SCHILDERS)->firstOrFail()->latestPublishedVersion();

    return Intake::factory()->create([
        'created_by' => User::factory()->create()->id,
        'intake_template_version_id' => $version->id,
        'status' => IntakeStatus::Sent,
        'customer_email' => 'schilder-klant@example.com',
        'customer_name' => 'Familie Jansen',
        'customer_phone' => '0612345678',
        'address_postal_code' => '2037GR',
        'address_house_number' => 273,
        'address_line' => 'Bernadottelaan 273',
        'address_city' => 'Haarlem',
    ]);
}

function urc24AnswerFlow(Intake $intake, bool $withContact): void
{
    $save = app(SaveIntakeAnswer::class);
    $save->handle($intake, 'paint_scope', null, ['value' => 'exterior']);
    $save->handle($intake, 'exterior_surfaces', null, ['values' => ['frames', 'fascia_gutter']]);
    $save->handle($intake, 'dwelling_size', null, ['value' => 'terraced']);
    $save->handle($intake, 'work_condition', null, ['value' => 'good']);
    $save->handle($intake, 'access_notes', null, ['values' => ['ground_floor']]);
    $save->handle($intake, 'desired_timing', null, ['value' => 'within_1_3_months']);
    if ($withContact) {
        $save->handle($intake, 'site_postal_code', null, ['text' => '2037 GR']);
        $save->handle($intake, 'site_address', null, ['text' => 'Bernadottelaan 273']);
        $save->handle($intake, 'contact_name', null, ['text' => 'Jan Jansen']);
        $save->handle($intake, 'contact_phone', null, ['text' => '0612345678']);
        $save->handle($intake, 'contact_email', null, ['text' => 'jan@example.com']);
        $save->handle($intake, 'privacy_consent', null, ['bool' => true]);
        $save->handle($intake, 'truth_confirmation', null, ['bool' => true]);
    }
}

function urc24ProgressAt(Intake $intake, string $call, string $questionKey): array
{
    $component = Livewire::test(IntakeWizard::class, ['token' => $intake->access_token])
        ->call('goToMissing', 'truth_confirmation', null)
        ->call($call, $questionKey, null);

    return [(int) $component->viewData('progressPercent'), $component];
}

test('URC-2: contactstap toont via Wijzigen hetzelfde percentage als bij het eerste bezoek', function () {
    // Eerste bezoek: toestemming nog niet gegeven, de stap staat in de lijst.
    $first = urc24Intake();
    urc24AnswerFlow($first, false);
    $firstComponent = Livewire::test(IntakeWizard::class, ['token' => $first->access_token])
        ->call('goToMissing', 'site_postal_code', null);
    $firstPercent = (int) $firstComponent->viewData('progressPercent');

    // Via Wijzigen: toestemming is al gegeven en valt uit de stappenlijst.
    $review = urc24Intake();
    urc24AnswerFlow($review, true);
    [$editPercent, $editComponent] = urc24ProgressAt($review, 'editFromReview', 'site_postal_code');

    expect($editComponent->get('stepIndex'))->toBe($firstComponent->get('stepIndex'))
        ->and($editPercent)->toBe($firstPercent)
        ->and($firstPercent)->toBe(67);
});

test('URC-2: Klopt-dit-tekst staat ook op de contactstap als de gegevens al als antwoord zijn opgeslagen', function () {
    $first = urc24Intake();
    urc24AnswerFlow($first, false);
    Livewire::test(IntakeWizard::class, ['token' => $first->access_token])
        ->call('goToMissing', 'site_postal_code', null)
        ->assertSee('Deze gegevens staan al in je aanvraag. Klopt dit? Pas aan wat niet klopt.');

    $review = urc24Intake();
    urc24AnswerFlow($review, true);
    Livewire::test(IntakeWizard::class, ['token' => $review->access_token])
        ->call('goToMissing', 'truth_confirmation', null)
        ->call('editFromReview', 'site_postal_code', null)
        ->assertSee('Deze gegevens staan al in je aanvraag. Klopt dit? Pas aan wat niet klopt.');
});

test('URC-2: zonder bekende contactgegevens in de aanvraag staat de Klopt-dit-tekst er niet', function () {
    $intake = urc24Intake();
    $intake->forceFill([
        'customer_name' => '',
        'customer_email' => '',
        'customer_phone' => '',
        'address_line' => '',
        'address_postal_code' => '',
    ])->save();
    urc24AnswerFlow($intake, false);

    Livewire::test(IntakeWizard::class, ['token' => $intake->access_token])
        ->call('goToMissing', 'site_postal_code', null)
        ->assertDontSee('Deze gegevens staan al in je aanvraag.');
});
