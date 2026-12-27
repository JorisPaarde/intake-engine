<?php

declare(strict_types=1);

use App\Domains\AI\Support\PhotoContentAssessment;
use App\Domains\AI\Support\PhotoSubject;
use App\Domains\Intake\Actions\CompleteInstallerSurvey;
use App\Domains\Intake\Actions\CreateCustomerContributionRequest;
use App\Domains\Intake\Actions\CreateIntake;
use App\Domains\Intake\Actions\SaveIntakeAnswer;
use App\Domains\Intake\Actions\StoreIntakeUpload;
use App\Domains\Intake\Models\ContributionTask;
use App\Domains\Intake\Models\Intake;
use App\Domains\Intake\Models\IntakeExternalFact;
use App\Domains\Intake\Models\IntakeQuestion;
use App\Domains\Intake\Models\IntakeReview;
use App\Domains\Intake\Models\IntakeTemplate;
use App\Domains\Intake\Models\IntakeUpload;
use App\Domains\Intake\Services\DecisionReadinessService;
use App\Domains\Intake\Services\InstallerSurveyProgress;
use App\Domains\Intake\Services\IntakeDossierSummaryBuilder;
use App\Domains\Intake\Services\WorkspacePrimaryActionResolver;
use App\Domains\Intake\Support\CustomerTaskAvailability;
use App\Domains\Intake\Support\SurveyTemplates;
use App\Enums\ContributionMode;
use App\Enums\ContributionTaskStatus;
use App\Enums\FollowUpItemType;
use App\Enums\FollowUpRoundStatus;
use App\Enums\InstallationSiteVisitReason;
use App\Enums\IntakeStatus;
use App\Enums\PhotoAssessmentStatus;
use App\Enums\QuestionType;
use App\Enums\ReviewDecision;
use App\Models\Company;
use App\Models\User;
use Database\Seeders\IntakeTemplateSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed(IntakeTemplateSeeder::class);
    Storage::fake((string) config('filesystems.media', 'local'));
    Mail::fake();
    $this->withoutVite();
});

if (! function_exists('schildersDossierUser')) {
    function schildersDossierUser(): User
    {
        $company = Company::factory()->create(['name' => 'Schildersbedrijf Test']);

        return User::factory()->create([
            'company_id' => $company->id,
            'name' => 'Pieter Penseel',
        ]);
    }
}

if (! function_exists('schildersDossierIntake')) {
    /**
     * Schilders-intake via CreateIntake (zoals de echte flow). Standaard: klant doet de opname (status Sent).
     *
     * @param  array<string, mixed>  $overrides
     */
    function schildersDossierIntake(User $user, array $overrides = []): Intake
    {
        return app(CreateIntake::class)->handle($user, array_merge([
            'template_key' => SurveyTemplates::SCHILDERS,
            'workflow_mode' => ContributionMode::Customer,
            'customer_name' => 'Familie Jansen',
            'customer_email' => 'familie-jansen@example.com',
            'customer_phone' => '0612345678',
            'address_line' => 'Bernadottelaan 273',
            'address_postal_code' => '2037GR',
            'address_house_number' => 273,
            'address_city' => 'Haarlem',
        ], $overrides));
    }
}

if (! function_exists('schildersDossierAircoIntake')) {
    /**
     * @param  array<string, mixed>  $overrides
     */
    function schildersDossierAircoIntake(User $user, array $overrides = []): Intake
    {
        return app(CreateIntake::class)->handle($user, array_merge([
            'template_key' => 'airco',
            'workflow_mode' => ContributionMode::Installer,
            'customer_name' => 'Airco Klant',
            'customer_email' => 'airco-klant@example.com',
            'customer_phone' => '0612345678',
            'address_line' => 'Testlaan 10',
            'address_postal_code' => '1000AA',
            'address_house_number' => 10,
            'address_city' => 'Amsterdam',
        ], $overrides));
    }
}

if (! function_exists('schildersDossierFirstQuestion')) {
    /**
     * Eerste vraag van een type in de vastgepinde templateversie (onafhankelijk van v1/v2-sleutels).
     */
    function schildersDossierFirstQuestion(Intake $intake, QuestionType $type): IntakeQuestion
    {
        $version = $intake->templateVersion()
            ->with(['sections.questions.options'])
            ->firstOrFail();

        foreach ($version->sections->sortBy('sort_order') as $section) {
            foreach ($section->questions->sortBy('sort_order') as $question) {
                if ($question->type !== $type) {
                    continue;
                }
                if ($type === QuestionType::SingleChoice && $question->options->isEmpty()) {
                    continue;
                }

                return $question;
            }
        }

        throw new RuntimeException('Geen vraag van type '.$type->value.' in het template.');
    }
}

if (! function_exists('schildersDossierSeedCustomerInput')) {
    /**
     * Eén keuzeantwoord + één foto, zoals een klant dat achterlaat. Intake moet Sent/InProgress zijn.
     *
     * @return array{label: string, value: string}
     */
    function schildersDossierSeedCustomerInput(Intake $intake): array
    {
        $choice = schildersDossierFirstQuestion($intake, QuestionType::SingleChoice);
        $option = $choice->options->sortBy('sort_order')->first();

        app(SaveIntakeAnswer::class)->handle($intake, $choice->key, null, ['value' => $option->value]);

        $photoQuestion = schildersDossierFirstQuestion($intake, QuestionType::Photo);
        markTestUploadSatisfied(app(StoreIntakeUpload::class)->handle(
            $intake->fresh(),
            $photoQuestion->key,
            null,
            UploadedFile::fake()->image('overzicht.jpg', 1280, 960),
        ));

        return ['label' => (string) $choice->label, 'value' => (string) $option->label];
    }
}

if (! function_exists('schildersDossierCompleted')) {
    /**
     * Klant heeft de opname verstuurd: status Completed en klantlink niet meer nodig.
     */
    function schildersDossierCompleted(Intake $intake): Intake
    {
        $intake->update([
            'status' => IntakeStatus::Completed,
            'started_at' => now()->subHour(),
            'completed_at' => now(),
            'reviewed_at' => null,
            'progress_percent' => 100,
        ]);

        return $intake->fresh();
    }
}

