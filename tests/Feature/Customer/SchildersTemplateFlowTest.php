<?php

declare(strict_types=1);

use App\Domains\AI\Actions\SuggestAttentionPoints;
use App\Domains\AI\Services\IntakeAttentionContextBuilder;
use App\Domains\Intake\Actions\CompleteIntake;
use App\Domains\Intake\Actions\RegenerateIntakeAccessToken;
use App\Domains\Intake\Actions\SaveIntakeAnswer;
use App\Domains\Intake\Actions\StoreIntakeUpload;
use App\Domains\Intake\Mail\CustomerFollowUpRequestMail;
use App\Domains\Intake\Mail\CustomerIntakeLinkMail;
use App\Domains\Intake\Mail\CustomerIntakeReminderMail;
use App\Domains\Intake\Models\Intake;
use App\Domains\Intake\Models\IntakeAnswer;
use App\Domains\Intake\Models\IntakeFollowUpRound;
use App\Domains\Intake\Models\IntakeTemplate;
use App\Domains\Intake\Services\CompletenessChecker;
use App\Domains\Intake\Services\IntakeDossierSummaryBuilder;
use App\Domains\Intake\Services\IntakeStepBuilder;
use App\Domains\Intake\Services\VisibilityResolver;
use App\Domains\Intake\Support\CustomerCompletionSummary;
use App\Domains\Intake\Support\MustAcceptQuestions;
use App\Domains\Intake\Support\SchildersQuoteSummary;
use App\Domains\Intake\Support\SurveyTemplates;
use App\Enums\IntakeStatus;
use App\Livewire\Customer\IntakeWizard;
use App\Models\Company;
use App\Models\User;
use Database\Seeders\IntakeTemplateSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(IntakeTemplateSeeder::class);
    Storage::fake((string) config('filesystems.media', 'local'));
    $this->withoutVite();
});

function schildersVersion()
{
    return IntakeTemplate::query()
        ->where('key', SurveyTemplates::SCHILDERS)
        ->firstOrFail()
        ->latestPublishedVersion();
}

function schildersIntake(): Intake
{
    $version = schildersVersion();

    return Intake::factory()->create([
        'created_by' => User::factory()->create()->id,
        'intake_template_version_id' => $version->id,
        'status' => IntakeStatus::Sent,
        'customer_email' => 'schilder-klant@example.com',
        'customer_name' => 'Familie Jansen',
        'address_postal_code' => '2037GR',
        'address_house_number' => 273,
        'address_line' => 'Bernadottelaan 273',
        'address_city' => 'Haarlem',
    ]);
}

/**
 * @return list<array<string, mixed>>
 */
function schildersSteps(Intake $intake): array
{
    $version = $intake->templateVersion()
        ->with(['sections.questions.options', 'sections.questions.rules', 'template'])
        ->firstOrFail();

    return app(IntakeStepBuilder::class)->build($intake->fresh(), $version);
}

/**
 * @return list<string>
 */
function schildersStepRefs(Intake $intake): array
{
    return array_map(
        static fn (array $step): string => ($step['section_instance_key'] !== null ? $step['section_instance_key'].':' : '').$step['question_key'],
        schildersSteps($intake),
    );
}

function schildersPhoto(Intake $intake, string $questionKey): void
{
    markTestUploadSatisfied(app(StoreIntakeUpload::class)->handle(
        $intake,
        $questionKey,
        null,
        UploadedFile::fake()->image($questionKey.'.jpg', 1280, 960),
    ));
}

test('schilders template publiceert als actieve survey-template (nieuwste versie v2, v1 blijft)', function () {
    $template = IntakeTemplate::query()->where('key', SurveyTemplates::SCHILDERS)->first();

    expect($template)->not->toBeNull()
        ->and($template->is_active)->toBeTrue()
        ->and($template->name)->toBe('Schildersopname')
        ->and(SurveyTemplates::isSurvey('schilders'))->toBeTrue()
        ->and(SurveyTemplates::isSchilders('schilders'))->toBeTrue();

    $version = $template->latestPublishedVersion();
    expect($version)->not->toBeNull()
        ->and($version->version)->toBe(2)
        // Gepubliceerde versies zijn immutabel (ADR-0001): v1 blijft bestaan voor lopende opnames.
        ->and($template->versions()->pluck('version')->sort()->values()->all())->toBe([1, 2]);

    $keys = $version->sections->flatMap(fn ($s) => $s->questions)->pluck('key')->all();
    expect($keys)->toContain(
        'paint_scope',
        'exterior_surfaces',
        'dwelling_size',
        'interior_surfaces',
        'interior_scale',
        'work_condition',
        'access_notes',
        'overview_photos',
        'damage_closeup_photos',
        'desired_timing',
        'site_postal_code',
        'site_address',
        'contact_name',
        'contact_phone',
        'contact_email',
        'privacy_consent',
        'truth_confirmation',
    );
});

test('buiten toont alleen buitenvragen; binnen alleen binnenvragen; beide beide', function () {
    $intake = schildersIntake();
    $save = app(SaveIntakeAnswer::class);

    $save->handle($intake, 'paint_scope', null, ['value' => 'exterior']);
    $refsExterior = schildersStepRefs($intake);
    // wizard_group exterior_scope → één stap met primary exterior_surfaces (+ dwelling_size).
    expect($refsExterior)->toContain('paint_scope')
        ->and($refsExterior)->toContain('exterior_surfaces')
        ->and($refsExterior)->not->toContain('interior_surfaces');

    $save->handle($intake, 'paint_scope', null, ['value' => 'interior']);
    $refsInterior = schildersStepRefs($intake);
    expect($refsInterior)->toContain('interior_surfaces')
        ->and($refsInterior)->not->toContain('exterior_surfaces');

    $save->handle($intake, 'paint_scope', null, ['value' => 'both']);
    $refsBoth = schildersStepRefs($intake);
    expect($refsBoth)->toContain('exterior_surfaces')
        ->and($refsBoth)->toContain('interior_surfaces');
});

test('visibility rules: exterior surfaces alleen bij exterior/both', function () {
    $version = schildersVersion()->load(['sections.questions.options', 'sections.questions.rules', 'template']);
    $question = $version->sections->flatMap(fn ($s) => $s->questions)->firstWhere('key', 'exterior_surfaces');
    $sectionsByKey = $version->sections->flatMap(
        fn ($section) => $section->questions->mapWithKeys(fn ($q) => [$q->key => $section]),
    )->all();
    $types = $version->sections->flatMap(fn ($s) => $s->questions)
        ->mapWithKeys(fn ($q) => [$q->key => $q->type])
        ->all();

    $resolver = app(VisibilityResolver::class);

    $hidden = $resolver->resolveQuestion(
        $question,
        null,
        [VisibilityResolver::compositeKey('paint_scope', null) => ['value' => 'interior']],
        $types,
        $sectionsByKey,
        true,
    );
    expect($hidden['visible'])->toBeFalse();

    $shown = $resolver->resolveQuestion(
        $question,
        null,
        [VisibilityResolver::compositeKey('paint_scope', null) => ['value' => 'both']],
        $types,
        $sectionsByKey,
        true,
    );
    expect($shown['visible'])->toBeTrue()
        ->and($shown['required'])->toBeTrue();
});

