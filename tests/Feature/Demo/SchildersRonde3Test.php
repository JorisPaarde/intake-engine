<?php

declare(strict_types=1);

use App\Domains\Intake\Actions\RegenerateIntakeAccessToken;
use App\Domains\Intake\Models\Intake;
use App\Domains\Intake\Models\IntakeTemplate;
use App\Domains\Intake\Services\WorkspacePrimaryActionResolver;
use App\Enums\IntakeStatus;
use App\Enums\ReviewDecision;
use App\Models\User;
use Database\Seeders\IntakeTemplateSeeder;

beforeEach(function () {
    $this->seed(IntakeTemplateSeeder::class);
    $this->withoutVite();
});

function ronde3TemplateIntake(User $user, string $templateKey, bool $demo): Intake
{
    $version = IntakeTemplate::query()->where('key', $templateKey)->firstOrFail()->latestPublishedVersion();

    return Intake::factory()->create([
        'company_id' => $user->company_id,
        'created_by' => $user->id,
        'intake_template_version_id' => $version->id,
        'is_demo' => $demo,
        'status' => IntakeStatus::Completed,
        'completed_at' => now(),
        'customer_access_enabled' => true,
        'customer_name' => 'Familie Jansen',
        'customer_email' => 'familie-jansen@example.com',
    ]);
}

test('URC-5: oude schildersdemolink in de eigen demosessie verwijst naar het dossier, niet naar een nieuwe klanttoken', function () {
    $this->get('/demo/start?template=schilders&rol=klant');
    $intake = Intake::query()->where('is_demo', true)->latest('id')->firstOrFail();
    $user = User::query()->findOrFail($intake->created_by);
    $oldToken = $intake->access_token;

    app(RegenerateIntakeAccessToken::class)->handle($intake, $user);
    $intake->refresh();

    $html = $this->get(route('customer.intake.show', ['token' => $oldToken]))
        ->assertStatus(410)
        ->assertSee('Deze link werkt niet meer')
        ->assertSee('In de demo wordt geen nieuwere link verstuurd')
        ->assertSee('Bekijk dit dossier als schilder')
        ->assertDontSee('nieuwere link gestuurd')
        ->assertDontSee('Naar de homepage')
        ->getContent();

    expect($html)->toContain(route('intakes.show', $intake))
        ->and($html)->not->toContain($intake->access_token)
        ->and($html)->not->toContain('/o/'.$intake->access_token);
});

test('URC-5: oude schildersdemolink zonder eigen demosessie toont geen dossier en geen nieuwe klanttoken', function () {
    $owner = User::factory()->create();
    $intake = ronde3TemplateIntake($owner, 'schilders', true);
    $oldToken = $intake->access_token;
    app(RegenerateIntakeAccessToken::class)->handle($intake, $owner);
    $intake->refresh();

    $html = $this->get(route('customer.intake.show', ['token' => $oldToken]))
        ->assertStatus(410)
        ->assertSee('In de demo wordt geen nieuwere link verstuurd')
        ->assertSee('Naar de homepage')
        ->assertDontSee('Bekijk dit dossier als schilder')
        ->assertDontSee('nieuwere link gestuurd')
        ->getContent();

    expect($html)->not->toContain($intake->access_token)
        ->and($html)->not->toContain(route('intakes.show', $intake));
});

test('URC-5: vervangen schilderslink buiten de demo houdt de bestaande tekst', function () {
    $owner = User::factory()->create();
    $intake = ronde3TemplateIntake($owner, 'schilders', false);
    $oldToken = $intake->access_token;
    app(RegenerateIntakeAccessToken::class)->handle($intake, $owner);

    $this->get(route('customer.intake.show', ['token' => $oldToken]))
        ->assertStatus(410)
        ->assertSee('nieuwere link gestuurd')
        ->assertSee('Naar de homepage')
        ->assertDontSee('In de demo wordt geen nieuwere link verstuurd');
});