if (! function_exists('schildersDossierAssertNoAircoOrInstallateur')) {
    function schildersDossierAssertNoAircoOrInstallateur(string $html, string $context): void
    {
        foreach (['airco', 'installateur'] as $needle) {
            $position = stripos($html, $needle);

            expect($position)->toBeFalse(
                $context.': “'.$needle.'” gevonden rond: '
                .($position === false ? '' : substr($html, max(0, $position - 120), 260)),
            );
        }
    }
}

if (! function_exists('schildersDossierCompletedRound')) {
    /**
     * Afgeronde aanvullingsronde met één foto per opdracht (twee opdrachten = twee ontvangen foto’s).
     *
     * @param  list<string>  $prompts
     */
    function schildersDossierCompletedRound(Intake $intake, User $user, array $prompts): void
    {
        $round = app(CreateCustomerContributionRequest::class)->handle(
            $intake->fresh(),
            $user,
            array_map(
                static fn (string $prompt): array => ['type' => FollowUpItemType::Photo->value, 'prompt' => $prompt],
                $prompts,
            ),
        );

        foreach ($round->items as $index => $item) {
            $item->update(['answered_at' => now()]);
            IntakeUpload::query()->create([
                'intake_id' => $intake->id,
                'intake_follow_up_item_id' => $item->id,
                'question_key' => 'follow_up',
                'disk' => 'local',
                'path' => 'aanvulling-'.$index.'.jpg',
                'original_filename' => 'aanvulling-'.$index.'.jpg',
                'mime_type' => 'image/jpeg',
                'size_bytes' => 10,
                'checksum' => hash('sha256', 'aanvulling-'.$index),
                'sort_order' => $index + 1,
                'assessment_status' => PhotoAssessmentStatus::Assessed,
                'content_assessment' => PhotoContentAssessment::ok(PhotoSubject::Other)->toArray(),
            ]);
        }

        ContributionTask::query()
            ->where('intake_id', $intake->id)
            ->update(['status' => ContributionTaskStatus::Completed]);
        $round->update(['status' => FollowUpRoundStatus::Completed, 'completed_at' => now()]);
        // Zoals CompleteFollowUpRound: terug naar de status van vóór de ronde, klantlink dicht.
        $intake->fresh()->update([
            'status' => IntakeStatus::Completed,
            'customer_access_enabled' => false,
            'reviewed_at' => null,
        ]);
    }
}

// ---------------------------------------------------------------------------
// K2 · Offerteroute zonder airco-goedkeuring
// ---------------------------------------------------------------------------

test('K2: bulkApprovalAssessment geeft voor niet-airco geen airco-blockers en geen goedkeuring', function () {
    $user = schildersDossierUser();
    $intake = schildersDossierCompleted(schildersDossierIntake($user));
    $service = app(DecisionReadinessService::class);

    $assessment = $service->bulkApprovalAssessment($intake);

    expect($assessment['allowed'])->toBeFalse()
        ->and($assessment['blockers'])->toBe([])
        ->and($assessment['uncovered_room_names'])->toBe([])
        ->and($assessment['unresolved_uncertainties'])->toBe([])
        ->and($assessment['site_visit_possible'])->toBeFalse()
        ->and($assessment['quote_status'])->toBeNull()
        ->and($service->canBulkApprove($intake))->toBeFalse()
        ->and($service->hasOpenAiProposals($intake))->toBeFalse();
});

test('K2: bulkApprovalAssessment voor airco blijft de systeemkeuze-blocker geven', function () {
    $user = schildersDossierUser();
    $intake = schildersDossierAircoIntake($user);

    $assessment = app(DecisionReadinessService::class)->bulkApprovalAssessment($intake);

    expect($assessment['allowed'])->toBeFalse()
        ->and($assessment['blockers'])->not->toBe([]);
});

test('K2: afronden door de schilder blokkeert niet op airco-goedkeuring', function () {
    $user = schildersDossierUser();
    $intake = schildersDossierIntake($user, ['workflow_mode' => ContributionMode::Installer]);

    $completed = app(CompleteInstallerSurvey::class)->handle($intake, $user);

    expect($completed->status)->toBe(IntakeStatus::Completed)
        ->and($completed->completed_at)->not->toBeNull();

    // Airco houdt de goedkeuringsregels: zonder gekozen voorstel mag afronden niet.
    $aircoIntake = schildersDossierAircoIntake($user);
    expect(fn () => app(CompleteInstallerSurvey::class)->handle($aircoIntake, $user))
        ->toThrow(ValidationException::class);
});

test('K2: dossier en werkplek van een schilders-intake tonen geen goedkeuring, systeemkeuze of #workspace-complete', function () {
    $user = schildersDossierUser();
    $intake = schildersDossierIntake($user);
    schildersDossierSeedCustomerInput($intake);
    $intake = schildersDossierCompleted($intake);

    $forbidden = [
        'workspace-complete',
        'approve-proposal-link',
        'approval-blocked-panel',
        'approval-ready',
        'Voorstel afronden',
        'Voorstel goedkeuren',
        'Voorstel nog niet klaar',
        'niet-bedekte ruimtes',
        'installatievoorstel',
        'systeemkeuze',
        'multi-split',
        'Multi-split',
        'Single',
        'Open goedkeuring',
    ];

    foreach (['intakes.show', 'intakes.workspace'] as $routeName) {
        $html = $this->actingAs($user)->get(route($routeName, $intake))->assertOk()->getContent();

        foreach ($forbidden as $needle) {
            expect($html)->not->toContain($needle);
        }
    }
});

test('K2: werkplekactie-links wijzen voor schilders naar de antwoorden, nooit naar #workspace-complete', function () {
    $user = schildersDossierUser();
    $intake = schildersDossierCompleted(schildersDossierIntake($user));
    $resolver = app(WorkspacePrimaryActionResolver::class);

    foreach (['quote', 'capacity', 'placement', 'power', 'cost_risks', 'request'] as $areaKey) {
        expect($resolver->targetForArea($intake, $areaKey)['href'])->toBe('#workspace-survey-answers');
    }

    $aircoIntake = schildersDossierAircoIntake($user);
    expect($resolver->targetForArea($aircoIntake, 'quote')['href'])->toBe('#workspace-complete');
});