test('close-up foto is verplicht bij matige of slechte staat', function () {
    $version = schildersVersion()->load(['sections.questions.options', 'sections.questions.rules', 'template']);
    $question = $version->sections->flatMap(fn ($s) => $s->questions)->firstWhere('key', 'damage_closeup_photos');
    $sectionsByKey = $version->sections->flatMap(
        fn ($section) => $section->questions->mapWithKeys(fn ($q) => [$q->key => $section]),
    )->all();
    $types = $version->sections->flatMap(fn ($s) => $s->questions)
        ->mapWithKeys(fn ($q) => [$q->key => $q->type])
        ->all();

    $resolver = app(VisibilityResolver::class);

    $optional = $resolver->resolveQuestion(
        $question,
        null,
        [VisibilityResolver::compositeKey('work_condition', null) => ['value' => 'good']],
        $types,
        $sectionsByKey,
        true,
    );
    expect($optional['visible'])->toBeTrue()
        ->and($optional['required'])->toBeFalse();

    $required = $resolver->resolveQuestion(
        $question,
        null,
        [VisibilityResolver::compositeKey('work_condition', null) => ['value' => 'poor']],
        $types,
        $sectionsByKey,
        true,
    );
    expect($required['required'])->toBeTrue();
});

test('volledige buiten-flow: stappen, compleetheid zonder airco-aandachtspunten, samenvatting', function () {
    $intake = schildersIntake();
    $save = app(SaveIntakeAnswer::class);

    $save->handle($intake, 'paint_scope', null, ['value' => 'exterior']);
    $save->handle($intake, 'exterior_surfaces', null, ['values' => ['frames', 'fascia_gutter']]);
    $save->handle($intake, 'dwelling_size', null, ['value' => 'terraced']);
    $save->handle($intake, 'work_condition', null, ['value' => 'moderate']);
    $save->handle($intake, 'access_notes', null, ['values' => ['ground_floor', 'first_floor']]);
    schildersPhoto($intake, 'overview_photos');
    schildersPhoto($intake, 'damage_closeup_photos');
    $save->handle($intake, 'desired_timing', null, ['value' => 'within_1_3_months']);
    $save->handle($intake, 'site_postal_code', null, ['text' => '2037 GR']);
    $save->handle($intake, 'site_address', null, ['text' => 'Bernadottelaan 273']);
    $save->handle($intake, 'contact_name', null, ['text' => 'Jan Jansen']);
    $save->handle($intake, 'contact_phone', null, ['text' => '0612345678']);
    $save->handle($intake, 'contact_email', null, ['text' => 'jan@example.com']);
    $save->handle($intake, 'privacy_consent', null, ['bool' => true]);
    $save->handle($intake, 'truth_confirmation', null, ['bool' => true]);

    $refs = schildersStepRefs($intake);
    expect($refs)->toContain('paint_scope')
        ->and($refs)->toContain('exterior_surfaces')
        ->and($refs)->toContain('work_condition')
        ->and($refs)->toContain('access_notes')
        ->and($refs)->toContain('overview_photos')
        ->and($refs)->toContain('desired_timing')
        ->and($refs)->not->toContain('interior_surfaces');

    $version = $intake->templateVersion()->with(['sections.questions.options', 'sections.questions.rules', 'template'])->firstOrFail();
    $completeness = app(CompletenessChecker::class)->check($intake->fresh(), $version);

    expect($completeness['is_complete'])->toBeTrue();

    // Geen airco open-punten op schilders.
    $codes = array_column($completeness['attention_points'], 'code');
    expect($codes)->not->toContain('electrical_provision_open')
        ->and($codes)->not->toContain('pipe_route_open')
        ->and($codes)->not->toContain('condensate_pump_open')
        ->and($codes)->not->toContain('drillings_open')
        ->and($codes)->not->toContain('review_split_configuration');

    $summary = CustomerCompletionSummary::forIntake($intake->fresh());
    $highlightLabels = array_column($summary['highlights'], 'label');
    expect($highlightLabels)->toContain('Type schilderwerk')
        ->and($highlightLabels)->toContain('Staat van het werk')
        ->and($highlightLabels)->toContain('Gewenste periode')
        ->and($highlightLabels)->toContain('Buiten')
        ->and($highlightLabels)->toContain('Woningtype')
        ->and($summary['photo_count'])->toBeGreaterThanOrEqual(2);

    app(CompleteIntake::class)->handle($intake->fresh());
    expect($intake->fresh()->status)->toBe(IntakeStatus::Completed);
});

test('afronden neemt gecorrigeerde contact- en adresantwoorden over in intake en offertesamenvatting', function () {
    Queue::fake();
    Mail::fake();
    $intake = schildersIntake();
    $save = app(SaveIntakeAnswer::class);

    $save->handle($intake, 'paint_scope', null, ['value' => 'exterior']);
    $save->handle($intake, 'exterior_surfaces', null, ['values' => ['frames']]);
    $save->handle($intake, 'dwelling_size', null, ['value' => 'terraced']);
    $save->handle($intake, 'work_condition', null, ['value' => 'good']);
    $save->handle($intake, 'access_notes', null, ['values' => ['ground_floor']]);
    schildersPhoto($intake, 'overview_photos');
    $save->handle($intake, 'desired_timing', null, ['value' => 'orienting']);
    $save->handle($intake, 'site_postal_code', null, ['text' => '1011 AB']);
    $save->handle($intake, 'site_address', null, ['text' => 'Nieuwstraat 5']);
    $save->handle($intake, 'contact_name', null, ['text' => 'Piet Pietersen']);
    $save->handle($intake, 'contact_phone', null, ['text' => '0687654321']);
    $save->handle($intake, 'contact_email', null, ['text' => 'piet@example.net']);
    $save->handle($intake, 'privacy_consent', null, ['bool' => true]);
    $save->handle($intake, 'truth_confirmation', null, ['bool' => true]);

    app(CompleteIntake::class)->handle($intake->fresh());

    $fresh = $intake->fresh();
    expect($fresh->customer_name)->toBe('Piet Pietersen')
        ->and($fresh->customer_email)->toBe('piet@example.net')
        ->and($fresh->customer_phone)->toBe('0687654321')
        ->and($fresh->address_postal_code)->toBe('1011 AB')
        ->and($fresh->address_line)->toBe('Nieuwstraat 5')
        ->and($fresh->address_city)->toBeNull();

    $text = app(SchildersQuoteSummary::class)->build($fresh);
    expect($text)->toContain('Nieuwstraat 5')
        ->and($text)->toContain('1011 AB')
        ->and($text)->toContain('Klant: Piet Pietersen')
        ->and($text)->toContain('piet@example.net')
        ->and($text)->toContain('0687654321')
        ->and($text)->not->toContain('Familie Jansen')
        ->and($text)->not->toContain('Bernadottelaan')
        ->and($text)->not->toContain('Haarlem');
});

test('afronden laat hoofdgegevens van een airco-opname ongemoeid', function () {
    $user = User::factory()->create();
    $version = IntakeTemplate::query()->where('key', 'airco')->firstOrFail()->latestPublishedVersion();
    $intake = Intake::factory()->create([
        'created_by' => $user->id,
        'intake_template_version_id' => $version->id,
        'status' => IntakeStatus::Sent,
        'customer_name' => 'Airco Klant',
        'address_line' => 'Oudstraat 1',
    ]);
    IntakeAnswer::query()->create([
        'intake_id' => $intake->id,
        'question_key' => 'contact_name',
        'value' => ['text' => 'Ander Naam'],
        'answered_at' => now(),
    ]);

    try {
        app(CompleteIntake::class)->handle($intake->fresh());
    } catch (ValidationException) {
        // Onvolledig airco-dossier: afronden mag weigeren, hoofdgegevens blijven hoe dan ook staan.
    }

    expect($intake->fresh()->customer_name)->toBe('Airco Klant')
        ->and($intake->fresh()->address_line)->toBe('Oudstraat 1');
});