test('URC-5: vervangen aircolink houdt de installateurstekst', function () {
    $owner = User::factory()->create();
    $intake = ronde3TemplateIntake($owner, 'airco', false);
    $oldToken = $intake->access_token;
    app(RegenerateIntakeAccessToken::class)->handle($intake, $owner);

    $this->get(route('customer.intake.show', ['token' => $oldToken]))
        ->assertStatus(410)
        ->assertSee('Je installateur heeft je een nieuwere link gestuurd')
        ->assertDontSee('In de demo wordt geen nieuwere link verstuurd');
});

test('URC-5: vervangen profielbeheerlink krijgt niet de schildersdemotekst', function () {
    $owner = User::factory()->create();
    $intake = ronde3TemplateIntake($owner, 'profielbeheer', false);
    $oldToken = $intake->access_token;
    app(RegenerateIntakeAccessToken::class)->handle($intake, $owner);

    $this->get(route('customer.intake.show', ['token' => $oldToken]))
        ->assertStatus(410)
        ->assertDontSee('In de demo wordt geen nieuwere link verstuurd')
        ->assertDontSee('Bekijk dit dossier als schilder');
});

function ronde3Action(Intake $intake): array
{
    return app(WorkspacePrimaryActionResolver::class)->resolve(
        $intake, null, false, false, collect(), collect(),
    );
}

test('ronde 3: schilders zien tijdens wachten op de klant Klanttaak bekijken in plaats van Langsgaan plannen', function () {
    $user = User::factory()->create();
    $intake = ronde3TemplateIntake($user, 'schilders', true);
    $this->actingAs($user)
        ->post(route('intakes.review', $intake), ['decision' => ReviewDecision::SiteVisitNeeded->value])
        ->assertSessionHasNoErrors();
    $intake->fresh()->update(['status' => IntakeStatus::AwaitingCustomer]);

    $action = ronde3Action($intake->fresh());
    expect($action['label'])->toBe('Klanttaak bekijken')
        ->and($action['href'])->toBe('#schilders-open-customer-task')
        ->and($action['summary'])->toBe('Je wacht op de aanvulling van de klant.');

    $html = $this->actingAs($user)->get(route('intakes.show', $intake->fresh()))->assertOk()->getContent();
    expect($html)->toMatch('/data-testid="detail-next-action-cta"[\\s\\S]*?Klanttaak bekijken/');
});

test('ronde 3: na de aanvulling komt Langsgaan plannen terug', function () {
    $user = User::factory()->create();
    $intake = ronde3TemplateIntake($user, 'schilders', true);
    $this->actingAs($user)
        ->post(route('intakes.review', $intake), ['decision' => ReviewDecision::SiteVisitNeeded->value])
        ->assertSessionHasNoErrors();
    $intake->fresh()->update(['status' => IntakeStatus::Reviewed]);

    $action = ronde3Action($intake->fresh());
    expect($action['label'])->toBe('Langsgaan plannen');
});

test('ronde 3: airco houdt tijdens wachten de bestaande vervolgknop', function () {
    $user = User::factory()->create();
    $intake = ronde3TemplateIntake($user, 'airco', false);
    $intake->forceFill(['status' => IntakeStatus::AwaitingCustomer])->save();
    $intake->review()->create([
        'decision' => ReviewDecision::SiteVisitNeeded,
        'reviewer_id' => $user->id,
        'reviewed_at' => now(),
    ]);

    $action = ronde3Action($intake->fresh());
    expect($action['label'])->not->toBe('Klanttaak bekijken');
});

test('ronde 3: profielbeheer houdt tijdens wachten de bestaande vervolgknop', function () {
    $user = User::factory()->create();
    $intake = ronde3TemplateIntake($user, 'profielbeheer', false);
    $intake->forceFill(['status' => IntakeStatus::AwaitingCustomer])->save();
    $intake->review()->create([
        'decision' => ReviewDecision::SiteVisitNeeded,
        'reviewer_id' => $user->id,
        'reviewed_at' => now(),
    ]);

    $action = ronde3Action($intake->fresh());
    expect($action['label'])->toBe('Bekijk opname')
        ->and($action['label'])->not->toBe('Klanttaak bekijken')
        ->and($action['label'])->not->toBe('Langsgaan plannen');
});