test('K2: uitkomstformulier voor schilders heeft geen airco-opties; airco blijft letterlijk gelijk', function () {
    $user = schildersDossierUser();
    $intake = schildersDossierCompleted(schildersDossierIntake($user));

    $html = $this->actingAs($user)->get(route('intakes.workspace', $intake))->assertOk()->getContent();

    expect($html)->toContain('data-testid="outcome-form"')
        ->and($html)->toContain('Uitkomst na offerte of uitvoering')
        ->and($html)->toContain('Schilder min.')
        ->and($html)->toContain('Nog niet uitgevoerd')
        ->and($html)->toContain('Uitgevoerd')
        ->and($html)->toContain('Bereikbaarheid onduidelijk')
        ->and($html)->toContain('Voorkeur of verzoek van de klant')
        ->and($html)->not->toContain('Koelleiding')
        ->and($html)->not->toContain('Condensafvoer')
        ->and($html)->not->toContain('Stroomvoorziening')
        ->and($html)->not->toContain('Leidingroute')
        ->and($html)->not->toContain('Positie binnenunit')
        ->and($html)->not->toContain('Kosteninschatting')
        ->and($html)->not->toContain('proposal_assessed')
        ->and($html)->not->toContain('Geplaatst')
        ->and($html)->not->toContain('Installateur min.')
        ->and($html)->not->toContain('Uitkomst na offerte of plaatsing');

    $aircoIntake = schildersDossierAircoIntake($user);
    $aircoHtml = $this->actingAs($user)->get(route('intakes.workspace', $aircoIntake))->assertOk()->getContent();

    expect($aircoHtml)->toContain('Uitkomst na offerte of plaatsing')
        ->and($aircoHtml)->toContain('Installateur min.')
        ->and($aircoHtml)->toContain('Geplaatst')
        ->and($aircoHtml)->toContain('Nog niet geplaatst')
        ->and($aircoHtml)->toContain('Condensafvoer onduidelijk')
        ->and($aircoHtml)->toContain('Stroomvoorziening onduidelijk')
        ->and($aircoHtml)->toContain('Koelleiding aangepast')
        ->and($aircoHtml)->toContain('name="proposal_assessed"');
});

test('K2: reden-opties per template volgen InstallationSiteVisitReason::forTemplate', function () {
    expect(InstallationSiteVisitReason::forTemplate('airco'))->toBe(InstallationSiteVisitReason::cases())
        ->and(InstallationSiteVisitReason::forTemplate(''))->toBe(InstallationSiteVisitReason::cases())
        ->and(InstallationSiteVisitReason::forTemplate(SurveyTemplates::SCHILDERS))->toBe([
            InstallationSiteVisitReason::AccessUncertain,
            InstallationSiteVisitReason::ConstructionUncertain,
            InstallationSiteVisitReason::CustomerPreference,
            InstallationSiteVisitReason::Other,
        ])
        ->and(InstallationSiteVisitReason::AccessUncertain->labelFor('airco'))
        ->toBe(InstallationSiteVisitReason::AccessUncertain->label());
});

test('K2: uitkomst vastleggen als schilder accepteert schildersredenen en weigert airco-redenen', function () {
    $user = schildersDossierUser();
    $intake = schildersDossierCompleted(schildersDossierIntake($user));
    $workspace = route('intakes.workspace', $intake);

    $this->actingAs($user)
        ->from($workspace)
        ->post(route('intakes.workspace.outcome', $intake), [
            'result' => 'site_visit',
            'site_visit_reasons' => ['condensate_uncertain'],
        ])
        ->assertRedirect($workspace)
        ->assertSessionHasErrors('site_visit_reasons.0');
    expect($intake->fresh()->outcome)->toBeNull();

    $this->actingAs($user)
        ->from($workspace)
        ->post(route('intakes.workspace.outcome', $intake), [
            'result' => 'site_visit',
            'site_visit_reasons' => ['access_uncertain'],
            // Een schilder heeft geen installatievoorstel: deze velden worden genegeerd.
            'proposal_assessed' => '1',
            'proposal_delta_codes' => ['refrigerant_route'],
        ])
        ->assertRedirect($workspace)
        ->assertSessionHasNoErrors();

    $outcome = $intake->fresh()->outcome;
    expect($outcome)->not->toBeNull()
        ->and($outcome->result)->toBe('site_visit')
        ->and($outcome->site_visit_reasons)->toBe(['access_uncertain'])
        ->and($outcome->proposal_delta)->toBeNull();

    $this->actingAs($user)
        ->from($workspace)
        ->post(route('intakes.workspace.outcome', $intake), ['result' => 'installed'])
        ->assertRedirect($workspace)
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', fn (string $status): bool => str_contains($status, 'uitgevoerd')
            && ! str_contains($status, 'geplaatst'));
});

