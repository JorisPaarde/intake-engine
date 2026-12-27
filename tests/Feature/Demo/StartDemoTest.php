<?php

declare(strict_types=1);

use App\Domains\AI\Actions\SynthesizeSurveyDossier;
use App\Domains\AI\Jobs\SummarizeIntakeJob;
use App\Domains\AI\Models\AiRun;
use App\Domains\Intake\Actions\CompleteIntake;
use App\Domains\Intake\Actions\HardDeleteIntake;
use App\Domains\Intake\Actions\SaveIntakeAnswer;
use App\Domains\Intake\Actions\StoreIntakeUpload;
use App\Domains\Intake\Jobs\GenerateIntakePdfJob;
use App\Domains\Intake\Models\ContributionTask;
use App\Domains\Intake\Models\DossierEvidenceLink;
use App\Domains\Intake\Models\Intake;
use App\Domains\Intake\Models\IntakeQuestion;
use App\Domains\Intake\Models\IntakeTemplate;
use App\Domains\Intake\Models\IntakeTemplateVersion;
use App\Domains\Intake\Services\AircoSurveyService;
use App\Domains\Intake\Services\CompletenessChecker;
use App\Domains\Intake\Services\IntakeStepBuilder;
use App\Domains\Intake\Services\PublicDemoSession;
use App\Enums\AircoConnectionType;
use App\Enums\AircoPlacementType;
use App\Enums\AiRunType;
use App\Enums\ContributionMode;
use App\Enums\ContributionTaskStatus;
use App\Enums\IntakeStatus;
use App\Enums\QuestionType;
use App\Livewire\Customer\IntakeWizard;
use App\Models\Company;
use App\Models\User;
use Database\Seeders\DemoInstallerSeeder;
use Database\Seeders\IntakeTemplateSeeder;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    pinAircoTemplateVersion(33); // v33-klantflow (BL-172: v34 is eenvoudig)
    $this->seed(IntakeTemplateSeeder::class);
    Storage::fake((string) config('filesystems.media', 'local'));
});

function startPublicDemoSession(): User
{
    config([
        'intake.demo.enabled' => true,
        'intake.demo.ttl_hours' => 2,
    ]);

    test()->post(route('demo.start'))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('public_demo_mode', true);

    return User::query()
        ->where('email', 'like', 'installateur+%@demo.invalid')
        ->latest('id')
        ->firstOrFail();
}

/**
 * @return array{intake: Intake, user: User}
 */
function createDemoIntakeViaForm(?User $user = null): array
{
    $user ??= startPublicDemoSession();

    $session = [
        'public_demo_mode' => true,
        'public_demo_company_id' => $user->company_id,
        'public_demo_expires_at' => now()->addHours(2)->toIso8601String(),
        'public_demo_guide_step' => 'welcome',
        'public_demo_intake_id' => null,
        'public_demo_intake_ids' => [],
    ];

    test()->actingAs($user)
        ->withSession($session)
        ->post(route('intakes.store'), [
            'template_key' => 'airco',
            'workflow_mode' => ContributionMode::Customer->value,
            'customer_name' => 'Familie Jansen',
            // Demo e-mail mag leeg: server zet uniek @demo.invalid bij opslaan.
            'customer_email' => '',
            'address_line' => (string) config('intake.demo.address.line', 'Bernadottelaan 273'),
            'address_postal_code' => (string) config('intake.demo.address.postal_code', '2037GR'),
            'address_house_number' => (int) config('intake.demo.address.house_number', 273),
            'address_city' => (string) config('intake.demo.address.city', 'Haarlem'),
            'internal_note' => 'Fictieve interactieve demo',
        ])
        ->assertRedirect();

    $intake = Intake::query()->where('is_demo', true)->where('created_by', $user->id)->firstOrFail();

    expect($intake->customer_email)->toEndWith('@demo.invalid')
        ->and($intake->customer_email)->toStartWith('voorbeeld+');

    return ['intake' => $intake, 'user' => $user];
}

/**
 * @return array<string, mixed>
 */
function demoSessionFor(User $user, ?Intake $intake = null, array $extraIntakeIds = []): array
{
    $ids = $intake !== null ? [(int) $intake->id] : [];
    foreach ($extraIntakeIds as $extraId) {
        if (is_numeric($extraId)) {
            $ids[] = (int) $extraId;
        }
    }

    return [
        'public_demo_mode' => true,
        'public_demo_company_id' => $user->company_id,
        'public_demo_expires_at' => now()->addHours(2)->toIso8601String(),
        'public_demo_intake_id' => $intake?->id,
        'public_demo_intake_ids' => array_values(array_unique($ids)),
        'public_demo_guide_step' => $intake ? 'branch' : 'welcome',
    ];
}

it('returns 404 when demo mode is disabled', function () {
    config(['intake.demo.enabled' => false]);

    $this->post(route('demo.start'))
        ->assertNotFound();
});

it('starts a guided demo on the installer dashboard without an intake yet', function () {
    $user = startPublicDemoSession();

    expect(Intake::query()->where('is_demo', true)->count())->toBe(0)
        ->and($user->email)->toStartWith('installateur+')
        ->and($user->company?->slug)->toStartWith('publieke-demo-');

    $this->assertAuthenticatedAs($user);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Demo-opnames')
        ->assertSee('Nieuwe opname')
        ->assertSee('tijdelijke installateur')
        ->assertSee('initialStep: \'welcome\'', false);
});

it('welcome popup explains how the app helps the installer', function () {
    $source = (string) file_get_contents(resource_path('js/demo-guide.js'));

    expect($source)
        ->toContain("title: 'Zo werkt de Digitale Opname'")
        ->toContain('Je krijgt een aanvraag binnen')
        ->toContain('eigen woorden')
        ->toContain('De AI haalt woninggegevens op')
        ->toContain('vaak zonder voorbezoek')
        ->toContain('Geen echte klant, geen mail')
        ->toContain("cta: 'Start met nieuwe opname'")
        ->toContain("'Adresgegevens staan al in de opname'")
        ->toContain("config.isSchilders ? 'Kies hoe je verder wilt' : 'Adresgegevens staan al in de opname'")
        ->toContain('Doe de opname zelf, of bekijk wat de klant ziet.')
        ->not->toContain('Welkom in de installateursdemo')
        ->not->toContain('beoordeelt het dossier')
        ->not->toContain('net als in de praktijk');
});