test('wizard opent schildersopname zonder AI-fout', function () {
    $intake = schildersIntake();

    Livewire::test(IntakeWizard::class, ['token' => $intake->access_token])
        ->assertOk()
        ->assertSee('Wat voor schilderwerk heb je nodig?');
});

test('wizard buiten toont verplichte onderdelen en gaat verder', function () {
    $intake = schildersIntake();

    Livewire::test(IntakeWizard::class, ['token' => $intake->access_token])
        ->assertSee('Wat voor schilderwerk heb je nodig?')
        ->set('form.paint_scope.value', 'exterior')
        ->call('next')
        ->assertDontSee('Beantwoord eerst deze verplichte vraag.')
        ->assertDontSeeHtml('data-testid="step-missing-alert"')
        ->assertSee('Wat moet buiten geschilderd worden?')
        ->assertSee('Kozijnen')
        ->assertSee('Hoe groot is de woning ongeveer?')
        ->assertSee('Tussenwoning')
        ->assertSee('Vrijstaand')
        ->assertSee('Appartement')
        ->assertDontSee('Wat moet binnen geschilderd worden?')
        ->assertSeeHtml('data-testid="customer-wizard-scroll"')
        ->assertSeeHtml('data-testid="customer-wizard-footer"')
        ->assertDontSee('fixed inset-x-0 bottom-0', false)
        ->set('form.exterior_surfaces.values', ['frames', 'fascia_gutter'])
        ->set('form.dwelling_size.value', 'terraced')
        ->call('next')
        ->assertDontSee('Beantwoord eerst deze verplichte vraag.')
        ->assertSee('Hoe is de staat van het werk?');
});

test('auto-advance naar buitenstap toont geen achtergebleven verplicht-melding', function () {
    $intake = schildersIntake();
    $oldKey = 'scope::paint_scope';

    $component = Livewire::test(IntakeWizard::class, ['token' => $intake->access_token])
        ->assertSet('activeStepKey', $oldKey)
        ->set('form.paint_scope.value', 'exterior')
        ->call('next', $oldKey)
        ->assertSet('showMissing', false)
        ->assertDontSeeHtml('data-testid="step-missing-alert"')
        ->assertSee('Wat moet buiten geschilderd worden?');

    // Stale Volgende met de oude key mag de melding niet aanzetten.
    $component->call('next', $oldKey)
        ->assertSet('showMissing', false)
        ->assertDontSee('Beantwoord eerst deze verplichte vraag.')
        ->assertDontSeeHtml('data-testid="step-missing-alert"');
});

test('wizard binnen toont verplichte onderdelen en gaat verder', function () {
    $intake = schildersIntake();

    Livewire::test(IntakeWizard::class, ['token' => $intake->access_token])
        ->set('form.paint_scope.value', 'interior')
        ->call('next')
        ->assertDontSee('Beantwoord eerst deze verplichte vraag.')
        ->assertSee('Wat moet binnen geschilderd worden?')
        ->assertSee('Wanden')
        ->assertSee('Omvang binnen (kamers of m²)')
        ->assertDontSee('Wat moet buiten geschilderd worden?')
        ->set('form.interior_surfaces.values', ['walls', 'ceilings'])
        ->set('form.interior_scale.text', '3 kamers')
        ->call('next')
        ->assertDontSee('Beantwoord eerst deze verplichte vraag.')
        ->assertSee('Hoe is de staat van het werk?');
});

test('wizard beide toont buiten- én binnengroep achter elkaar', function () {
    $intake = schildersIntake();

    $component = Livewire::test(IntakeWizard::class, ['token' => $intake->access_token])
        ->set('form.paint_scope.value', 'both')
        ->call('next')
        ->assertSee('Wat moet buiten geschilderd worden?')
        ->assertSee('Kozijnen')
        ->set('form.exterior_surfaces.values', ['doors'])
        ->set('form.dwelling_size.value', 'corner')
        ->call('next')
        ->assertDontSee('Beantwoord eerst deze verplichte vraag.')
        ->assertSee('Wat moet binnen geschilderd worden?')
        ->assertSee('Wanden')
        ->set('form.interior_surfaces.values', ['stairs'])
        ->set('form.interior_scale.text', 'hal en trap')
        ->call('next')
        ->assertDontSee('Beantwoord eerst deze verplichte vraag.')
        ->assertSee('Hoe is de staat van het werk?');

    expect($component)->not->toBeNull();
});

test('wizard contactgroep toont short_text-velden', function () {
    $intake = schildersIntake();
    $save = app(SaveIntakeAnswer::class);

    $save->handle($intake, 'paint_scope', null, ['value' => 'exterior']);
    $save->handle($intake, 'exterior_surfaces', null, ['values' => ['frames']]);
    $save->handle($intake, 'dwelling_size', null, ['value' => 'terraced']);
    $save->handle($intake, 'work_condition', null, ['value' => 'good']);
    $save->handle($intake, 'access_notes', null, ['values' => ['ground_floor']]);
    schildersPhoto($intake, 'overview_photos');
    $save->handle($intake, 'desired_timing', null, ['value' => 'asap']);

    Livewire::test(IntakeWizard::class, ['token' => $intake->access_token])
        ->call('goToMissing', 'site_postal_code', null)
        ->assertSee('Postcode van de woning')
        ->assertSee('Adres (straat en huisnummer)')
        ->assertSee('Jouw naam')
        ->assertSee('Telefoonnummer')
        ->assertSee('E-mailadres');
});

test('create-formulier toont schilders en verbergt profielbeheer', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('intakes.create'))
        ->assertOk()
        ->assertSee('Schildersopname')
        ->assertSee('Airco-opname')
        ->assertDontSee('>Profielbeheer<', false);
});

test('create met template_key schilders pint de nieuwste schildersversie', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('intakes.store'), [
        'template_key' => SurveyTemplates::SCHILDERS,
        'workflow_mode' => 'customer',
        'customer_name' => 'Familie Jansen',
        'customer_email' => 'familie@example.com',
        'customer_phone' => '0612345678',
        'address_postal_code' => '2037GR',
        'address_house_number' => 273,
        'address_line' => 'Bernadottelaan 273',
        'address_city' => 'Haarlem',
    ]);

    $response->assertRedirect();

    $intake = Intake::query()->latest('id')->firstOrFail();
    expect($intake->templateVersion->template->key)->toBe(SurveyTemplates::SCHILDERS)
        ->and($intake->templateVersion->version)->toBe(2);
});

test('demo start met template=schilders zet sessie-template', function () {
    config(['intake.demo.enabled' => true]);

    $this->post(route('demo.start'), ['template' => SurveyTemplates::SCHILDERS])
        ->assertRedirect(route('dashboard'));

    expect(session('public_demo_mode'))->toBeTrue()
        ->and(session('public_demo_template_key'))->toBe(SurveyTemplates::SCHILDERS);

    $user = auth()->user();
    expect($user)->not->toBeNull();

    $this->actingAs($user)
        ->get(route('intakes.create'))
        ->assertOk()
        ->assertSee('Schildersopname')
        ->assertSee('value="schilders"', false);
});