test('K2: na Offerte voorbereiden toont het dossier Klaar voor offerte met een kopieerbare samenvatting', function () {
    $user = schildersDossierUser();
    $intake = schildersDossierIntake($user);
    $seeded = schildersDossierSeedCustomerInput($intake);
    $intake = schildersDossierCompleted($intake);

    $before = $this->actingAs($user)->get(route('intakes.show', $intake))->assertOk()->getContent();
    expect($before)->not->toContain('data-testid="quote-ready-status"');

    $this->actingAs($user)
        ->post(route('intakes.review', $intake), [
            'decision' => ReviewDecision::PrepareQuote->value,
            'summary' => 'Graag offerte maken voor het buitenwerk.',
        ])
        ->assertRedirect(route('intakes.show', $intake))
        ->assertSessionHasNoErrors();

    $response = $this->actingAs($user)->get(route('intakes.show', $intake->fresh()))->assertOk();
    $html = $response->getContent();

    expect($html)->toContain('data-testid="quote-ready-status"')
        ->and($html)->toContain('Klaar voor offerte')
        ->and($html)->toContain('data-testid="quote-summary-text"')
        ->and($html)->toContain('Kopieer samenvatting')
        ->and($html)->toContain('readonly')
        ->and($html)->toContain('Schildersaanvraag voor Bernadottelaan 273')
        ->and($html)->toContain('Klant: Familie Jansen')
        ->and($html)->toContain('- '.e($seeded['label']).': '.e($seeded['value']))
        ->and($html)->toContain('Foto’s: 1 in het dossier')
        ->and($html)->toContain('Notitie: Graag offerte maken voor het buitenwerk.')
        // Geen tokenlink of bestandsnaam in de kopieertekst.
        ->and($html)->not->toContain('overzicht.jpg')
        ->and($html)->not->toMatch('/<textarea[^>]*quote-summary-text[^>]*>[^<]*\/o\//s');

    preg_match('/<textarea[^>]*data-testid="quote-summary-text"[^>]*>(.*?)<\/textarea>/s', $html, $summaryMatch);
    expect($summaryMatch[1] ?? '')->not->toBe('')
        ->and($summaryMatch[1] ?? '')->not->toContain($intake->access_token);

    // Statusregel in “Wat nu te doen” volgt de keuze en telt geen airco-onderdelen.
    expect($html)->toContain('Je koos ‘Offerte voorbereiden’. Kopieer de samenvatting en maak je offerte.')
        ->and($html)->not->toContain('onderdelen open');

    $fresh = $intake->fresh();
    expect($fresh->status)->toBe(IntakeStatus::Reviewed)
        ->and($fresh->review->decision)->toBe(ReviewDecision::PrepareQuote)
        ->and($fresh->review->enough_information)->toBeTrue()
        ->and($fresh->review->site_visit_needed)->toBeFalse();
});

// ---------------------------------------------------------------------------
// M5 · Kernbeslissing bovenaan
// ---------------------------------------------------------------------------

test('M5: schildersdossier toont drie kernknoppen met exact de woorden van de landing, zonder dubbele vinkjes', function () {
    $user = schildersDossierUser();
    $intake = schildersDossierCompleted(schildersDossierIntake($user));

    $html = $this->actingAs($user)->get(route('intakes.show', $intake))->assertOk()->getContent();

    expect($html)->toContain('data-testid="core-decision-prepare-quote"')
        ->and($html)->toContain('data-testid="core-decision-extra-photo"')
        ->and($html)->toContain('data-testid="core-decision-site-visit"')
        ->and($html)->toMatch('/data-testid="core-decision-prepare-quote"\s*>Offerte voorbereiden<\/button>/')
        ->and($html)->toMatch('/data-testid="core-decision-extra-photo"\s*>Extra foto vragen<\/a>/')
        ->and($html)->toMatch('/data-testid="core-decision-site-visit"\s*>Langsgaan plannen<\/button>/')
        // Extra foto vragen leidt naar het klanttaakformulier in de opname.
        ->and($html)->toContain('href="'.route('intakes.workspace', $intake).'#demo-customer-task"')
        // De kernknoppen staan boven de contactgegevens (“vóór contact/details”).
        ->and(strpos($html, 'data-testid="core-decision"'))->toBeLessThan(strpos($html, 'mailto:'))
        // Oude, dubbelzinnige keuzes zijn weg voor schilders.
        ->and($html)->not->toContain('data-testid="review-form"')
        ->and($html)->not->toContain('data-testid="review-site-visit-needed"')
        ->and($html)->not->toContain('data-testid="review-enough-information"')
        ->and($html)->not->toContain('name="enough_information"')
        ->and($html)->not->toContain('name="site_visit_needed"')
        ->and($html)->not->toContain('Kies een beoordeling')
        ->and($html)->not->toContain('Voldoende informatie')
        // Leeg opslaan geeft geen browsermelding: geen required-velden in het kernformulier.
        ->and($html)->not->toMatch('/<form[^>]*core-decision-form[^>]*>.*?\brequired\b.*?<\/form>/s');
});

test('M5: Offerte voorbereiden en Langsgaan plannen slaan de beoordeling direct op en markeren de huidige keuze', function () {
    $user = schildersDossierUser();
    $intake = schildersDossierCompleted(schildersDossierIntake($user));

    $this->actingAs($user)
        ->post(route('intakes.review', $intake), ['decision' => ReviewDecision::SiteVisitNeeded->value])
        ->assertRedirect(route('intakes.show', $intake))
        ->assertSessionHasNoErrors();

    $review = $intake->fresh()->review;
    expect($review->decision)->toBe(ReviewDecision::SiteVisitNeeded)
        ->and($review->site_visit_needed)->toBeTrue()
        ->and($review->enough_information)->toBeFalse()
        ->and($review->summary)->toBeNull();

    $html = $this->actingAs($user)->get(route('intakes.show', $intake->fresh()))->assertOk()->getContent();
    expect($html)->toMatch('/aria-pressed="true"[^>]*data-testid="core-decision-site-visit"/s')
        ->and($html)->toMatch('/aria-pressed="false"[^>]*data-testid="core-decision-prepare-quote"/s');

    // De keuze is aanpasbaar zolang de opname beoordeeld is.
    $this->actingAs($user)
        ->post(route('intakes.review', $intake), [
            'decision' => ReviewDecision::PrepareQuote->value,
            'summary' => '',
        ])
        ->assertSessionHasNoErrors();

    $review = $intake->fresh()->review;
    expect($review->decision)->toBe(ReviewDecision::PrepareQuote)
        ->and($review->site_visit_needed)->toBeFalse()
        ->and($review->enough_information)->toBeTrue();

    $html = $this->actingAs($user)->get(route('intakes.show', $intake->fresh()))->getContent();
    expect($html)->toMatch('/aria-pressed="true"[^>]*data-testid="core-decision-prepare-quote"/s');
});

