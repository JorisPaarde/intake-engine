<?php

declare(strict_types=1);

use App\Domains\AI\Actions\SuggestAttentionPoints;
use App\Domains\AI\Services\IntakeAttentionContextBuilder;
use App\Domains\Intake\Actions\CompleteIntake;
use App\Domains\Intake\Actions\SaveIntakeAnswer;
use App\Domains\Intake\Actions\StoreIntakeUpload;
use App\Domains\Intake\Models\Intake;
use App\Domains\Intake\Models\IntakeTemplate;
use App\Domains\Intake\Services\CompletenessChecker;
use App\Domains\Intake\Services\IntakeDossierSummaryBuilder;
use App\Domains\Intake\Services\IntakeStepBuilder;
use App\Domains\Intake\Services\VisibilityResolver;
use App\Domains\Intake\Support\CustomerCompletionSummary;
use App\Domains\Intake\Support\SurveyTemplates;
use App\Enums\IntakeStatus;
use App\Livewire\Customer\IntakeWizard;
use App\Models\User;
use Database\Seeders\IntakeTemplateSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

test('schilders template publiceert als actieve survey-template v1', function () {
    $template = IntakeTemplate::query()->where('key', SurveyTemplates::SCHILDERS)->first();

    expect($template)->not->toBeNull()
        ->and($template->is_active)->toBeTrue()
        ->and($template->name)->toBe('Schildersopname')
        ->and(SurveyTemplates::isSurvey('schilders'))->toBeTrue()
        ->and(SurveyTemplates::isSchilders('schilders'))->toBeTrue();

    $version = $template->latestPublishedVersion();
    expect($version)->not->toBeNull()
        ->and($version->version)->toBe(1);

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

test('create met template_key schilders pint schildersversie', function () {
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
        ->and($intake->templateVersion->version)->toBe(1);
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

test('bedankpagina noemt schilder in plaats van installateur', function () {
    $intake = schildersIntake();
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

    Livewire::test(IntakeWizard::class, ['token' => $intake->access_token])
        ->set('completed', true)
        ->assertSee('je schilder')
        ->assertDontSee('je installateur')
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