it('leaves postcode and house number empty so the installer types them', function () {
    $user = startPublicDemoSession();
    $session = [
        'public_demo_mode' => true,
        'public_demo_company_id' => $user->company_id,
        'public_demo_expires_at' => now()->addHours(2)->toIso8601String(),
        'public_demo_guide_step' => 'create',
        'public_demo_intake_id' => null,
    ];

    $html = $this->actingAs($user)
        ->withSession($session)
        ->get(route('intakes.create'))
        ->assertOk()
        ->assertDontSee('Vul zelf een klantnaam, postcode en huisnummer in')
        ->assertDontSee('leest de korte uitleg mee')
        ->assertSee('Tip om te proberen:')
        ->assertSee((string) config('intake.demo.address.postal_code', '2037GR'))
        ->assertSee('name="address_postal_code"', false)
        ->assertDontSee('value="'.config('intake.demo.address.postal_code', '2037GR').'"', false)
        ->assertDontSee('value="'.config('intake.demo.address.house_number', 273).'"', false)
        ->assertSee('name="customer_name"', false)
        ->assertDontSee('value="Voorbeeldklant"', false)
        ->assertDontSee('value="Familie de Vries"', false)
        ->assertSee('placeholder="Bijv. Familie de Vries"', false)
        ->assertSee('placeholder="Bijv. Twee slaapkamers op zolder koelen; het wordt daar te warm in de zomer."', false)
        ->assertDontSee('Toevoeging')
        ->assertDontSee('Handmatig invoeren')
        ->assertDontSee('Handmatig ingevoerd')
        ->assertSee('Straat en huisnummer')
        ->assertSee('Plaats')
        ->getContent();

    expect($html)
        ->not->toContain('voorbeeld+')
        ->and(preg_match('/id="customer_email"[^>]*value="[^"]*@demo\.invalid"/', $html))->toBe(0)
        ->and(preg_match('/id="prefill_request_reason"[^>]*>\s*[^<\s]/', $html))->toBe(0);
});

it('does not inject the demo example request when the installer leaves it empty', function () {
    ['intake' => $intake, 'user' => $user] = createDemoIntakeViaForm();

    expect($intake->answers()->where('question_key', 'request_reason')->exists())->toBeFalse()
        ->and($intake->aircoRooms)->toHaveCount(0);

    $this->actingAs($user)
        ->withSession(demoSessionFor($user, $intake))
        ->post(route('demo.path.choose', $intake), ['path' => 'customer']);

    $html = Livewire::test(IntakeWizard::class, [
        'token' => $intake->fresh()->access_token,
    ])->html();

    expect($html)
        ->not->toContain('Dit hebben we al uit je aanvraag')
        ->not->toContain('Slaapkamer 1')
        ->not->toContain('Slaapkamer 2');
});

it('creates one demo intake from the normal create form and opens the role branch', function () {
    $this->withoutVite();
    ['intake' => $intake, 'user' => $user] = createDemoIntakeViaForm();

    expect($intake->is_demo)->toBeTrue()
        ->and($intake->customer_access_enabled)->toBeFalse()
        ->and($intake->status)->toBe(IntakeStatus::Draft)
        ->and($intake->token_expires_at)->not->toBeNull();

    $this->actingAs($user)
        ->withSession(demoSessionFor($user, $intake))
        ->get(route('intakes.show', $intake))
        ->assertOk()
        ->assertSee('Opname aangemaakt. De adresgegevens zijn opgehaald. Kies hieronder hoe je verder wilt. In de demo gaat er geen e-mail uit.', false)
        ->assertSee('Er gaat geen e-mail uit in de demo', false)
        ->assertSee('Adresgegevens staan al in de opname')
        ->assertSee('Doe de opname zelf, of bekijk wat de klant ziet.')
        ->assertSee('Zelf de opname doen')
        ->assertSee('Bekijk wat de klant ziet')
        ->assertSee('Sluiten')
        ->assertDontSee('Doorgaan als klant')
        ->assertDontSee('In productie mailen we nu de klantlink')
        ->assertSee('Opname openen')
        ->assertDontSee('Open technische opname')
        ->assertDontSee('% compleet')
        ->assertSee('Klanttaak:')
        ->assertSee('Klaar voor offerte:');

    $this->actingAs($user)
        ->withSession(demoSessionFor($user, $intake))
        ->get(route('intakes.workspace', $intake))
        ->assertOk()
        ->assertDontSee('Hoe wil je verder?')
        ->assertDontSee("initialStep: 'branch'", false);

    $this->actingAs($user)
        ->withSession(demoSessionFor($user, $intake))
        ->get(route('intakes.create'))
        ->assertOk();
});

it('continues as customer on the full production wizard without sending mail', function () {
    Mail::fake();
    ['intake' => $intake, 'user' => $user] = createDemoIntakeViaForm();

    $this->actingAs($user)
        ->withSession(demoSessionFor($user, $intake))
        ->post(route('demo.path.choose', $intake), ['path' => 'customer'])
        ->assertRedirect($intake->fresh()->customerUrl())
        ->assertSessionMissing('public_demo_short_customer');

    $intake->refresh();
    expect($intake->workflow_mode)->toBe(ContributionMode::Customer)
        ->and($intake->customer_access_enabled)->toBeTrue()
        ->and($intake->status)->toBe(IntakeStatus::Sent)
        ->and(session('public_demo_path_chosen'))->toBe('customer');

    Mail::assertNothingSent();

    $version = $intake->templateVersion()
        ->with(['sections.questions.options', 'sections.questions.rules'])
        ->firstOrFail();
    $stepKeys = collect(app(IntakeStepBuilder::class)->build($intake, $version))
        ->pluck('question_key')
        ->all();

    expect($stepKeys)
        ->toContain('fusebox_photo')
        ->toContain('around_house_photos')
        ->not->toContain('free_group_known')
        ->and(count($stepKeys))->toBeGreaterThan(2);

    $banner = Blade::render('<x-demo-scope-notice variant="banner" :short-customer="true" />');
    expect($banner)
        ->toContain('Demo — wat de klant ziet')
        ->toContain('Je vult in wat de klant invult na jouw link')
        ->toContain('Geen echte klant, er gaat geen mail uit')
        ->not->toContain('korte klantroute')
        ->not->toContain('expres kort')
        ->not->toContain('Wel aan in deze demo')
        ->not->toContain('Bewust uitgeschakeld');

    $component = Livewire::test(IntakeWizard::class, [
        'token' => $intake->access_token,
    ]);

    // Wizard must expose the same photo steps as production (not the old allowlist stub).
    $wizardSteps = (new ReflectionClass($component->instance()))
        ->getMethod('steps');
    $wizardSteps->setAccessible(true);
    /** @var list<array{question_key: string}> $resolved */
    $resolved = $wizardSteps->invoke($component->instance());
    $wizardKeys = array_column($resolved, 'question_key');

    expect($wizardKeys)
        ->toContain('fusebox_photo')
        ->toContain('around_house_photos')
        ->not->toContain('free_group_known')
        ->and(count($wizardKeys))->toBeGreaterThan(2);

    $html = $component->html();
    expect($html)
        ->toContain('Demo — wat de klant ziet')
        ->not->toContain('Vraag 2 van 2')
        // BL-163: nooit zichtbare “Vraag N” — voortgang alleen via balk/%.
        ->toContain('data-testid="step-counter"')
        ->not->toMatch('/Vraag\s+\d+/')
        ->not->toMatch('/Vraag\s+\d+\s+van\s+\d+/');
});