test('M5: kernknoppen zijn uitgeschakeld zolang de opname niet is verstuurd', function () {
    $user = schildersDossierUser();
    // Klant is nog bezig: levende klantlink, status Sent.
    $intake = schildersDossierIntake($user);

    $html = $this->actingAs($user)->get(route('intakes.show', $intake))->assertOk()->getContent();

    expect($html)->toMatch('/<button[^>]*disabled[^>]*data-testid="core-decision-prepare-quote"/s')
        ->and($html)->toMatch('/<button[^>]*disabled[^>]*data-testid="core-decision-site-visit"/s')
        ->and($html)->toMatch('/<button[^>]*disabled[^>]*data-testid="core-decision-extra-photo"/s')
        ->and($html)->toContain('data-testid="core-decision-blocked-note"')
        ->and($html)->toContain(CustomerTaskAvailability::MAIN_SURVEY_OPEN_MESSAGE);
});

test('M5: airco houdt het uitgebreide beoordelingsformulier en krijgt geen kernknoppen', function () {
    $user = schildersDossierUser();
    $intake = schildersDossierAircoIntake($user);
    $intake->update(['status' => IntakeStatus::Completed, 'completed_at' => now()]);

    $html = $this->actingAs($user)->get(route('intakes.show', $intake->fresh()))->assertOk()->getContent();

    expect($html)->toContain('data-testid="review-form"')
        ->and($html)->toContain('data-testid="review-site-visit-needed"')
        ->and($html)->toContain('data-testid="review-enough-information"')
        ->and($html)->toContain('Kies een beoordeling')
        ->and($html)->not->toContain('data-testid="core-decision"')
        ->and($html)->not->toContain('core-decision-prepare-quote');

    // Airco: vinkjes bepalen nog steeds de vlaggen (niet afgeleid van de beslissing).
    $this->actingAs($user)
        ->post(route('intakes.review', $intake), ['decision' => ReviewDecision::PrepareQuote->value])
        ->assertSessionHasNoErrors();

    expect($intake->fresh()->review->enough_information)->toBeFalse()
        ->and($intake->fresh()->review->site_visit_needed)->toBeFalse();
});

// ---------------------------------------------------------------------------
// K3 · Geen airco/installateur in het schildersdossier
// ---------------------------------------------------------------------------

test('K3: samenvatting van een schildersopname noemt nooit Airco-aanvraag', function () {
    $user = schildersDossierUser();
    $intake = schildersDossierIntake($user);
    schildersDossierSeedCustomerInput($intake);
    $intake = schildersDossierCompleted($intake);

    $summary = app(IntakeDossierSummaryBuilder::class)->build(
        $intake->fresh(['answers']),
        $intake->templateVersion,
    );

    expect($summary)->toStartWith('Schildersaanvraag voor Bernadottelaan 273')
        ->and($summary)->not->toContain('Airco')
        ->and($summary)->not->toContain('airco');
});

test('K3: rolnaam aan installateurszijde volgt het template', function () {
    expect(SurveyTemplates::installerRoleNoun('airco'))->toBe('installateur')
        ->and(SurveyTemplates::installerRoleNoun(''))->toBe('installateur')
        ->and(SurveyTemplates::installerRoleNoun(SurveyTemplates::SCHILDERS))->toBe('schilder');
});

test('K3: dossier en werkplek van een schilders-intake bevatten nergens airco of installateur', function () {
    $user = schildersDossierUser();

    // (A) Klant klaar, nog niet beoordeeld.
    $completed = schildersDossierIntake($user);
    schildersDossierSeedCustomerInput($completed);
    $completed = schildersDossierCompleted($completed);

    // (B) Zelfde dossier na Offerte voorbereiden (statusregel + kopieerbare samenvatting).
    $quoted = schildersDossierIntake($user, ['customer_email' => 'quote@example.com']);
    schildersDossierSeedCustomerInput($quoted);
    $quoted = schildersDossierCompleted($quoted);
    $this->actingAs($user)->post(route('intakes.review', $quoted), [
        'decision' => ReviewDecision::PrepareQuote->value,
        'summary' => 'Offerte maken.',
    ]);

    // (C) Schilder doet de opname zelf: geen klantlink actief.
    $solo = schildersDossierIntake($user, ['workflow_mode' => ContributionMode::Installer, 'customer_email' => 'solo@example.com']);

    // (D) Klant heeft een aanvulling teruggestuurd (twee foto’s).
    $withRound = schildersDossierIntake($user, ['customer_email' => 'ronde@example.com']);
    $withRound = schildersDossierCompleted($withRound);
    schildersDossierCompletedRound($withRound, $user, [
        'Maak een foto van de voorgevel.',
        'Maak een foto van de zijgevel.',
    ]);

    // (E) Beoordeeld met Langsgaan plannen.
    $visit = schildersDossierCompleted(schildersDossierIntake($user, ['customer_email' => 'visit@example.com']));
    $this->actingAs($user)->post(route('intakes.review', $visit), [
        'decision' => ReviewDecision::SiteVisitNeeded->value,
    ]);

    $cases = [
        'klant klaar' => $completed,
        'offerte voorbereid' => $quoted,
        'schilder doet opname zelf' => $solo,
        'aanvulling ontvangen' => $withRound,
        'langsgaan plannen' => $visit,
    ];

    foreach ($cases as $label => $intake) {
        foreach (['intakes.show', 'intakes.workspace'] as $routeName) {
            $html = $this->actingAs($user)->get(route($routeName, $intake->fresh()))->assertOk()->getContent();

            schildersDossierAssertNoAircoOrInstallateur($html, $label.' / '.$routeName);
        }
    }
});

test('K3: toestemmingsregel noemt bij een schilder geen installateursopname; airco blijft ongewijzigd', function () {
    $user = schildersDossierUser();
    $solo = schildersDossierIntake($user, ['workflow_mode' => ContributionMode::Installer]);
    $aircoSolo = schildersDossierAircoIntake($user);

    $this->actingAs($user)->get(route('intakes.show', $solo))
        ->assertOk()
        ->assertSee('Toestemming klant: niet gevraagd (opname door de schilder)');
    $this->actingAs($user)->get(route('intakes.show', $aircoSolo))
        ->assertOk()
        ->assertSee('Toestemming klant: niet gevraagd (installateursopname)');
});