test('GET /demo/start?template=schilders werkt als deelbare demo-URL', function () {
    config(['intake.demo.enabled' => true]);

    $this->get(route('demo.start', ['template' => SurveyTemplates::SCHILDERS]))
        ->assertRedirect(route('dashboard'));

    expect(session('public_demo_template_key'))->toBe(SurveyTemplates::SCHILDERS);
});

test('schilders-werkplek toont geen airco-onderdelen', function () {
    $intake = schildersIntake();
    $user = User::query()->findOrFail($intake->created_by);

    $this->actingAs($user)
        ->get(route('intakes.workspace', $intake))
        ->assertOk()
        ->assertSee('Schildersgegevens')
        ->assertSee('Antwoorden en foto’s uit de klantopname.')
        ->assertDontSee('geen airco-onderdelen')
        ->assertDontSee('Airco-aanvraag')
        ->assertSee('data-testid="schilders-workspace"', false)
        ->assertDontSee('Ruimte toevoegen')
        ->assertDontSee('Gewenste ruimtes')
        ->assertDontSee('Begin met de gewenste ruimtes')
        ->assertDontSee('Alle onderdelen')
        ->assertDontSee('Binnen- en buitenunit')
        ->assertSee('Laat de klant de opname invullen');
});

test('schilders-werkplek toont klantantwoorden na invullen', function () {
    $intake = schildersIntake();
    $save = app(SaveIntakeAnswer::class);
    $save->handle($intake, 'paint_scope', null, ['value' => 'exterior']);
    $save->handle($intake, 'exterior_surfaces', null, ['values' => ['frames']]);
    $save->handle($intake, 'dwelling_size', null, ['value' => 'terraced']);

    $user = User::query()->findOrFail($intake->created_by);

    $this->actingAs($user)
        ->get(route('intakes.workspace', $intake))
        ->assertOk()
        ->assertSee('Antwoorden van de klant')
        ->assertSee('Type schilderwerk')
        ->assertDontSee('Ruimte toevoegen')
        ->assertDontSee('Alle onderdelen')
        ->assertDontSee('Begin met de gewenste ruimtes');
});

test('volledige binnen-flow: stappen en compleetheid', function () {
    $intake = schildersIntake();
    $save = app(SaveIntakeAnswer::class);

    $save->handle($intake, 'paint_scope', null, ['value' => 'interior']);
    $save->handle($intake, 'interior_surfaces', null, ['values' => ['walls', 'ceilings']]);
    $save->handle($intake, 'interior_scale', null, ['text' => '2 kamers']);
    $save->handle($intake, 'work_condition', null, ['value' => 'good']);
    $save->handle($intake, 'access_notes', null, ['values' => ['ground_floor']]);
    schildersPhoto($intake, 'overview_photos');
    $save->handle($intake, 'desired_timing', null, ['value' => 'orienting']);
    $save->handle($intake, 'site_postal_code', null, ['text' => '2037 GR']);
    $save->handle($intake, 'site_address', null, ['text' => 'Bernadottelaan 273']);
    $save->handle($intake, 'contact_name', null, ['text' => 'Jan Jansen']);
    $save->handle($intake, 'contact_phone', null, ['text' => '0612345678']);
    $save->handle($intake, 'contact_email', null, ['text' => 'jan@example.com']);
    $save->handle($intake, 'privacy_consent', null, ['bool' => true]);
    $save->handle($intake, 'truth_confirmation', null, ['bool' => true]);

    $refs = schildersStepRefs($intake);
    expect($refs)->toContain('interior_surfaces')
        ->and($refs)->not->toContain('exterior_surfaces');

    $version = $intake->templateVersion()->with(['sections.questions.options', 'sections.questions.rules', 'template'])->firstOrFail();
    $completeness = app(CompletenessChecker::class)->check($intake->fresh(), $version);
    expect($completeness['is_complete'])->toBeTrue();

    app(CompleteIntake::class)->handle($intake->fresh());
    expect($intake->fresh()->status)->toBe(IntakeStatus::Completed);
});

test('volledige beide-flow: stappen en compleetheid', function () {
    $intake = schildersIntake();
    $save = app(SaveIntakeAnswer::class);

    $save->handle($intake, 'paint_scope', null, ['value' => 'both']);
    $save->handle($intake, 'exterior_surfaces', null, ['values' => ['windows']]);
    $save->handle($intake, 'dwelling_size', null, ['value' => 'apartment']);
    $save->handle($intake, 'interior_surfaces', null, ['values' => ['doors_frames']]);
    $save->handle($intake, 'interior_scale', null, ['text' => 'hal']);
    $save->handle($intake, 'work_condition', null, ['value' => 'poor']);
    $save->handle($intake, 'access_notes', null, ['values' => ['high_work']]);
    schildersPhoto($intake, 'overview_photos');
    schildersPhoto($intake, 'damage_closeup_photos');
    $save->handle($intake, 'desired_timing', null, ['value' => 'asap']);
    $save->handle($intake, 'site_postal_code', null, ['text' => '2037 GR']);
    $save->handle($intake, 'site_address', null, ['text' => 'Bernadottelaan 273']);
    $save->handle($intake, 'contact_name', null, ['text' => 'Jan Jansen']);
    $save->handle($intake, 'contact_phone', null, ['text' => '0612345678']);
    $save->handle($intake, 'contact_email', null, ['text' => 'jan@example.com']);
    $save->handle($intake, 'privacy_consent', null, ['bool' => true]);
    $save->handle($intake, 'truth_confirmation', null, ['bool' => true]);

    $refs = schildersStepRefs($intake);
    expect($refs)->toContain('exterior_surfaces')
        ->and($refs)->toContain('interior_surfaces');

    $version = $intake->templateVersion()->with(['sections.questions.options', 'sections.questions.rules', 'template'])->firstOrFail();
    expect(app(CompletenessChecker::class)->check($intake->fresh(), $version)['is_complete'])->toBeTrue();

    app(CompleteIntake::class)->handle($intake->fresh());
    expect($intake->fresh()->status)->toBe(IntakeStatus::Completed);
});

test('korte samenvatting en detailpagina gebruiken schildersterminologie', function () {
    $intake = schildersIntake();
    $save = app(SaveIntakeAnswer::class);
    $save->handle($intake, 'paint_scope', null, ['value' => 'exterior']);
    $save->handle($intake, 'exterior_surfaces', null, ['values' => ['frames']]);
    $save->handle($intake, 'dwelling_size', null, ['value' => 'terraced']);
    $save->handle($intake, 'work_condition', null, ['value' => 'good']);
    $save->handle($intake, 'desired_timing', null, ['value' => 'asap']);
    schildersPhoto($intake, 'overview_photos');

    $version = $intake->templateVersion()->with(['sections.questions.options', 'template'])->firstOrFail();
    $summary = app(IntakeDossierSummaryBuilder::class)->build($intake->fresh(['answers']), $version);

    expect($summary)->toStartWith('Schildersaanvraag voor')
        ->and($summary)->toContain('Type: Buiten')
        ->and($summary)->not->toContain('Airco-aanvraag')
        ->and($summary)->not->toContain('binnenunit');

    $user = User::query()->findOrFail($intake->created_by);
    $this->actingAs($user)
        ->get(route('intakes.show', $intake->fresh()))
        ->assertOk()
        ->assertSee('Schildersaanvraag voor')
        ->assertDontSee('Airco-aanvraag')
        ->assertDontSee('niet-bedekte ruimtes')
        ->assertDontSee('installatievoorstel')
        ->assertDontSee('systeemkeuze')
        ->assertDontSeeHtml('data-testid="approval-blocked-panel"');
});