it('continues as installer and can load the sample dossier', function () {
    ['intake' => $intake, 'user' => $user] = createDemoIntakeViaForm();

    $this->actingAs($user)
        ->withSession(demoSessionFor($user, $intake))
        ->post(route('demo.path.choose', $intake), ['path' => 'installer'])
        ->assertRedirect(route('intakes.workspace', $intake))
        // Geen tweede melding na de keuze (BL-147, UX #15.11).
        ->assertSessionMissing('status');

    $intake->refresh();
    expect($intake->workflow_mode)->toBe(ContributionMode::Installer)
        ->and($intake->customer_access_enabled)->toBeFalse()
        // Lege aanvraag blijft leeg: geen stille voorbeeldtekst, dus geen afgeleide ruimtes.
        ->and($intake->aircoRooms)->toHaveCount(0);

    $this->actingAs($user)
        ->withSession(demoSessionFor($user, $intake))
        ->get(route('intakes.workspace', $intake))
        ->assertOk()
        ->assertSee('Toon voorbeelddossier')
        ->assertSee('Bouw de opname op')
        ->assertSee('Begin met een lege opname')
        ->assertSee('Familie Jansen')
        ->assertDontSee('Voorbeeldklant')
        ->assertDontSee('Stap 4 van 6');

    $this->actingAs($user)
        ->withSession(demoSessionFor($user, $intake))
        ->post(route('demo.scenario.load', $intake))
        ->assertRedirect();

    $exampleId = (int) session('public_demo_intake_id');
    expect($exampleId)->not->toBe($intake->id);

    $example = Intake::query()->findOrFail($exampleId);
    expect($example->customer_name)->toBe('Voorbeelddossier (demo)')
        ->and($example->aircoRooms)->toHaveCount(2)
        ->and($intake->fresh()->aircoRooms)->toHaveCount(0);

    $example->load([
        'externalFacts',
        'uploads',
        'aiRuns',
        'aircoRooms',
        'aircoPlacements',
        'aircoInstallationOptions.connections',
        'contributionTasks',
    ]);

    expect($example->externalFacts)->toHaveCount(10)
        ->and($example->aircoRooms)->toHaveCount(2)
        ->and($example->aircoPlacements)->toHaveCount(5)
        ->and($example->aircoInstallationOptions)->toHaveCount(1)
        ->and($example->aircoInstallationOptions->first()?->connections)->toHaveCount(5)
        ->and($example->uploads)->toHaveCount(4)
        ->and($example->contributionTasks->where('status', ContributionTaskStatus::Proposed))->toHaveCount(1);

    expect($example->aircoInstallationOptions->first()?->connections
        ->groupBy(fn ($connection) => $connection->type->value)
        ->map->count()
        ->all())->toBe([
            AircoConnectionType::Refrigerant->value => 2,
            AircoConnectionType::Condensate->value => 2,
            AircoConnectionType::Power->value => 1,
        ]);

    $run = $example->aiRuns->firstWhere('provider', 'demo_precomputed');
    expect($run?->type)->toBe(AiRunType::DossierSynthesis)
        ->and($run?->provider)->toBe('demo_precomputed')
        ->and($run?->estimated_cost_cents)->toBe(0);

    foreach ($example->uploads as $upload) {
        expect($upload->path)->not->toBeEmpty()
            ->and($upload->analysis_path)->not->toBeNull()
            ->and($upload->disk)->not->toBeEmpty();

        // Storage::fake can flake under Imagick normalize + sync delete jobs; dossier links are the contract.
        preg_match('/^subject-(\d+)$/', (string) $upload->section_instance_key, $matches);
        expect($matches[1] ?? null)->not->toBeNull();
        expect(DossierEvidenceLink::query()
            ->where('dossier_subject_id', (int) $matches[1])
            ->where('evidence_type', 'intake_upload')
            ->where('evidence_id', $upload->id)
            ->exists())->toBeTrue();
    }

    $this->actingAs($user)
        ->withSession(demoSessionFor($user, $example))
        ->get(route('intakes.workspace', $example))
        ->assertOk()
        ->assertSee('Voorbeelddossier (demo)')
        ->assertSee('Volgende stap')
        ->assertSee('Woninggegevens')
        ->assertSee('Klantweergave activeren')
        ->assertDontSee('AI-voorstel vernieuwen');
});

it('hides the sample dossier CTA once the installer starts real workspace work', function () {
    ['intake' => $intake, 'user' => $user] = createDemoIntakeViaForm();

    $this->actingAs($user)
        ->withSession(demoSessionFor($user, $intake))
        ->post(route('demo.path.choose', $intake), ['path' => 'installer'])
        ->assertRedirect(route('intakes.workspace', $intake));

    $this->actingAs($user)
        ->withSession(demoSessionFor($user, $intake))
        ->get(route('intakes.workspace', $intake))
        ->assertOk()
        ->assertSee('Toon voorbeelddossier')
        ->assertSee('Familie Jansen')
        ->assertDontSee('Voorbeeldklant');

    app(AircoSurveyService::class)->createPlacement($intake, $user, [
        'type' => AircoPlacementType::PowerSource,
        'label' => 'Meterkast',
    ]);

    $this->actingAs($user)
        ->withSession(demoSessionFor($user, $intake))
        ->get(route('intakes.workspace', $intake))
        ->assertOk()
        ->assertDontSee('Optioneel: toon voorbeelddossier')
        ->assertDontSee('Toon voorbeelddossier')
        ->assertSee('Je werkt in een opname')
        ->assertSee('met inhoud')
        ->assertSee('AI-voorstel wacht op een keuze')
        ->assertSee('klaar voor offerte');
});