// ---------------------------------------------------------------------------
// M4 · Klanttaak maakt de lopende klantlink niet ongeldig
// ---------------------------------------------------------------------------

test('M4: klanttaak aanmaken wordt geweigerd zolang de klant de hoofdopname nog doet (server-side)', function (IntakeStatus $status) {
    $user = schildersDossierUser();
    $intake = schildersDossierIntake($user);
    $intake->update(['status' => $status]);
    $intake = $intake->fresh();
    $token = $intake->access_token;
    $workspace = route('intakes.workspace', $intake);

    expect(CustomerTaskAvailability::blockedReason($intake))->toBe(CustomerTaskAvailability::MAIN_SURVEY_OPEN_MESSAGE);

    $item = ['type' => FollowUpItemType::Photo->value, 'prompt' => 'Maak een extra foto van de voorgevel.'];

    // Concept maken.
    $this->actingAs($user)->from($workspace)
        ->post(route('intakes.workspace.tasks.prepare', $intake), $item)
        ->assertSessionHasErrors(['contribution_items' => CustomerTaskAvailability::MAIN_SURVEY_OPEN_MESSAGE]);

    // Direct versturen.
    $this->actingAs($user)->from($workspace)
        ->post(route('intakes.workspace.tasks.store', $intake), ['contribution_items' => [$item]])
        ->assertRedirect($workspace)
        ->assertSessionHasErrors(['contribution_items' => CustomerTaskAvailability::MAIN_SURVEY_OPEN_MESSAGE]);

    // Snelle taak (Vraag betere foto).
    $this->actingAs($user)->from($workspace)
        ->post(route('intakes.workspace.tasks.quick', $intake), $item)
        ->assertSessionHasErrors('contribution_items');

    $fresh = $intake->fresh();
    expect($fresh->followUpRounds()->count())->toBe(0)
        ->and($fresh->access_token)->toBe($token)
        ->and($fresh->status)->toBe($status)
        ->and($fresh->isTokenValid())->toBeTrue()
        ->and($fresh->workflow_mode)->toBe(ContributionMode::Customer);
})->with([
    'verstuurd' => [IntakeStatus::Sent],
    'bezig' => [IntakeStatus::InProgress],
]);

test('M4: werkplek legt de blokkade uit in plaats van het klanttaakformulier te tonen', function () {
    $user = schildersDossierUser();
    $intake = schildersDossierIntake($user);

    $html = $this->actingAs($user)->get(route('intakes.workspace', $intake))->assertOk()->getContent();

    expect($html)->toContain('data-testid="customer-task-blocked"')
        ->and($html)->toContain('De klant is nog niet klaar met de opname. Wacht tot de opname is verstuurd; dan kun je een extra foto vragen.')
        ->and($html)->not->toContain('data-testid="customer-task-draft-form"');
});

test('M4: na het versturen van de opname kan wel een klanttaak; werkwijze blijft stabiel', function () {
    $user = schildersDossierUser();
    $intake = schildersDossierCompleted(schildersDossierIntake($user));
    $oldToken = $intake->access_token;

    expect(CustomerTaskAvailability::blockedReason($intake))->toBeNull();

    $workspace = route('intakes.workspace', $intake);
    $html = $this->actingAs($user)->get($workspace)->assertOk()->getContent();
    expect($html)->toContain('data-testid="customer-task-draft-form"')
        ->and($html)->not->toContain('data-testid="customer-task-blocked"')
        ->and($html)->toContain('Bijv. Maak een foto van dichtbij van de beschadigde plek.');

    $this->actingAs($user)->from($workspace)
        ->post(route('intakes.workspace.tasks.store', $intake), [
            'contribution_items' => [[
                'type' => FollowUpItemType::Photo->value,
                'prompt' => 'Maak een extra foto van de voorgevel.',
            ]],
        ])
        ->assertRedirect($workspace)
        ->assertSessionHasNoErrors();

    $fresh = $intake->fresh();
    expect($fresh->followUpRounds()->count())->toBe(1)
        ->and($fresh->status)->toBe(IntakeStatus::AwaitingCustomer)
        // De nieuwe aanvullingslink is bewust een nieuw token; de hoofdopname was al verstuurd.
        ->and($fresh->access_token)->not->toBe($oldToken)
        ->and($fresh->customer_access_enabled)->toBeTrue()
        // L5: een klanttaak wisselt de werkwijze van een klant-opname niet naar “Samen met de klant”.
        ->and($fresh->workflow_mode)->toBe(ContributionMode::Customer);
});

test('M4: airco blijft klanttaken toestaan terwijl de klant nog bezig is', function () {
    $user = schildersDossierUser();
    $intake = schildersDossierAircoIntake($user, ['workflow_mode' => ContributionMode::Customer]);

    expect($intake->status)->toBe(IntakeStatus::Sent)
        ->and(CustomerTaskAvailability::blockedReason($intake))->toBeNull();

    $round = app(CreateCustomerContributionRequest::class)->handle($intake, $user, [
        ['type' => FollowUpItemType::Text->value, 'prompt' => 'Wat is het bouwjaar van de woning?'],
    ]);

    expect($round->items)->toHaveCount(1)
        ->and($intake->fresh()->status)->toBe(IntakeStatus::AwaitingCustomer)
        ->and($intake->fresh()->workflow_mode)->toBe(ContributionMode::Hybrid);
});

test('M4: schilder die zelf de opname doet kan direct een klanttaak sturen', function () {
    $user = schildersDossierUser();
    $intake = schildersDossierIntake($user, ['workflow_mode' => ContributionMode::Installer]);

    expect(CustomerTaskAvailability::blockedReason($intake))->toBeNull();

    app(CreateCustomerContributionRequest::class)->handle($intake, $user, [
        ['type' => FollowUpItemType::Photo->value, 'prompt' => 'Maak een foto van de voordeur.'],
    ]);

    // Zelf de opname doen + klant draagt bij = hybride (ongewijzigd gedrag).
    expect($intake->fresh()->workflow_mode)->toBe(ContributionMode::Hybrid);
});