test('bedankpagina noemt het bedrijf in plaats van installateur', function () {
    $intake = schildersIntake();
    Company::query()->whereKey($intake->company_id)->update(['name' => 'Schildersbedrijf De Kwast']);
    $save = app(SaveIntakeAnswer::class);
    $save->handle($intake, 'paint_scope', null, ['value' => 'interior']);
    $save->handle($intake, 'interior_surfaces', null, ['values' => ['walls']]);
    $save->handle($intake, 'interior_scale', null, ['text' => '1 kamer']);
    $save->handle($intake, 'work_condition', null, ['value' => 'good']);
    $save->handle($intake, 'access_notes', null, ['values' => ['ground_floor']]);
    schildersPhoto($intake, 'overview_photos');
    $save->handle($intake, 'desired_timing', null, ['value' => 'asap']);
    $save->handle($intake, 'site_postal_code', null, ['text' => '2037 GR']);
    $save->handle($intake, 'site_address', null, ['text' => 'Bernadottelaan 273']);
    $save->handle($intake, 'contact_name', null, ['text' => 'Jan Jansen']);
    $save->handle($intake, 'contact_phone', null, ['text' => '0612345678']);
    $save->handle($intake, 'contact_email', null, ['text' => 'jan@example.com']);
    $save->handle($intake, 'privacy_consent', null, ['bool' => true]);
    $save->handle($intake, 'truth_confirmation', null, ['bool' => true]);

    // L2: neutrale klanttekst met de bedrijfsnaam, geen “we” en geen “je installateur”.
    Livewire::test(IntakeWizard::class, ['token' => $intake->access_token])
        ->set('completed', true)
        ->assertSee('Je gegevens zijn doorgestuurd naar Schildersbedrijf De Kwast.')
        ->assertSee('Schildersbedrijf De Kwast reageert meestal')
        ->assertDontSee('je installateur')
        ->assertDontSee('We hebben je gegevens doorgestuurd')
        ->assertSeeHtml('data-testid="thank-you-timeline"');
});

test('AI-aandachtspunt zonder overzichtsfoto wordt verworpen als foto bestaat', function () {
    $intake = schildersIntake();
    $save = app(SaveIntakeAnswer::class);
    $save->handle($intake, 'paint_scope', null, ['value' => 'exterior']);
    schildersPhoto($intake, 'overview_photos');

    $intake = $intake->fresh(['uploads', 'answers', 'templateVersion.template', 'templateVersion.sections.questions']);
    $payload = app(IntakeAttentionContextBuilder::class)->build($intake);

    expect($payload['uploads'])->not->toBeEmpty();

    $points = app(SuggestAttentionPoints::class)->applyPipelineToOutput([
        'points' => [
            [
                'code' => 'missing_overview_photos',
                'label' => 'Geen overzichtsfoto\'s geüpload; visuele inspectie van de staat van het schilderwerk is nog niet mogelijk.',
                'confidence' => 'medium',
                'evidence' => [
                    [
                        'source_type' => 'answer',
                        'reference' => $payload['answer_context'][0]['reference'],
                    ],
                ],
            ],
            [
                'code' => 'check_access',
                'label' => 'Controleer bereikbaarheid van het werk.',
                'confidence' => 'low',
                'evidence' => [
                    [
                        'source_type' => 'answer',
                        'reference' => $payload['answer_context'][0]['reference'],
                    ],
                ],
            ],
        ],
    ], $payload);

    $codes = array_column($points, 'code');
    expect($codes)->not->toContain('missing_overview_photos')
        ->and($codes)->toContain('check_access');
});

/*
|--------------------------------------------------------------------------
| Schildersfunnel-bevindingen 27 dec 2026 (K3, H6, M1, M2, M3, L2, L4)
|--------------------------------------------------------------------------
*/

/**
 * Schilders-intake met een herkenbare bedrijfsnaam en volledige contactgegevens.
 */
function schildersFixIntake(string $companyName = 'Schildersbedrijf De Kwast'): Intake
{
    $intake = schildersIntake();
    Company::query()->whereKey($intake->company_id)->update(['name' => $companyName]);
    $intake->forceFill(['customer_phone' => '0612345678'])->save();

    return $intake->fresh() ?? $intake;
}

/**
 * Alle klantantwoorden van een buiten-opname, behalve toestemming en bevestiging.
 */
function schildersFixAnswerExteriorFlow(Intake $intake, string $condition = 'good', bool $withCloseup = false): void
{
    $save = app(SaveIntakeAnswer::class);
    $save->handle($intake, 'paint_scope', null, ['value' => 'exterior']);
    $save->handle($intake, 'exterior_surfaces', null, ['values' => ['frames', 'fascia_gutter']]);
    $save->handle($intake, 'dwelling_size', null, ['value' => 'terraced']);
    $save->handle($intake, 'work_condition', null, ['value' => $condition]);
    $save->handle($intake, 'access_notes', null, ['values' => ['ground_floor']]);
    schildersPhoto($intake, 'overview_photos');
    if ($withCloseup) {
        schildersPhoto($intake, 'damage_closeup_photos');
    }
    $save->handle($intake, 'desired_timing', null, ['value' => 'within_1_3_months']);
    $save->handle($intake, 'site_postal_code', null, ['text' => '2037 GR']);
    $save->handle($intake, 'site_address', null, ['text' => 'Bernadottelaan 273']);
    $save->handle($intake, 'contact_name', null, ['text' => 'Jan Jansen']);
    $save->handle($intake, 'contact_phone', null, ['text' => '0612345678']);
    $save->handle($intake, 'contact_email', null, ['text' => 'jan@example.com']);
}

function schildersFixAnswerConsent(Intake $intake): void
{
    $save = app(SaveIntakeAnswer::class);
    $save->handle($intake, 'privacy_consent', null, ['bool' => true]);
    $save->handle($intake, 'truth_confirmation', null, ['bool' => true]);
}

function schildersFixHeading(string $html): string
{
    preg_match('/<h1[^>]*>(.*?)<\/h1>/s', $html, $matches);

    return trim(strip_tags($matches[1] ?? ''));
}

test('K3: schildersklant ziet nergens airco of installateur — wizard, foutmelding en bedankpagina', function () {
    $intake = schildersFixIntake();
    schildersFixAnswerExteriorFlow($intake);

    $component = Livewire::test(IntakeWizard::class, ['token' => $intake->access_token]);
    $htmls = [$component->html()];

    foreach (['paint_scope', 'exterior_surfaces', 'work_condition', 'access_notes', 'overview_photos', 'desired_timing', 'site_postal_code', 'privacy_consent', 'truth_confirmation'] as $questionKey) {
        $component->call('goToMissing', $questionKey, null);
        $htmls[] = $component->html();
    }

    // Privacy-foutmelding: toestemming niet aangevinkt.
    $component->call('goToMissing', 'privacy_consent', null)->call('next');
    $htmls[] = $component->html();

    // Afronden zonder bevestiging, en de bedankpagina.
    $component->set('completed', true);
    $htmls[] = $component->html();

    // Volledige pagina inclusief layout.
    $htmls[] = $this->get(route('customer.intake.show', ['token' => $intake->access_token]))->assertOk()->getContent();

    foreach ($htmls as $index => $html) {
        $lower = mb_strtolower((string) $html);
        expect($lower)->not->toContain('airco', "stap {$index} noemt airco")
            ->and($lower)->not->toContain('installateur', "stap {$index} noemt installateur");
    }
});