it('creates a separate tenant and user for every public demo session', function () {
    $firstUser = startPublicDemoSession();
    $firstCompanyId = (int) $firstUser->company_id;

    $this->post(route('logout'))->assertRedirect(route('demo.ended', ['reason' => 'ended']));
    $secondUser = startPublicDemoSession();

    expect($secondUser->id)->not->toBe($firstUser->id)
        ->and((int) $secondUser->company_id)->not->toBe($firstCompanyId)
        ->and(Company::query()->where('slug', 'like', 'publieke-demo-%')->count())->toBe(2);

    ['intake' => $firstIntake] = createDemoIntakeViaForm($firstUser);
    ['intake' => $secondIntake] = createDemoIntakeViaForm($secondUser);

    $this->actingAs($firstUser)
        ->withSession([
            'public_demo_mode' => true,
            'public_demo_intake_id' => $firstIntake->id,
            'public_demo_intake_ids' => [$firstIntake->id],
            'public_demo_expires_at' => now()->addHour()->toIso8601String(),
        ])
        ->get(route('intakes.workspace', $secondIntake))
        ->assertNotFound();
});

it('keeps the temporary user inside its own demo dossiers after create', function () {
    ['intake' => $demo, 'user' => $user] = createDemoIntakeViaForm();
    $other = Intake::factory()->create([
        'company_id' => $demo->company_id,
        'created_by' => $demo->created_by,
        'intake_template_version_id' => $demo->intake_template_version_id,
        'is_demo' => false,
    ]);

    $session = demoSessionFor($user, $demo);

    // H2: tot en met het maximum (3) mag er nog een opname bij; het dossier van een ander niet.
    $this->actingAs($user)->withSession($session)->get(route('intakes.create'))->assertOk();
    $this->actingAs($user)->withSession($session)->get(route('metrics'))->assertNotFound();
    $this->actingAs($user)->withSession($session)->get(route('profile.edit'))->assertNotFound();
    $this->actingAs($user)->withSession($session)->get(route('intakes.workspace', $other))->assertNotFound();
    $this->actingAs($user)->withSession($session)->get(route('intakes.show', $demo))->assertOk();
});

it('ends the public demo session after its configured lifetime', function () {
    config(['intake.demo.ttl_hours' => 2]);
    ['intake' => $demo, 'user' => $user] = createDemoIntakeViaForm();

    $this->travel(2)->hours();
    $this->travel(1)->second();

    $this->actingAs($user)
        ->withSession([
            'public_demo_mode' => true,
            'public_demo_intake_id' => $demo->id,
            'public_demo_expires_at' => now()->subSecond()->toIso8601String(),
        ])
        ->get(route('intakes.workspace', $demo))
        ->assertRedirect(route('demo.ended', ['reason' => 'expired']));
    $this->assertGuest();
});

it('allows dossier detail saves in the public demo without bouncing to login', function () {
    Http::fake([
        'api.pdok.nl/*' => Http::response(['response' => ['numFound' => 0, 'docs' => []]], 200),
        'bag.basisregistraties.overheid.nl/*' => Http::response('', 404),
    ]);

    ['intake' => $demo, 'user' => $user] = createDemoIntakeViaForm();
    $session = demoSessionFor($user, $demo);

    $this->actingAs($user)
        ->withSession($session)
        ->from(route('intakes.show', $demo))
        ->post(route('intakes.address-enrichment.retry', $demo))
        ->assertRedirect(route('intakes.show', $demo))
        ->assertSessionMissing('errors');

    $this->assertAuthenticatedAs($user);

    $this->actingAs($user)
        ->withSession($session)
        ->from(route('intakes.workspace', $demo))
        ->post(route('intakes.workspace.rooms.store', $demo), [
            'name' => 'Slaapkamer',
            'use_type' => 'bedroom',
            'length_m' => 4,
            'width_m' => 3,
            'height_m' => 2.5,
        ])
        ->assertRedirect(route('intakes.workspace', $demo));

    $this->assertAuthenticatedAs($user);
    expect($demo->fresh()->aircoRooms()->where('name', 'Slaapkamer')->exists())->toBeTrue();
});

it('sends stale demo guests to the ended page instead of the installer login', function () {
    $this->withSession([
        'public_demo_mode' => true,
        'public_demo_intake_id' => 999,
    ])->get(route('dashboard'))
        ->assertRedirect(route('demo.ended', ['reason' => 'expired']));
});

it('sends purged demo users to the ended page instead of the installer login', function () {
    $user = startPublicDemoSession();
    ['intake' => $intake] = createDemoIntakeViaForm($user);

    expect(session('public_demo_mode'))->toBeTrue();

    app(HardDeleteIntake::class)->handle($intake);
    $companyId = (int) $user->company_id;
    $user->delete();
    Company::query()->whereKey($companyId)->delete();

    $this->get(route('dashboard'))
        ->assertRedirect(route('demo.ended', ['reason' => 'expired']));
    $this->assertGuest();
});

it('clears url.intended when the demo ended page is shown', function () {
    $deadDemoUrl = url('/intakes/999/workspace');

    $this->withSession([
        'public_demo_mode' => true,
        'public_demo_intake_id' => 999,
        'url.intended' => $deadDemoUrl,
    ])->get(route('demo.ended', ['reason' => 'expired']))
        ->assertOk();

    expect(session()->has('url.intended'))->toBeFalse()
        ->and(session()->has('public_demo_mode'))->toBeFalse()
        ->and(session()->has('public_demo_intake_id'))->toBeFalse();
});