// ---------------------------------------------------------------------------
// L5 · Dossierstatus spreekt zichzelf niet tegen
// ---------------------------------------------------------------------------

test('L5: één statusregel per aanvullingsronde, ook bij meerdere foto-opdrachten', function () {
    $user = schildersDossierUser();
    $intake = schildersDossierCompleted(schildersDossierIntake($user));
    schildersDossierCompletedRound($intake, $user, [
        'Maak een foto van de voorgevel.',
        'Maak een foto van de zijgevel.',
    ]);

    $html = $this->actingAs($user)->get(route('intakes.workspace', $intake->fresh()))->assertOk()->getContent();

    expect(substr_count($html, 'Foto-aanvulling ontvangen (ronde 1)'))->toBe(1)
        ->and(substr_count($html, 'data-testid="new-contribution-item"'))->toBe(2)
        ->and($html)->toContain('Maak een foto van de zijgevel.');
});

test('L5: Geen klantlink actief verschijnt alleen zonder klanttaak of aanvulling', function () {
    $user = schildersDossierUser();

    $solo = schildersDossierIntake($user, ['workflow_mode' => ContributionMode::Installer]);
    $this->actingAs($user)->get(route('intakes.show', $solo))
        ->assertOk()
        ->assertSee('data-testid="customer-link-inactive"', false)
        ->assertSee('Geen klantlink actief')
        ->assertSee('Deze opname wordt door de schilder uitgevoerd.');

    $withRound = schildersDossierCompleted(schildersDossierIntake($user, ['customer_email' => 'l5@example.com']));
    schildersDossierCompletedRound($withRound, $user, ['Maak een foto van de voorgevel.']);

    $html = $this->actingAs($user)->get(route('intakes.show', $withRound->fresh()))->assertOk()->getContent();
    expect($withRound->fresh()->customer_access_enabled)->toBeFalse()
        ->and($html)->toContain('Ronde 1: 1 van 1 ontvangen')
        ->and($html)->not->toContain('data-testid="customer-link-inactive"')
        ->and($html)->not->toContain('Geen klantlink actief');
});

test('L5: werkwijze wisselt niet stil door een bijdrage van de schilder aan een schildersopname', function () {
    $user = schildersDossierUser();
    $intake = schildersDossierIntake($user);
    expect($intake->workflow_mode)->toBe(ContributionMode::Customer);

    app(InstallerSurveyProgress::class)->markStarted($intake);

    expect($intake->fresh()->workflow_mode)->toBe(ContributionMode::Customer);

    $html = $this->actingAs($user)->get(route('intakes.show', $intake->fresh()))->assertOk()->getContent();
    expect($html)->toContain('Werkwijze: Klant laten opnemen');

    // Airco: ongewijzigd — een bijdrage van de installateur maakt de opname hybride.
    $airco = schildersDossierAircoIntake($user, ['workflow_mode' => ContributionMode::Customer]);
    app(InstallerSurveyProgress::class)->markStarted($airco);
    expect($airco->fresh()->workflow_mode)->toBe(ContributionMode::Hybrid);
});

// ---------------------------------------------------------------------------
// URC-3 / URC-4 · woninggegevens-subkop, Langsgaan plannen, wachten op klant
// ---------------------------------------------------------------------------

test('URC-3: schildersdossier zonder woninggegevens toont een waarheidsgetrouwe subkop', function () {
    $user = schildersDossierUser();
    $intake = schildersDossierCompleted(schildersDossierIntake($user));

    $html = $this->actingAs($user)->get(route('intakes.show', $intake))->assertOk()->getContent();

    expect($html)->toContain('Nog geen relevante woninggegevens gevonden.')
        ->and($html)->toContain('Nog geen woninggegevens gevonden</span>')
        ->and($html)->not->toContain('Automatisch opgehaald · tik om te openen');
});

test('URC-3: schildersdossier met woninggegevens houdt de bestaande subkop', function () {
    $user = schildersDossierUser();
    $intake = schildersDossierCompleted(schildersDossierIntake($user));
    IntakeExternalFact::query()->create([
        'intake_id' => $intake->id,
        'fact_key' => 'building_year',
        'label' => 'Bouwjaar',
        'value' => ['number' => 1965],
        'source' => 'BAG',
        'confidence' => 'high',
        'captured_at' => now(),
    ]);

    $html = $this->actingAs($user)->get(route('intakes.show', $intake))->assertOk()->getContent();

    expect($html)->toContain('Automatisch opgehaald · tik om te openen')
        ->and($html)->not->toContain('Nog geen woninggegevens gevonden</span>');
});

test('URC-3: airco-dossier houdt altijd de bestaande subkop', function () {
    $user = schildersDossierUser();
    $intake = schildersDossierCompleted(schildersDossierAircoIntake($user));

    $html = $this->actingAs($user)->get(route('intakes.show', $intake))->assertOk()->getContent();

    expect($html)->toContain('Automatisch opgehaald · tik om te openen')
        ->and($html)->not->toContain('Nog geen woninggegevens gevonden</span>');
});

function urc4Action(Intake $intake, ReviewDecision $decision): array
{
    $intake->forceFill(['reviewed_at' => now()]);
    $intake->setRelation('review', new IntakeReview(['decision' => $decision]));

    return app(WorkspacePrimaryActionResolver::class)->resolve(
        $intake, null, false, false, collect(), collect(),
    );
}

test('URC-4: schilders gebruiken één naam, Langsgaan plannen, in Wat nu te doen', function () {
    $user = schildersDossierUser();
    $intake = schildersDossierCompleted(schildersDossierIntake($user));

    $action = urc4Action($intake, ReviewDecision::SiteVisitNeeded);

    expect($action['label'])->toBe('Langsgaan plannen')
        ->and($action['summary'])->toBe('Je koos ‘Langsgaan plannen’. Plan het langsgaan; de beoordeling is vastgelegd.')
        ->and($action['summary'])->not->toContain('ocatiebezoek');

    $this->actingAs($user)
        ->post(route('intakes.review', $intake), ['decision' => ReviewDecision::SiteVisitNeeded->value])
        ->assertSessionHasNoErrors();
    $html = $this->actingAs($user)->get(route('intakes.show', $intake->fresh()))->assertOk()->getContent();

    expect($html)->toContain('Je koos ‘Langsgaan plannen’.')
        ->and($html)->not->toContain('Plan een locatiebezoek')
        ->and($html)->not->toContain('Locatiebezoek plannen');
});