test('K3: privacy-foutmelding noemt het bedrijf; airco houdt zijn vaste tekst', function () {
    $intake = schildersFixIntake();
    schildersFixAnswerExteriorFlow($intake);

    Livewire::test(IntakeWizard::class, ['token' => $intake->access_token])
        ->call('goToMissing', 'privacy_consent', null)
        ->call('next')
        ->assertSee('Zonder je toestemming kan Schildersbedrijf De Kwast je gegevens niet gebruiken.')
        ->assertDontSee('Neem contact op met je installateur')
        ->assertDontSee('kunnen we je gegevens niet gebruiken');

    expect(MustAcceptQuestions::refusalMessage('privacy_consent'))
        ->toBe('Zonder je toestemming kunnen we je gegevens niet gebruiken. Neem contact op met je installateur.');
});

test('K3: klantmails voor schilders noemen geen airco of installateur', function () {
    $intake = schildersFixIntake();

    $mails = [
        (new CustomerIntakeLinkMail($intake))->render(),
        (new CustomerIntakeReminderMail($intake))->render(),
        (new CustomerFollowUpRequestMail($intake, new IntakeFollowUpRound))->render(),
    ];

    foreach ($mails as $index => $html) {
        $lower = mb_strtolower($html);
        expect($lower)->not->toContain('airco', "mail {$index} noemt airco")
            ->and($lower)->not->toContain('installateur', "mail {$index} noemt installateur")
            ->and($html)->toContain('Schildersbedrijf De Kwast');
    }

    // Airco blijft ongewijzigd.
    $aircoVersion = IntakeTemplate::query()->where('key', 'airco')->firstOrFail()->latestPublishedVersion();
    $airco = Intake::factory()->create([
        'created_by' => User::factory()->create()->id,
        'intake_template_version_id' => $aircoVersion->id,
        'status' => IntakeStatus::Sent,
    ]);
    expect((new CustomerIntakeReminderMail($airco))->render())
        ->toContain('Met jouw hulp kunnen we sneller je airco plaatsen.');
    expect((new CustomerFollowUpRequestMail($airco, new IntakeFollowUpRound))->render())
        ->toContain('Je installateur heeft nog een paar antwoorden');
});

test('K3: verlopen en vervangen klantlink noemen het bedrijf, airco houdt de installateur', function () {
    $intake = schildersFixIntake();
    $user = User::query()->findOrFail($intake->created_by);
    $oldToken = $intake->access_token;
    app(RegenerateIntakeAccessToken::class)->handle($intake, $user);

    $replaced = $this->get(route('customer.intake.show', ['token' => $oldToken]))->assertStatus(410);
    $replaced->assertSee('Schildersbedrijf De Kwast heeft je een nieuwere link gestuurd.')
        ->assertDontSee('installateur');

    $intake->forceFill(['status' => IntakeStatus::Completed])->save();
    $used = $this->get(route('customer.intake.show', ['token' => $intake->fresh()->access_token]))->assertStatus(410);
    $used->assertSee('Schildersbedrijf De Kwast bekijkt de gegevens.')
        ->assertDontSee('installateur');

    $aircoVersion = IntakeTemplate::query()->where('key', 'airco')->firstOrFail()->latestPublishedVersion();
    $airco = Intake::factory()->create([
        'created_by' => User::factory()->create()->id,
        'intake_template_version_id' => $aircoVersion->id,
        'status' => IntakeStatus::Completed,
        'access_token' => str_repeat('a', 64),
    ]);
    $this->get(route('customer.intake.show', ['token' => $airco->access_token]))
        ->assertStatus(410)
        ->assertSee('Je installateur bekijkt de gegevens.');
});

test('H6: contactgegevens uit de aanvraag staan vooraf ingevuld met Klopt dit?', function () {
    $intake = schildersFixIntake();

    Livewire::test(IntakeWizard::class, ['token' => $intake->access_token])
        ->call('goToMissing', 'site_postal_code', null)
        ->assertSet('form.site_postal_code.text', '2037 GR')
        ->assertSet('form.site_address.text', 'Bernadottelaan 273')
        ->assertSet('form.contact_name.text', 'Familie Jansen')
        ->assertSet('form.contact_phone.text', '0612345678')
        ->assertSet('form.contact_email.text', 'schilder-klant@example.com')
        ->assertSee('Klopt dit?')
        ->assertSee('Pas aan wat niet klopt.');
});

test('H6: vooringevulde contactgegevens worden bij Volgende als antwoord bewaard', function () {
    $intake = schildersFixIntake();

    $contactIndex = collect(schildersSteps($intake))->search(
        static fn (array $step): bool => $step['question_key'] === 'site_postal_code',
    );
    expect($contactIndex)->toBeInt();

    Livewire::test(IntakeWizard::class, ['token' => $intake->access_token])
        ->call('goToStep', $contactIndex)
        ->call('next')
        ->assertSet('showMissing', false)
        ->assertSee('Toestemming');

    $fresh = $intake->fresh();
    expect($fresh->answers()->where('question_key', 'contact_email')->first()?->value)
        ->toBe(['text' => 'schilder-klant@example.com'])
        ->and($fresh->answers()->where('question_key', 'contact_name')->first()?->value)
        ->toBe(['text' => 'Familie Jansen']);
});

test('H6: lege verplichte contactvelden tonen topmelding én Vul dit in. per veld', function () {
    $intake = schildersFixIntake();

    Livewire::test(IntakeWizard::class, ['token' => $intake->access_token])
        ->call('goToMissing', 'site_postal_code', null)
        ->set('form.contact_name.text', '')
        ->set('form.contact_phone.text', '')
        ->call('next')
        ->assertSet('showMissing', true)
        ->assertSeeHtml('data-testid="step-missing-alert"')
        ->assertSee('Beantwoord eerst deze verplichte vraag.')
        ->assertSeeHtml('data-testid="field-error-contact_name"')
        ->assertSeeHtml('data-testid="field-error-contact_phone"')
        ->assertDontSeeHtml('data-testid="field-error-contact_email"')
        ->assertSee('Vul dit in.')
        // De klant blijft op de stap staan.
        ->assertSee('Postcode van de woning');
});

test('H6: ongeldig e-mailadres wordt geweigerd met Vul een geldig e-mailadres in.', function () {
    $intake = schildersFixIntake();

    $contactIndex = collect(schildersSteps($intake))->search(
        static fn (array $step): bool => $step['question_key'] === 'site_postal_code',
    );
    expect($contactIndex)->toBeInt();

    $component = Livewire::test(IntakeWizard::class, ['token' => $intake->access_token])
        ->call('goToStep', $contactIndex)
        ->set('form.contact_email.text', 'test-geen-email')
        ->call('next')
        ->assertSet('showMissing', true)
        ->assertSee('Vul een geldig e-mailadres in.')
        ->assertSee('Postcode van de woning');

    foreach (['jan@localhost', 'jan@', '@example.nl', 'jan jansen@example.nl'] as $invalid) {
        $component->set('form.contact_email.text', $invalid)
            ->call('next')
            ->assertSee('Vul een geldig e-mailadres in.');
    }

    $component->set('form.contact_email.text', 'jan@example.nl')
        ->call('next')
        ->assertSet('showMissing', false)
        ->assertSee('Toestemming');
});

