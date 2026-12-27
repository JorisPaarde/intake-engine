<?php

declare(strict_types=1);

use App\Domains\Intake\Actions\CreateCustomerContributionRequest;
use App\Domains\Intake\Models\Intake;
use App\Domains\Intake\Models\IntakeTemplate;
use App\Enums\FollowUpItemType;
use App\Enums\IntakeStatus;
use App\Models\User;
use Database\Seeders\IntakeTemplateSeeder;

beforeEach(function () {
    $this->seed(IntakeTemplateSeeder::class);
    $this->withoutVite();
});

function ronde3r2Intake(User $user, string $templateKey): Intake
{
    $version = IntakeTemplate::query()->where('key', $templateKey)->firstOrFail()->latestPublishedVersion();

    return Intake::factory()->create([
        'company_id' => $user->company_id,
        'created_by' => $user->id,
        'intake_template_version_id' => $version->id,
        'is_demo' => true,
        'status' => IntakeStatus::Completed,
        'completed_at' => now(),
        'customer_access_enabled' => true,
        'customer_name' => 'Familie Jansen',
        'customer_email' => 'familie-jansen@example.com',
    ]);
}

function ronde3r2AskPhoto(Intake $intake, User $user, string $prompt): void
{
    app(CreateCustomerContributionRequest::class)->handle($intake, $user, [
        ['type' => FollowUpItemType::Photo->value, 'prompt' => $prompt],
    ]);
}

test('ronde 3 r2: schilders zien tijdens wachten de open opdracht en het formulier dicht', function () {
    $user = User::factory()->create();
    $intake = ronde3r2Intake($user, 'schilders');
    ronde3r2AskPhoto($intake, $user, 'Maak een extra foto van het kozijn.');

    expect($intake->fresh()->status)->toBe(IntakeStatus::AwaitingCustomer);

    $html = $this->actingAs($user)->get(route('intakes.workspace', $intake->fresh()))->assertOk()->getContent();

    expect($html)->toContain('id="schilders-open-customer-task"')
        ->and($html)->toContain('data-testid="schilders-open-customer-task"')
        ->and($html)->toContain('Dit heb je je klant gevraagd')
        ->and($html)->toContain('Maak een extra foto van het kozijn.')
        ->and($html)->toContain('Wacht op klant')
        ->and($html)->toContain('Nog een opdracht toevoegen');

    preg_match('/<details[^>]*data-testid="customer-task-details"[^>]*>/', $html, $details);
    expect($details[0] ?? '')->not->toContain(' open');
});

test('ronde 3 r2: airco toont tijdens wachten niet het schildersblok', function () {
    $user = User::factory()->create();
    $intake = ronde3r2Intake($user, 'airco');
    ronde3r2AskPhoto($intake, $user, 'Maak een foto van de meterkast.');

    $html = $this->actingAs($user)->get(route('intakes.workspace', $intake->fresh()))->assertOk()->getContent();

    expect($html)->not->toContain('data-testid="schilders-open-customer-task"')
        ->and($html)->not->toContain('Dit heb je je klant gevraagd')
        ->and($html)->not->toContain('Nog een opdracht toevoegen');
});

test('ronde 3 r2: profielbeheer toont tijdens wachten niet het schildersblok', function () {
    $user = User::factory()->create();
    $intake = ronde3r2Intake($user, 'profielbeheer');
    $intake->forceFill(['is_demo' => false])->save();
    try {
        ronde3r2AskPhoto($intake, $user, 'Stuur een extra foto.');
    } catch (Throwable) {
        $intake->forceFill(['status' => IntakeStatus::AwaitingCustomer])->save();
    }

    $html = $this->actingAs($user)->get(route('intakes.workspace', $intake->fresh()))->assertOk()->getContent();

    expect($html)->not->toContain('data-testid="schilders-open-customer-task"')
        ->and($html)->not->toContain('Nog een opdracht toevoegen');
});