test('URC-4: airco houdt Locatiebezoek plannen', function () {
    $user = schildersDossierUser();
    $intake = schildersDossierAircoIntake($user);

    $action = urc4Action($intake, ReviewDecision::SiteVisitNeeded);

    expect($action['label'])->toBe('Locatiebezoek plannen')
        ->and($action['summary'])->toBe('Je koos ‘Locatiebezoek nodig’. Plan een locatiebezoek; de beoordeling is vastgelegd.');
});

test('URC-4: na Extra foto vragen wacht de schilder op de klant in Wat nu te doen', function () {
    $user = schildersDossierUser();
    $intake = schildersDossierCompleted(schildersDossierIntake($user));
    $this->actingAs($user)
        ->post(route('intakes.review', $intake), ['decision' => ReviewDecision::SiteVisitNeeded->value])
        ->assertSessionHasNoErrors();
    $intake->fresh()->update(['status' => IntakeStatus::AwaitingCustomer]);

    $html = $this->actingAs($user)->get(route('intakes.show', $intake->fresh()))->assertOk()->getContent();

    expect($html)->toMatch('/data-testid="detail-next-action-summary">Je wacht op de aanvulling van de klant\.<\/p>/')
        ->and($html)->not->toContain('Je koos ‘Langsgaan plannen’.');
});

test('URC-4: airco toont bij status Aanvulling gevraagd geen schilders-wachtzin', function () {
    $user = schildersDossierUser();
    $intake = schildersDossierAircoIntake($user);
    $intake->status = IntakeStatus::AwaitingCustomer;

    $action = urc4Action($intake, ReviewDecision::SiteVisitNeeded);

    expect($action['summary'])->not->toBe('Je wacht op de aanvulling van de klant.')
        ->and($action['summary'])->toContain('Locatiebezoek nodig');
});

// ---------------------------------------------------------------------------
// Ronde 2 · URC-3/URC-4 alleen schilders; Profielbeheer en airco ongewijzigd
// ---------------------------------------------------------------------------

function urcR2ProfielbeheerIntake(User $user): Intake
{
    $version = IntakeTemplate::query()
        ->where('key', 'profielbeheer')
        ->firstOrFail()
        ->latestPublishedVersion();

    return Intake::factory()->create([
        'company_id' => $user->company_id,
        'created_by' => $user->id,
        'intake_template_version_id' => $version->id,
        'is_demo' => false,
        'status' => IntakeStatus::Completed,
        'customer_name' => 'Profiel Klant',
        'customer_email' => 'profiel-klant@example.com',
    ]);
}

test('URC-3 r2: profielbeheer zonder woninggegevens houdt de bestaande subkop', function () {
    $user = schildersDossierUser();
    $intake = urcR2ProfielbeheerIntake($user);

    $html = $this->actingAs($user)->get(route('intakes.show', $intake))->assertOk()->getContent();

    expect($html)->toContain('Automatisch opgehaald · tik om te openen')
        ->and($html)->not->toContain('Nog geen woninggegevens gevonden</span>');
});

test('URC-4 r2: profielbeheer houdt Locatiebezoek in Wat nu te doen', function () {
    $user = schildersDossierUser();
    $intake = urcR2ProfielbeheerIntake($user);

    $action = urc4Action($intake, ReviewDecision::SiteVisitNeeded);

    expect($action['label'])->toBe('Locatiebezoek plannen')
        ->and($action['summary'])->toContain('Locatiebezoek')
        ->and($action['summary'])->not->toContain('Langsgaan plannen');
});

test('URC-4 r2: profielbeheer toont bij Aanvulling gevraagd niet de schilders-wachtzin', function () {
    $user = schildersDossierUser();
    $intake = urcR2ProfielbeheerIntake($user);
    $intake->status = IntakeStatus::AwaitingCustomer;

    $action = urc4Action($intake, ReviewDecision::SiteVisitNeeded);

    expect($action['summary'])->not->toBe('Je wacht op de aanvulling van de klant.')
        ->and($action['summary'])->toContain('Locatiebezoek nodig');
});

test('URC-4 r2: schilders tonen in Beoordeling Langsgaan plannen, zonder de opgeslagen waarde te wijzigen', function () {
    $user = schildersDossierUser();
    $intake = schildersDossierCompleted(schildersDossierIntake($user));
    $this->actingAs($user)
        ->post(route('intakes.review', $intake), ['decision' => ReviewDecision::SiteVisitNeeded->value])
        ->assertSessionHasNoErrors();

    $html = $this->actingAs($user)->get(route('intakes.show', $intake->fresh()))->assertOk()->getContent();

    expect($html)->toMatch('/data-testid="review-summary"[\\s\\S]*?<dd class="text-gray-900">Langsgaan plannen<\\/dd>/')
        ->and($intake->fresh()->review?->decision)->toBe(ReviewDecision::SiteVisitNeeded);
});

test('URC-4 r2: profielbeheer houdt in Beoordeling Locatiebezoek nodig', function () {
    $user = schildersDossierUser();
    $intake = urcR2ProfielbeheerIntake($user);
    $intake->review()->create([
        'decision' => ReviewDecision::SiteVisitNeeded,
        'reviewer_id' => $user->id,
        'reviewed_at' => now(),
    ]);
    $intake->forceFill(['reviewed_at' => now(), 'status' => IntakeStatus::Reviewed])->save();

    $html = $this->actingAs($user)->get(route('intakes.show', $intake->fresh()))->assertOk()->getContent();

    expect($html)->toContain('Locatiebezoek nodig')
        ->and($html)->not->toMatch('/data-testid="review-summary"[\\s\\S]*?<dd class="text-gray-900">Langsgaan plannen<\\/dd>/');
});