test('H6: een ongeldig opgeslagen e-mailadres telt niet als compleet (server-side)', function () {
    $intake = schildersFixIntake();
    schildersFixAnswerExteriorFlow($intake);
    schildersFixAnswerConsent($intake);
    app(SaveIntakeAnswer::class)->handle($intake, 'contact_email', null, ['text' => 'geen-geldig-adres']);

    $version = $intake->templateVersion()->with(['sections.questions.options', 'sections.questions.rules', 'template'])->firstOrFail();
    $check = app(CompletenessChecker::class)->check($intake->fresh(), $version);

    expect($check['is_complete'])->toBeFalse()
        ->and(collect($check['missing'])->firstWhere('question_key', 'contact_email')['reason'] ?? null)->toBe('invalid_format');

    expect(fn () => app(CompleteIntake::class)->handle($intake->fresh()))
        ->toThrow(ValidationException::class);

    app(SaveIntakeAnswer::class)->handle($intake, 'contact_email', null, ['text' => 'jan@example.nl']);
    expect(app(CompletenessChecker::class)->check($intake->fresh(), $version)['is_complete'])->toBeTrue();
});

test('M1: matig of slecht maakt de close-up verplicht met een specifieke melding en helptekst', function () {
    foreach (['moderate' => 'matig', 'poor' => 'slecht'] as $condition => $word) {
        $intake = schildersFixIntake();
        schildersFixAnswerExteriorFlow($intake, $condition);

        Livewire::test(IntakeWizard::class, ['token' => $intake->access_token])
            ->call('goToMissing', 'overview_photos', null)
            ->assertSee('Nodig omdat je schade ziet.')
            ->call('next')
            ->assertSet('showMissing', true)
            ->assertSee("Je koos ‘{$word}’. Voeg ook een close-up van de schade toe.")
            ->assertDontSee('Beantwoord eerst deze verplichte vraag.');
    }
});

test('M1: bij goede staat is de close-up optioneel en blijft de helptekst weg', function () {
    $intake = schildersFixIntake();
    schildersFixAnswerExteriorFlow($intake, 'good');

    Livewire::test(IntakeWizard::class, ['token' => $intake->access_token])
        ->call('goToMissing', 'overview_photos', null)
        ->assertDontSee('Nodig omdat je schade ziet.')
        ->call('next')
        ->assertSet('showMissing', false)
        ->assertDontSee('Voeg ook een close-up van de schade toe.');
});

test('M1: ontbreekt ook de overzichtsfoto, dan blijft de melding algemeen', function () {
    $intake = schildersFixIntake();
    $save = app(SaveIntakeAnswer::class);
    $save->handle($intake, 'paint_scope', null, ['value' => 'exterior']);
    $save->handle($intake, 'work_condition', null, ['value' => 'poor']);

    Livewire::test(IntakeWizard::class, ['token' => $intake->access_token])
        ->call('goToMissing', 'overview_photos', null)
        ->call('next')
        ->assertSet('showMissing', true)
        ->assertSee('Beantwoord eerst deze verplichte vraag.')
        ->assertDontSee('Je koos ‘slecht’');
});

test('M2: wisselen van type via Vorige bewaart foto’s en rekent de voortgang opnieuw', function () {
    $intake = schildersFixIntake();
    $save = app(SaveIntakeAnswer::class);
    $save->handle($intake, 'paint_scope', null, ['value' => 'interior']);
    $save->handle($intake, 'interior_surfaces', null, ['values' => ['walls']]);
    $save->handle($intake, 'interior_scale', null, ['text' => '2 kamers']);
    $save->handle($intake, 'work_condition', null, ['value' => 'good']);
    $save->handle($intake, 'access_notes', null, ['values' => ['ground_floor']]);
    schildersPhoto($intake, 'overview_photos');
    $save->handle($intake, 'desired_timing', null, ['value' => 'asap']);
    $uploadsBefore = $intake->fresh()->uploads()->count();

    $component = Livewire::test(IntakeWizard::class, ['token' => $intake->access_token])
        ->call('goToMissing', 'paint_scope', null)
        ->set('form.paint_scope.value', 'exterior')
        ->assertSet('progressExtraNote', 'Je wijzigt het type werk. Je eerdere foto’s blijven bewaard.')
        ->assertSee('Je eerdere foto’s blijven bewaard.');

    // Foto’s zijn niet weg: de fotostap is nog voldaan en toont de bewaarde foto.
    expect($intake->fresh()->uploads()->count())->toBe($uploadsBefore);
    $component->call('goToMissing', 'overview_photos', null)
        ->assertSeeHtml('data-testid="photo-thumb-status"');

    // Nieuwe verplichte buiten-stappen staan open → de balk springt niet naar “bijna klaar”.
    expect($component->instance()->progressHighWater)->toBeLessThanOrEqual(89);
});

test('M2: zelfde keuze opnieuw kiezen toont geen foto-melding', function () {
    $intake = schildersFixIntake();
    app(SaveIntakeAnswer::class)->handle($intake, 'paint_scope', null, ['value' => 'exterior']);
    schildersPhoto($intake, 'overview_photos');

    Livewire::test(IntakeWizard::class, ['token' => $intake->access_token])
        ->call('goToMissing', 'paint_scope', null)
        ->set('form.paint_scope.value', 'exterior')
        ->assertSet('progressExtraNote', '');
});

test('M3: vóór versturen toont de klant een controle-overzicht met Wijzigen per blok', function () {
    $intake = schildersFixIntake();
    schildersFixAnswerExteriorFlow($intake, 'moderate', true);
    schildersFixAnswerConsent($intake);

    $component = Livewire::test(IntakeWizard::class, ['token' => $intake->access_token])
        ->call('goToMissing', 'truth_confirmation', null)
        ->assertSeeHtml('data-testid="review-answers"')
        ->assertSee('Klaar om te versturen?')
        ->assertSee('Kozijnen, Boeidelen / dakgoot')
        ->assertSee('Tussenwoning')
        ->assertSee('Jan Jansen')
        ->assertSee('jan@example.com')
        ->assertSee('Binnen 1–3 maanden')
        ->assertSeeHtml('data-testid="review-answer-photos"')
        ->assertSeeHtml('data-testid="review-edit-work_condition"')
        ->assertSeeHtml('data-testid="review-edit-site_postal_code"');

    expect(substr_count($component->html(), 'data-testid="review-answer-block"'))->toBeGreaterThanOrEqual(6);
});

test('M3: Wijzigen brengt je bij de stap en daarna terug op het overzicht zonder te versturen', function () {
    $intake = schildersFixIntake();
    schildersFixAnswerExteriorFlow($intake, 'good');
    schildersFixAnswerConsent($intake);

    Livewire::test(IntakeWizard::class, ['token' => $intake->access_token])
        ->call('goToMissing', 'truth_confirmation', null)
        ->call('editFromReview', 'work_condition', null)
        ->assertSee('Hoe is de staat van het werk?')
        ->set('form.work_condition.value', 'new_build')
        ->call('next')
        ->assertSet('completed', false)
        ->assertSeeHtml('data-testid="review-answers"')
        ->assertSee('Nieuwbouw of stucwerk');

    expect($intake->fresh()->status)->not->toBe(IntakeStatus::Completed);
});