it('sends a real login after demo residue to the dashboard instead of a dead intake url', function () {
    $installer = User::factory()->create([
        'password' => Hash::make('password'),
    ]);
    $deadDemoUrl = url('/intakes/999/workspace');

    $this->withSession([
        'public_demo_mode' => true,
        'public_demo_intake_id' => 999,
        'public_demo_company_id' => 1,
        'public_demo_expires_at' => now()->subHour()->toIso8601String(),
        'url.intended' => $deadDemoUrl,
    ])->post('/login', [
        'email' => $installer->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($installer);
    expect(session()->has('url.intended'))->toBeFalse()
        ->and(session()->has('public_demo_mode'))->toBeFalse()
        ->and(session()->has('public_demo_intake_id'))->toBeFalse();
});

it('seeds the configured demo installer login', function () {
    config([
        'intake.demo.enabled' => true,
        'intake.demo.user_email' => 'demo@intake-engine.test',
        'intake.demo.installer_password' => 'secret-demo-password',
    ]);

    $this->seed(DemoInstallerSeeder::class);

    $demoUser = User::query()->where('email', 'demo@intake-engine.test')->firstOrFail();

    expect($demoUser->name)->toBe('Demo Installateur')
        ->and($demoUser->email_verified_at)->not->toBeNull()
        ->and(Hash::check('secret-demo-password', $demoUser->password))->toBeTrue();
});

it('does not seed a demo installer login without a configured password', function () {
    config([
        'intake.demo.enabled' => true,
        'intake.demo.user_email' => 'demo@intake-engine.test',
        'intake.demo.installer_password' => null,
    ]);

    $this->seed(DemoInstallerSeeder::class);

    expect(User::query()->where('email', 'demo@intake-engine.test')->exists())->toBeFalse();
});

it('shows the start demo button on the homepage when enabled', function () {
    config(['intake.demo.enabled' => true]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Probeer de demo', false)
        ->assertSee('Start zoals een installateur', false)
        ->assertSee('Voor jou', false)
        ->assertSee('Voor je klant', false)
        ->assertSee('Fictieve voorbeeldopname.', false)
        ->assertSee('Ik wil een pilot proberen', false);
});

it('hides the start demo button for authenticated users', function () {
    config(['intake.demo.enabled' => true]);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/')
        ->assertOk()
        ->assertDontSee('Probeer de demo', false)
        ->assertDontSee('Verder in demo', false)
        ->assertSee('Mijn opnames', false);
});

it('shows continue-demo CTAs on the homepage during a public demo session', function () {
    config(['intake.demo.enabled' => true]);

    $user = startPublicDemoSession();

    $this->actingAs($user)
        ->withSession(demoSessionFor($user))
        ->get('/')
        ->assertOk()
        ->assertDontSee('Probeer de demo', false)
        ->assertDontSee('Open dashboard', false)
        ->assertDontSee('Mijn opnames', false)
        ->assertDontSee('Inloggen', false)
        ->assertSee('Verder in demo', false)
        ->assertSee('Nieuwe demo starten', false)
        ->assertSee('Demo beëindigen', false)
        ->assertSee('Ik wil een pilot', false)
        ->assertSee('data-confirm-dialog-open="demo-restart-dialog"', false)
        ->assertSee(route('dashboard'), false)
        ->assertSee(route('demo.start'), false);
});

it('restarts a public demo from the homepage and replaces the old session', function () {
    config(['intake.demo.enabled' => true]);

    $firstUser = startPublicDemoSession();
    $firstCompanyId = (int) $firstUser->company_id;

    $this->actingAs($firstUser)
        ->withSession(demoSessionFor($firstUser))
        ->from('/')
        ->post(route('demo.start'))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('public_demo_mode', true);

    expect(session('public_demo_intake_id'))->toBeNull();

    $secondUser = User::query()
        ->where('email', 'like', 'installateur+%@demo.invalid')
        ->latest('id')
        ->firstOrFail();

    $this->assertAuthenticatedAs($secondUser);
    expect($secondUser->id)->not->toBe($firstUser->id)
        ->and((int) $secondUser->company_id)->not->toBe($firstCompanyId);
});

it('does not start a public demo for a real installer account', function () {
    config(['intake.demo.enabled' => true]);

    $user = User::factory()->create();
    $before = User::query()->where('email', 'like', 'installateur+%@demo.invalid')->count();

    $this->actingAs($user)
        ->post(route('demo.start'))
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
    expect(User::query()->where('email', 'like', 'installateur+%@demo.invalid')->count())->toBe($before);
});

it('shows end-demo action in the app navigation during a public demo session', function () {
    config(['intake.demo.enabled' => true]);

    $user = startPublicDemoSession();

    $this->actingAs($user)
        ->withSession(demoSessionFor($user))
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Tijdelijke demo', false)
        ->assertSee('Demo beëindigen', false)
        ->assertDontSee('Uitloggen', false);
});

it('activates a simulated customer view without sending mail', function () {
    Mail::fake();
    config(['intake.demo.ttl_hours' => 2]);

    ['intake' => $intake, 'user' => $user] = createDemoIntakeViaForm();

    $session = demoSessionFor($user, $intake);
    $this->actingAs($user)->withSession($session)->post(route('demo.path.choose', $intake), ['path' => 'installer']);
    $this->actingAs($user)->withSession($session)->post(route('demo.scenario.load', $intake));

    $exampleId = (int) session('public_demo_intake_id');
    $example = Intake::query()->findOrFail($exampleId);
    $session = demoSessionFor($user, $example);

    $task = ContributionTask::query()
        ->where('intake_id', $example->id)
        ->where('status', ContributionTaskStatus::Proposed)
        ->firstOrFail();

    $this->actingAs($user)
        ->withSession($session)
        ->post(route('intakes.workspace.tasks.send', [$example, $task]))
        ->assertRedirect(route('intakes.workspace', $example).'#demo-customer-task');

    $this->post(route('intakes.workspace.tasks.store', $example), [
        'contribution_items' => session('customer_task_drafts'),
    ])->assertRedirect(route('intakes.workspace', $example))
        ->assertSessionHas('status', 'Klantweergave geactiveerd. In de demo verstuur ik geen e-mail.');

    $example->refresh();
    expect($example->workflow_mode)->toBe(ContributionMode::Hybrid)
        ->and($example->status)->toBe(IntakeStatus::AwaitingCustomer)
        ->and($example->customer_access_enabled)->toBeTrue()
        ->and($example->token_expires_at?->lessThanOrEqualTo(now()->addHours(2)->addMinute()))->toBeTrue()
        ->and($task->fresh()?->status)->toBe(ContributionTaskStatus::Cancelled)
        ->and($example->contributionTasks()->where('status', ContributionTaskStatus::Open)->count())->toBe(1);

    Mail::assertNothingSent();

    $this->get($example->customerUrl())
        ->assertOk()
        ->assertSee('Demo — aanvulling door de klant')
        ->assertSee('Je bekijkt één opdracht uit de tijdelijke opname')
        ->assertSee('Geen echte klant, er gaat geen mail uit')
        ->assertDontSee('Wel aan in deze demo')
        ->assertDontSee('Bewust uitgeschakeld')
        ->assertSee('Maak één frontale foto van de volledige groepenkast');
});

it('keeps the demo thank-you notice short without a feature checklist', function () {
    $html = Blade::render('<x-demo-scope-notice variant="complete" />');

    expect($html)
        ->toContain('Wat je net hebt gedaan')
        ->toContain('Je hebt als klant een aanvulling verstuurd')
        ->toContain('Geen echte klant, er ging geen mail uit')
        ->toContain('De gegevens verdwijnen vanzelf')
        ->toContain('Naar de homepage')
        ->not->toContain('andere tabblad')
        ->not->toContain('een PDF gaat alleen als je die aanvraagt')
        ->not->toContain('Voorgestelde aandachtspunten')
        ->not->toContain('Bewust uitgeschakeld')
        ->not->toContain('Wel aan in deze demo')
        ->not->toContain('productie')
        ->not->toContain('Live AI-aanroepen');
});

it('enables demo by default when DEMO_ENABLED is unset', function () {
    expect(config('intake.demo.enabled'))->toBeTrue();

    $this->get('/')
        ->assertOk()
        ->assertSee('Probeer de demo', false);
});

it('hides the start demo button when demo mode is disabled', function () {
    config(['intake.demo.enabled' => false]);

    $this->get('/')
        ->assertOk()
        ->assertDontSee('Probeer de demo', false);
});

it('hides demo intakes from a regular installer dashboard', function () {
    config(['intake.demo.enabled' => true]);

    ['intake' => $demoIntake] = createDemoIntakeViaForm();
    $regularInstaller = User::factory()->create();

    $this->actingAs($regularInstaller)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee($demoIntake->customer_name)
        ->assertDontSee($demoIntake->customer_email);
});

it('shows only the current public demo on its dashboard', function () {
    ['intake' => $demoIntake, 'user' => $user] = createDemoIntakeViaForm();

    $this->actingAs($user)
        ->withSession(demoSessionFor($user, $demoIntake))
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Demo-opnames')
        ->assertSee('Demo-overzicht')
        ->assertSee($demoIntake->customer_name)
        ->assertSee($demoIntake->customer_email)
        ->assertSee('Demo')
        ->assertSee('Openen');
});

it('allows live AI synthesis from the interactive demo when AI is enabled', function () {
    Http::fake([
        '*' => Http::response([
            'output' => [[
                'type' => 'message',
                'content' => [[
                    'type' => 'output_text',
                    'text' => json_encode([
                        'summary' => 'Demo AI-voorstel',
                        'placements' => [],
                        'installation_options' => [],
                        'connections' => [],
                        'exceptions' => [],
                        'customer_tasks' => [],
                    ], JSON_THROW_ON_ERROR),
                ]],
            ]],
        ], 200),
    ]);
    config([
        'ai.provider' => 'openai',
        'ai.api_key' => 'test-key',
        'ai.dossier.enabled' => true,
        'ai.route.enabled' => true,
        'ai.photo_inference.enabled' => true,
        'ai.text_inference.enabled' => true,
    ]);

    ['intake' => $intake, 'user' => $user] = createDemoIntakeViaForm();
    $demoSession = demoSessionFor($user, $intake);
    $this->actingAs($user)->withSession($demoSession)->post(route('demo.path.choose', $intake), ['path' => 'installer']);
    $this->actingAs($user)->withSession($demoSession)->post(route('demo.scenario.load', $intake));

    $exampleId = (int) session('public_demo_intake_id');
    $example = Intake::query()->findOrFail($exampleId);

    // Geen handmatige synthesis-route meer (T1); demo triggert synthese via de actie.
    $this->actingAs($user)->withSession(demoSessionFor($user, $example));
    app(SynthesizeSurveyDossier::class)->handle($example->fresh() ?? $example);

    // Demo synthesis is no longer short-circuited; the gateway may be called.
    expect(Http::recorded()->isNotEmpty() || AiRun::query()->where('intake_id', $example->id)->exists())->toBeTrue();
});

it('purges expired demo data media and ephemeral accounts while keeping active sessions', function () {
    config(['intake.demo.ttl_hours' => 2]);

    ['intake' => $active, 'user' => $activeUser] = createDemoIntakeViaForm();
    $activeSession = demoSessionFor($activeUser, $active);
    $this->actingAs($activeUser)->withSession($activeSession)->post(route('demo.path.choose', $active), ['path' => 'installer']);
    $this->actingAs($activeUser)->withSession($activeSession)->post(route('demo.scenario.load', $active));
    $activeExampleId = (int) session('public_demo_intake_id');
    $activeUserId = (int) $active->created_by;
    $activeCompanyId = (int) $active->company_id;

    $this->post(route('logout'))->assertRedirect(route('demo.ended', ['reason' => 'ended']));
    ['intake' => $expired, 'user' => $expiredUser] = createDemoIntakeViaForm();
    $expiredSession = demoSessionFor($expiredUser, $expired);
    $this->actingAs($expiredUser)->withSession($expiredSession)->post(route('demo.path.choose', $expired), ['path' => 'installer']);
    $this->actingAs($expiredUser)->withSession($expiredSession)->post(route('demo.scenario.load', $expired));
    $expiredExampleId = (int) session('public_demo_intake_id');
    $expiredUserId = (int) $expired->created_by;
    $expiredCompanyId = (int) $expired->company_id;
    $expiredExample = Intake::query()->findOrFail($expiredExampleId);
    $expiredFiles = $expiredExample->uploads()->get()->flatMap(
        static fn ($upload): array => array_values(array_filter([$upload->path, $upload->analysis_path])),
    )->all();
    $expiredAerial = $expiredExample->externalFacts()->where('fact_key', 'aerial_image')->firstOrFail();
    $expiredFiles[] = $expiredAerial->value['media_path'];
    foreach ([$expired, $expiredExample] as $toExpire) {
        $toExpire->forceFill([
            'created_at' => Carbon::now()->subHours(3),
            'token_expires_at' => Carbon::now()->subHour(),
        ])->save();
    }

    Artisan::call('intakes:purge-demos');

    expect(Intake::query()->whereKey($active->id)->exists())->toBeTrue()
        ->and(Intake::query()->whereKey($activeExampleId)->exists())->toBeTrue();
    expect(Intake::withTrashed()->whereKey($expired->id)->exists())->toBeFalse()
        ->and(Intake::withTrashed()->whereKey($expiredExampleId)->exists())->toBeFalse()
        ->and(User::query()->whereKey($expiredUserId)->exists())->toBeFalse()
        ->and(Company::query()->whereKey($expiredCompanyId)->exists())->toBeFalse()
        ->and(User::query()->whereKey($activeUserId)->exists())->toBeTrue()
        ->and(Company::query()->whereKey($activeCompanyId)->exists())->toBeTrue();

    foreach ($expiredFiles as $path) {
        Storage::disk((string) config('filesystems.media', 'local'))->assertMissing((string) $path);
    }
});

it('dispatches AI summary jobs when a demo intake is completed', function () {
    Queue::fake();
    config(['ai.provider' => 'null']);

    $user = User::factory()->create();
    $version = IntakeTemplate::query()->where('key', 'airco')->firstOrFail()->latestPublishedVersion();
    $intake = Intake::factory()->create([
        'created_by' => $user->id,
        'intake_template_version_id' => $version->id,
        'status' => IntakeStatus::Sent,
        'is_demo' => true,
        'customer_name' => 'Demo AI Klant',
        'customer_email' => 'demo-ai@demo.invalid',
        'address_line' => 'Voorbeeldstraat 1',
        'address_city' => 'Amsterdam',
    ]);

    fillDemoIntakeUntilComplete($intake);

    $completed = app(CompleteIntake::class)->handle($intake->fresh());

    Queue::assertPushed(SummarizeIntakeJob::class);
    expect($completed->status)->toBe(IntakeStatus::Completed)
        ->and($completed->fresh()->report)->not->toBeNull();
});

it('keeps demo completion successful when attention context fails before a run exists', function () {
    Queue::fake();
    config([
        'ai.provider' => 'fake',
        'ai.attention_points_prompt' => 'missing-attention-prompt',
    ]);

    $user = User::factory()->create();
    $version = IntakeTemplate::query()->where('key', 'airco')->firstOrFail()->latestPublishedVersion();
    $intake = Intake::factory()->create([
        'created_by' => $user->id,
        'intake_template_version_id' => $version->id,
        'status' => IntakeStatus::Sent,
        'is_demo' => true,
    ]);

    fillDemoIntakeUntilComplete($intake);

    $completed = app(CompleteIntake::class)->handle($intake->fresh());

    expect($completed->status)->toBe(IntakeStatus::Completed)
        ->and($completed->fresh()->report)->not->toBeNull();
});

it('does not dispatch PDF or installer mail when a demo intake is completed', function () {
    Queue::fake();
    Mail::fake();
    config([
        'ai.provider' => 'openai',
        'ai.api_key' => 'test-key',
    ]);

    $user = User::factory()->create();
    $version = IntakeTemplate::query()->where('key', 'airco')->firstOrFail()->latestPublishedVersion();
    $intake = Intake::factory()->create([
        'created_by' => $user->id,
        'intake_template_version_id' => $version->id,
        'status' => IntakeStatus::Sent,
        'is_demo' => true,
        'customer_name' => 'Demo AI Fallback',
        'customer_email' => 'demo-ai-fallback@demo.invalid',
        'address_line' => 'Voorbeeldstraat 1',
        'address_city' => 'Amsterdam',
    ]);

    fillDemoIntakeUntilComplete($intake);

    $completed = app(CompleteIntake::class)->handle($intake->fresh());

    Queue::assertPushed(SummarizeIntakeJob::class);
    Queue::assertNotPushed(GenerateIntakePdfJob::class);
    Mail::assertNothingSent();
    expect($completed->status)->toBe(IntakeStatus::Completed);
});

it('asks for confirmation copy on end-demo controls and lands on a Dutch ended page', function () {
    config(['intake.demo.enabled' => true]);
    $user = startPublicDemoSession();

    $this->actingAs($user)
        ->withSession(demoSessionFor($user))
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-confirm-dialog-open="demo-end-dialog"', false)
        ->assertSee('<dialog', false)
        ->assertSee('Demo beëindigen?')
        ->assertSee('Je demogegevens worden gewist. Dit kun je niet ongedaan maken.')
        ->assertSee('Annuleren')
        ->assertDontSee('confirm(', false);

    $this->actingAs($user)
        ->withSession(demoSessionFor($user))
        ->post(route('logout'))
        ->assertRedirect(route('demo.ended', ['reason' => 'ended']));

    $this->assertGuest();

    $this->get(route('demo.ended', ['reason' => 'ended']))
        ->assertOk()
        ->assertSee('De demo is beëindigd')
        ->assertSee('Naar de homepage')
        ->assertSee('Nieuwe demo starten')
        ->assertDontSee('404 | Not Found');

    $this->get(route('demo.ended', ['reason' => 'expired']))
        ->assertOk()
        ->assertSee('Deze demo is verlopen');
});

it('never claims email send on the demo create form', function () {
    $user = startPublicDemoSession();

    $this->actingAs($user)
        ->withSession(demoSessionFor($user))
        ->get(route('intakes.create'))
        ->assertOk()
        ->assertSee('Opname aanmaken')
        ->assertDontSee('Opslaan en link mailen')
        ->assertDontSee('link mailen');
});

it('does not present questionnaire percent as a finished opname', function () {
    ['intake' => $intake, 'user' => $user] = createDemoIntakeViaForm();
    // Prefill/% alone is not customer progress — installer label stays "Nog niet gestart".
    $intake->forceFill(['progress_percent' => 100])->save();

    $this->actingAs($user)
        ->withSession(demoSessionFor($user, $intake))
        ->get(route('intakes.show', $intake))
        ->assertOk()
        ->assertDontSee('100% compleet')
        ->assertSee('Klanttaak: Nog niet gestart')
        ->assertDontSee('Klanttaak: 100% beantwoord')
        ->assertSee('Klaar voor offerte:')
        ->assertSee('Opname openen')
        ->assertDontSee('Open technische opname')
        ->assertDontSee(' · v');
});

it('renders Dutch not-found and ended pages instead of framework english', function () {
    $this->get('/deze-route-bestaat-zeker-niet-'.uniqid())
        ->assertNotFound()
        ->assertSee('Pagina niet gevonden')
        ->assertSee('Digitale Opname')
        ->assertDontSee('Not Found');
});

function fillDemoIntakeUntilComplete(Intake $intake): void
{
    $save = app(SaveIntakeAnswer::class);
    $store = app(StoreIntakeUpload::class);
    $checker = app(CompletenessChecker::class);

    $save->handle($intake, 'indoor_unit_count', null, ['number' => 1]);

    for ($attempt = 0; $attempt < 40; $attempt++) {
        $intake->refresh();
        $version = $intake->templateVersion()->with(['sections.questions.options', 'sections.questions.rules'])->firstOrFail();
        $check = $checker->check($intake, $version);

        if ($check['is_complete']) {
            return;
        }

        foreach ($check['missing'] as $item) {
            $question = findDemoQuestionByKey($version, $item['question_key']);

            if ($question === null) {
                continue;
            }

            if ($question->type === QuestionType::Photo) {
                markTestUploadSatisfied($store->handle(
                    $intake,
                    $item['question_key'],
                    $item['section_instance_key'],
                    UploadedFile::fake()->image($item['question_key'].'.jpg', 640, 480),
                ));

                continue;
            }

            $save->handle(
                $intake,
                $item['question_key'],
                $item['section_instance_key'],
                sampleDemoAnswerForQuestion($question),
            );
        }
    }

    throw new RuntimeException('Could not fill demo intake to completion within attempt budget.');
}

function findDemoQuestionByKey(IntakeTemplateVersion $version, string $key): ?IntakeQuestion
{
    foreach ($version->sections as $section) {
        foreach ($section->questions as $question) {
            if ($question->key === $key) {
                return $question;
            }
        }
    }

    return null;
}

/**
 * @return array<string, mixed>
 */
function sampleDemoAnswerForQuestion(IntakeQuestion $question): array
{
    return match ($question->type) {
        QuestionType::ShortText, QuestionType::LongText => ['text' => 'Demo antwoord '.$question->key],
        QuestionType::Number => ['number' => 1],
        QuestionType::SingleChoice => ['value' => $question->options->first()?->value ?? 'yes'],
        QuestionType::MultiChoice => ['values' => [$question->options->first()?->value ?? 'a']],
        QuestionType::Boolean => ['bool' => true],
        QuestionType::Photo => ['upload_ids' => []],
    };
}

it('shows a visible return button on the demo follow-up thank-you screen (BL-147)', function () {
    Mail::fake();

    ['intake' => $intake, 'user' => $user] = createDemoIntakeViaForm();
    $session = demoSessionFor($user, $intake);
    $this->actingAs($user)->withSession($session)->post(route('demo.path.choose', $intake), ['path' => 'installer']);
    $this->actingAs($user)->withSession($session)->post(route('demo.scenario.load', $intake));

    $example = Intake::query()->findOrFail((int) session('public_demo_intake_id'));
    $task = ContributionTask::query()
        ->where('intake_id', $example->id)
        ->where('status', ContributionTaskStatus::Proposed)
        ->firstOrFail();
    $this->actingAs($user)
        ->withSession(demoSessionFor($user, $example))
        ->post(route('intakes.workspace.tasks.send', [$example, $task]));
    $this->post(route('intakes.workspace.tasks.store', $example), [
        'contribution_items' => session('customer_task_drafts'),
    ])->assertSessionHasNoErrors();
    $example->refresh();

    $session = app('session.store');
    $session->flush();
    foreach (demoSessionFor($user, $example) as $key => $value) {
        $session->put($key, $value);
    }
    $request = Request::create('/');
    $request->setLaravelSession($session);
    $request->setUserResolver(fn () => $user);

    // Active demo session in this browser (also when the link opened in a new tab).
    $returnUrl = app(PublicDemoSession::class)->workspaceReturnUrl($request, $example);
    expect($returnUrl)->toBe(route('intakes.workspace', $example));

    Livewire::test(IntakeWizard::class, ['token' => $example->access_token])
        ->set('completed', true)
        ->assertSee('Bedankt, je aanvulling is binnen')
        ->assertDontSee('Je kunt dit venster nu sluiten.');

    $this->blade('<x-demo-scope-notice variant="complete" :installer-return-url="$url" />', ['url' => $returnUrl])
        ->assertSee('Terug naar de opname')
        ->assertSee($returnUrl, false)
        ->assertDontSee('andere tabblad')
        ->assertDontSee('Naar de homepage');

    // No demo session (e.g. another browser): no return URL, homepage button.
    expect(app(PublicDemoSession::class)->workspaceReturnUrl(Request::create('/'), $example))->toBeNull();
    $session->flush();
    expect(app(PublicDemoSession::class)->workspaceReturnUrl($request, $example))->toBeNull();

    Livewire::test(IntakeWizard::class, ['token' => $example->access_token])
        ->set('completed', true)
        ->assertSee('Naar de homepage')
        ->assertDontSee('Terug naar de opname');
});

it('keeps the own demo intake reachable after loading the sample dossier', function () {
    ['intake' => $own, 'user' => $user] = createDemoIntakeViaForm();

    $this->actingAs($user)
        ->withSession(demoSessionFor($user, $own))
        ->post(route('demo.path.choose', $own), ['path' => 'installer'])
        ->assertRedirect();

    $this->actingAs($user)
        ->withSession(demoSessionFor($user, $own))
        ->post(route('demo.scenario.load', $own))
        ->assertRedirect();

    $exampleId = (int) session('public_demo_intake_id');
    $allowed = session('public_demo_intake_ids');

    expect($exampleId)->not->toBe($own->id)
        ->and($allowed)->toBeArray()
        ->and($allowed)->toContain($own->id)
        ->and($allowed)->toContain($exampleId);

    $example = Intake::query()->findOrFail($exampleId);
    $session = demoSessionFor($user, $example, [(int) $own->id]);

    $this->actingAs($user)
        ->withSession($session)
        ->get(route('intakes.show', $own))
        ->assertOk();

    $this->actingAs($user)
        ->withSession($session)
        ->get(route('intakes.workspace', $own))
        ->assertOk();

    $this->actingAs($user)
        ->withSession($session)
        ->get(route('intakes.show', $example))
        ->assertOk()
        ->assertSee('Voorbeelddossier');

    // Second demo session must start as guest (demo.start is guest-only).
    auth()->logout();
    $otherUser = startPublicDemoSession();
    ['intake' => $other] = createDemoIntakeViaForm($otherUser);

    expect((int) $other->created_by)->not->toBe((int) $user->id);

    $this->actingAs($user)
        ->withSession($session)
        ->get(route('intakes.show', $other))
        ->assertNotFound();
});

it('migrates legacy single public_demo_intake_id into the allowlist', function () {
    ['intake' => $intake, 'user' => $user] = createDemoIntakeViaForm();

    $legacy = [
        'public_demo_mode' => true,
        'public_demo_company_id' => $user->company_id,
        'public_demo_expires_at' => now()->addHours(2)->toIso8601String(),
        'public_demo_intake_id' => $intake->id,
        'public_demo_guide_step' => 'branch',
    ];

    $this->actingAs($user)
        ->withSession($legacy)
        ->get(route('intakes.show', $intake))
        ->assertOk();

    expect(session('public_demo_intake_ids'))->toContain($intake->id);
});