test('M3: de bedankpagina toont alle antwoorden en het foto-overzicht', function () {
    $intake = schildersFixIntake();
    $save = app(SaveIntakeAnswer::class);
    $save->handle($intake, 'paint_scope', null, ['value' => 'both']);
    $save->handle($intake, 'exterior_surfaces', null, ['values' => ['windows']]);
    $save->handle($intake, 'dwelling_size', null, ['value' => 'corner']);
    $save->handle($intake, 'interior_surfaces', null, ['values' => ['stairs']]);
    $save->handle($intake, 'interior_scale', null, ['text' => 'hal en trap']);
    $save->handle($intake, 'work_condition', null, ['value' => 'good']);
    $save->handle($intake, 'access_notes', null, ['values' => ['high_work']]);
    schildersPhoto($intake, 'overview_photos');
    $save->handle($intake, 'desired_timing', null, ['value' => 'asap']);
    $save->handle($intake, 'site_postal_code', null, ['text' => '2037 GR']);
    $save->handle($intake, 'site_address', null, ['text' => 'Bernadottelaan 273']);
    $save->handle($intake, 'contact_name', null, ['text' => 'Jan Jansen']);
    $save->handle($intake, 'contact_phone', null, ['text' => '0612345678']);
    $save->handle($intake, 'contact_email', null, ['text' => 'jan@example.com']);

    $summary = CustomerCompletionSummary::forIntake($intake->fresh());
    $labels = collect($summary['answer_groups'])->flatMap(fn (array $group): array => array_column($group['items'], 'label'))->all();
    expect($labels)->toContain('Omvang binnen (kamers of m²)')
        ->toContain('Telefoonnummer')
        ->toContain('E-mailadres')
        ->toContain('Overzichtsfoto van het werk');

    Livewire::test(IntakeWizard::class, ['token' => $intake->access_token])
        ->set('completed', true)
        ->assertSeeHtml('data-testid="thank-you-answers"')
        ->assertSee('Omvang binnen (kamers of m²)')
        ->assertSee('hal en trap')
        ->assertSee('Telefoonnummer')
        ->assertSee('0612345678')
        ->assertSee('Hoog werk (steiger of hoogwerker nodig?)')
        ->assertSee('1 foto');
});

test('M3: airco-bedankpagina houdt zijn eigen samenvatting zonder antwoordblokken', function () {
    $aircoVersion = IntakeTemplate::query()->where('key', 'airco')->firstOrFail()->latestPublishedVersion();
    $airco = Intake::factory()->create([
        'created_by' => User::factory()->create()->id,
        'intake_template_version_id' => $aircoVersion->id,
        'status' => IntakeStatus::Sent,
    ]);

    expect(CustomerCompletionSummary::forIntake($airco->fresh())['answer_groups'])->toBe([]);
});

test('L4: toestemmingsstap heeft kop Toestemming, eigen ondertitel en de volledige zin bij het vinkje', function () {
    $intake = schildersFixIntake();
    schildersFixAnswerExteriorFlow($intake);

    $component = Livewire::test(IntakeWizard::class, ['token' => $intake->access_token])
        ->call('goToMissing', 'privacy_consent', null);

    $html = $component->html();
    $heading = schildersFixHeading($html);

    expect($heading)->toContain('Toestemming')
        ->and($heading)->not->toContain('verwerking');

    $component
        ->assertSee('Dan kan Schildersbedrijf De Kwast je aanvraag bekijken en contact opnemen.')
        ->assertSee('Ik geef toestemming voor verwerking van mijn gegevens en foto’s voor deze opname.')
        ->assertDontSee('Wanneer wil je het, en hoe kan de schilder je bereiken?');
});

test('L4: de toestemmingsstap van airco blijft ongewijzigd', function () {
    $aircoVersion = IntakeTemplate::query()->where('key', 'airco')->firstOrFail()->latestPublishedVersion();
    $privacy = $aircoVersion->sections->flatMap(fn ($section) => $section->questions)->firstWhere('key', 'privacy_consent');

    expect(MustAcceptQuestions::checkboxLabel($privacy))->toBe('Ik geef toestemming');
});

test('H1/H5: schilders-bedankpagina toont Bekijk dit dossier als schilder en Vraag mijn voorstel aan', function () {
    $this->blade(
        '<x-demo-scope-notice variant="complete" :short-customer="true" :installer-return-url="$dossier" :is-schilders="true" :proposal-url="$proposal" />',
        ['dossier' => 'https://example.test/intakes/12', 'proposal' => 'https://jpwebcreation.nl/schilders/voor-niets-rijden/?utm_source=google#voorstel'],
    )
        ->assertSee('Bekijk dit dossier als schilder')
        ->assertSee('data-testid="demo-view-dossier-as-painter"', false)
        ->assertSee('href="https://example.test/intakes/12"', false)
        ->assertSee('Vraag mijn voorstel aan')
        ->assertSee('href="https://jpwebcreation.nl/schilders/voor-niets-rijden/?utm_source=google#voorstel"', false)
        ->assertDontSee('Terug naar de opname');

    // Airco-demo: ongewijzigd, geen voorstelknop.
    $this->blade(
        '<x-demo-scope-notice variant="complete" :short-customer="true" :installer-return-url="$dossier" />',
        ['dossier' => 'https://example.test/intakes/12'],
    )
        ->assertSee('Terug naar de opname')
        ->assertDontSee('Bekijk dit dossier als schilder')
        ->assertDontSee('Vraag mijn voorstel aan');
});

test('H1: de bedankpagina van een demo-opname toont de dossierknop (zonder sessie geen voorstelknop)', function () {
    $intake = schildersFixIntake();
    $intake->forceFill(['is_demo' => true])->save();
    schildersFixAnswerExteriorFlow($intake);

    Livewire::test(IntakeWizard::class, ['token' => $intake->access_token])
        ->set('completed', true)
        ->assertSee('Bekijk dit dossier als schilder')
        ->assertSeeHtml('data-testid="demo-view-dossier-as-painter"')
        ->assertSee(route('intakes.show', $intake), false)
        ->assertDontSee('Terug naar de opname')
        ->assertDontSeeHtml('data-testid="demo-proposal-cta"');
});

test('M2: Vorige zet de voortgang van een schildersopname terug naar de huidige stap', function () {
    $intake = schildersFixIntake();
    $save = app(SaveIntakeAnswer::class);
    $save->handle($intake, 'paint_scope', null, ['value' => 'interior']);
    $save->handle($intake, 'interior_surfaces', null, ['values' => ['walls']]);
    $save->handle($intake, 'interior_scale', null, ['text' => '2 kamers']);
    $save->handle($intake, 'work_condition', null, ['value' => 'good']);
    $save->handle($intake, 'access_notes', null, ['values' => ['ground_floor']]);
    schildersPhoto($intake, 'overview_photos');

    $component = Livewire::test(IntakeWizard::class, ['token' => $intake->access_token])
        ->call('goToMissing', 'desired_timing', null);

    $htmlLater = $component->html();
    preg_match('/data-testid="progress-percent">(\d+)%/', $htmlLater, $mLater);
    $laterPct = (int) ($mLater[1] ?? -1);

    $component->call('previous')->call('previous');
    preg_match('/data-testid="progress-percent">(\d+)%/', $component->html(), $mBack);
    $backPct = (int) ($mBack[1] ?? -1);

    expect($laterPct)->toBeGreaterThan(0)
        ->and($backPct)->toBeGreaterThanOrEqual(0)
        ->and($backPct)->toBeLessThan($laterPct);
});
