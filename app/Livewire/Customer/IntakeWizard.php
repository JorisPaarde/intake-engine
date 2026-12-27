<?php

declare(strict_types=1);

namespace App\Livewire\Customer;

use App\Domains\AI\Actions\AssessFuseboxPhotos;
use App\Domains\AI\Actions\AssessPhotoUsability;
use App\Domains\AI\Actions\DeriveIntentFromRequest;
use App\Domains\AI\Actions\DerivePhotoAnswers;
use App\Domains\AI\Actions\DispatchEmbedRequestPrefillIfNeeded;
use App\Domains\AI\Jobs\DeriveIntentFromRequestJob;
use App\Domains\AI\Services\AiTraceRecorder;
use App\Domains\AI\Services\AiTraceRequestIdResolver;
use App\Domains\AI\Services\PhotoAssessmentLifecycle;
use App\Domains\AI\Support\PhotoContentAssessment;
use App\Domains\AI\Support\PhotoDerivationProfile;
use App\Domains\Intake\Actions\CompleteFollowUpRound;
use App\Domains\Intake\Actions\CompleteIntake;
use App\Domains\Intake\Actions\DeleteFollowUpUpload;
use App\Domains\Intake\Actions\DeleteIntakeUpload;
use App\Domains\Intake\Actions\SaveFollowUpTextResponse;
use App\Domains\Intake\Actions\SaveIntakeAnswer;
use App\Domains\Intake\Actions\StoreFollowUpUpload;
use App\Domains\Intake\Actions\StoreIntakeUpload;
use App\Domains\Intake\Models\ContributionTask;
use App\Domains\Intake\Models\Intake;
use App\Domains\Intake\Models\IntakeAnswer;
use App\Domains\Intake\Models\IntakeFollowUpItem;
use App\Domains\Intake\Models\IntakeFollowUpRound;
use App\Domains\Intake\Models\IntakeQuestion;
use App\Domains\Intake\Models\IntakeTemplateVersion;
use App\Domains\Intake\Models\IntakeUpload;
use App\Domains\Intake\Services\AnswerValueReader;
use App\Domains\Intake\Services\CompletenessChecker;
use App\Domains\Intake\Services\FollowUpProgressCalculator;
use App\Domains\Intake\Services\IntakePrefillResolver;
use App\Domains\Intake\Services\IntakeStepBuilder;
use App\Domains\Intake\Services\ProgressCalculator;
use App\Domains\Intake\Services\PublicDemoSession;
use App\Domains\Intake\Services\ResolveIntakeByAccessToken;
use App\Domains\Intake\Services\VisibilityResolver;
use App\Domains\Intake\Support\AnswerFormatValidator;
use App\Domains\Intake\Support\ConditionalRequiredCopy;
use App\Domains\Intake\Support\CustomerAnswerOverview;
use App\Domains\Intake\Support\CustomerFindings;
use App\Domains\Intake\Support\KnownSummaryCatalog;
use App\Domains\Intake\Support\MustAcceptQuestions;
use App\Domains\Intake\Support\OutdoorPhotoReuse;
use App\Domains\Intake\Support\PhotoAssessmentSoftTimeout;
use App\Domains\Intake\Support\PhotoContentSatisfaction;
use App\Domains\Intake\Support\PhotoCustomerStatus;
use App\Domains\Intake\Support\PhotoFollowUpWaiver;
use App\Domains\Intake\Support\PhotoOverridePolicy;
use App\Domains\Intake\Support\PhotoUploadLimits;
use App\Domains\Intake\Support\PrefillSources;
use App\Domains\Intake\Support\RoomLabelResolver;
use App\Domains\Intake\Support\SharedRoomAnswers;
use App\Domains\Intake\Support\SurveyTemplates;
use App\Enums\FollowUpItemType;
use App\Enums\FollowUpRoundStatus;
use App\Enums\IntakeSource;
use App\Enums\IntakeStatus;
use App\Enums\PhotoAssessmentStatus;
use App\Enums\PhotoUsabilityVerdict;
use App\Enums\QuestionType;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\GenerateSignedUploadUrl;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts.customer')]
class IntakeWizard extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $intakeId;

    #[Locked]
    public string $token = '';

    public int $stepIndex = 0;

    /** Stable step identity while visibility/step list may shift after an answer. */
    public string $activeStepKey = '';

    /**
     * Previous customer step keys — used by realignToActiveStep when the step list shrinks.
     *
     * @var list<string>
     */
    public array $knownStepKeys = [];

    /** @var array<string, mixed> */
    public array $form = [];

    /**
     * Composites the customer touched this step (updated()). Prevents photo-refresh
     * from wiping an in-flight choice before the DB row exists (N3/#183 race).
     *
     * @var array<string, true>
     */
    public array $dirtyFormComposites = [];

    /**
     * Question keys that reappeared after photo-invalidate while the customer was already past them (N30).
     * Volgende jumps back only to these — never to unrelated early unanswered steps.
     *
     * @var array<string, true>
     */
    public array $catchUpQuestionKeys = [];

    /**
     * After deferred auto-advance, show “Opgeslagen” on the landing step (BL-023).
     */
    public bool $confirmSaveAfterAdvance = false;

    /**
     * Composite key → one file or a list (multiselect, BL-021).
     *
     * @var array<string, TemporaryUploadedFile|array<int, TemporaryUploadedFile>|null>
     */
    public array $photoFiles = [];

    /**
     * Composite key → client-reported original capture dimensions (BL-128).
     * Filled by browser downscale before Livewire upload; FIFO per file in the batch.
     *
     * @var array<string, array<int, array<string, mixed>>>
     */
    public array $photoClientOriginals = [];

    /**
     * Follow-up item id → client-reported original capture dimensions.
     * Same role as {@see $photoClientOriginals} for the main wizard.
     *
     * @var array<array-key, array<int, array<string, mixed>>>
     */
    public array $followUpPhotoClientOriginals = [];

    /**
     * Composite key → labelled prefill notice for the applicant (BL-016).
     * A prefill is a *voorzet*: the value sits editable in the form and is only
     * persisted once the applicant advances.
     *
     * @var array<string, string>
     */
    public array $prefillNotice = [];

    /**
     * Composite key → non-blocking photo-usability hint after upload (BL-007).
     * Only shown when {@see $photoHintScope} still matches the active upload + analysis.
     *
     * @var array<string, string|null>
     */
    public array $photoHint = [];

    /**
     * Scopes ephemeral photo feedback to the upload(s) + analysis run that produced it (BL-131).
     * Cleared on delete/replace; ignored when the active uploads no longer match.
     *
     * @var array<string, array<string, mixed>|null>
     */
    public array $photoHintScope = [];

    /**
     * Upload-ids that produced the current {@see $progressExtraNote} (BL-131).
     *
     * @var list<int>
     */
    public array $progressExtraNoteUploadIds = [];

    public string $saveMessage = '';

    public bool $showMissing = false;

    /**
     * Merkvoorkeur UI-modus (los van opslag): auto volgt form-values; prefer toont de keuzelijst
     * ook als er nog geen merk is gekozen.
     *
     * @var 'auto'|'none'|'prefer'
     */
    public string $brandPreferenceChoice = 'auto';

    public bool $completed = false;

    /**
     * Stapwaarheen terugkeren na “Toch doorgaan” / goede vervangfoto via banner of Afronden-link.
     */
    #[Locked]
    public string $photoFixReturnStepKey = '';

    /**
     * Terugkeer vanuit “Wijzigen” op het controle-overzicht: terug naar het overzicht,
     * niet meteen afronden (anders zou een eerder aangevinkt vinkje stil versturen).
     */
    #[Locked]
    public bool $photoFixReturnSkipsComplete = false;

    /**
     * Foto-afleidingen die off-step terminaal werden; toepassen wanneer die fotostap weer zichtbaar is.
     *
     * @var list<array{question_key: string, instance_key: string|null}>
     */
    #[Locked]
    public array $deferredPhotoDerivations = [];

    /**
     * Foto die net is weggehaald en 8 s ongedaan gemaakt kan worden (BL-147, UX #16.4).
     *
     * @var array{item_id: int, upload_id: int, answered_at: string|null}|null
     */
    public ?array $pendingFollowUpRemoval = null;

    /**
     * Hoofdwizard-foto in de prullenbak (8 s ongedaan maken, BL-147).
     *
     * @var array{
     *     upload_id: int,
     *     question_key: string,
     *     section_instance_key: string|null,
     *     composite: string,
     *     answers: list<array<string, mixed>>,
     *     facts: list<array<string, mixed>>
     * }|null
     */
    #[Locked]
    public ?array $pendingWizardRemoval = null;

    public bool $followUpMode = false;

    /**
     * Wacht op async request-prefill (keuze 2A) vóór de steplijst wordt gebouwd.
     */
    #[Locked]
    public bool $waitingForPrefill = false;

    /**
     * Embed: na eerste Volgende op request_reason wachten we op de async job,
     * daarna landen op known-summary i.p.v. opnieuw op request_reason.
     */
    #[Locked]
    public bool $resumeAfterEmbedPrefill = false;

    /** Unix-timestamp waarop de wizard-wacht begon. */
    #[Locked]
    public ?int $prefillWaitStartedAt = null;

    #[Locked]
    public int $followUpRoundId = 0;

    /**
     * Highest customer-wizard progress % shown this Livewire session (BL-123).
     * Prevents the bar from dropping when the step list grows after photo analysis.
     */
    #[Locked]
    public int $progressHighWater = 0;

    /**
     * Stable “Vraag X van Y” noemer: volgt live lijstlengte (mag omlaag bij krimpen).
     */
    #[Locked]
    public int $stepTotalHighWater = 0;

    /**
     * Of “van N” getoond mag worden (pas als ruimtes/known-summary bekend zijn).
     */
    #[Locked]
    public bool $stepCounterTotalReady = false;

    /**
     * Stabiele 1-based ordinals per step-key (alleen bij tonen toegekend → geen sprongen).
     *
     * @var array<string, int>
     */
    #[Locked]
    public array $stepDisplayOrdinals = [];

    #[Locked]
    public int $stepOrdinalSeq = 0;

    /** Na “Toch doorgaan”: korte feedback, daarna advanceAfterPhotoOverride. */
    #[Locked]
    public bool $photoOverrideAdvancePending = false;

    public int $followUpStepIndex = 0;

    /** @var array<int, string|null> */
    public array $followUpResponses = [];

    /** @var array<int, TemporaryUploadedFile|array<int, TemporaryUploadedFile>|null> */
    public array $followUpPhotoFiles = [];

    /** @var array<int, TemporaryUploadedFile|array<int, TemporaryUploadedFile>|null> */
    public array $followUpDocumentFiles = [];

    /** @var list<array{question_key: string, section_instance_key: string|null, reason: string, label?: string, instance_label?: string|null}> */
    public array $completionMissing = [];

    /**
     * Klantzichtbare uploadfase: assessing | failed | '' (idle).
     * Uploaden zelf toont de client via wire:loading.
     */
    public string $uploadPhase = '';

    public string $uploadPhaseMessage = '';

    /** Unix-timestamp waarop assessing begon (UI soft-timeout). */
    public ?int $uploadPhaseStartedAt = null;

    #[Locked]
    public string $uploadPhaseComposite = '';

    /** Korte uitleg wanneer analyse een extra klanttaak toevoegt. */
    public string $progressExtraNote = '';

    /**
     * Upload-ids per composite/follow-up-item die nog beoordeeld moeten worden.
     *
     * @var array<string, list<int>>
     */
    #[Locked]
    public array $pendingAssessUploadIds = [];

    /** @var list<string> */
    public array $assessmentUiReleased = [];

    /** Voorkomt herhaalde recover-js binnen één request-lifecycle. */
    private bool $queuedUnassessedRecovery = false;

    /**
     * Composites revealed via known-summary “Wijzigen” without clearing prefill_source yet.
     *
     * @var list<string>
     */
    public array $forceShowKnown = [];

    /**
     * Original prefill snapshot per composite while a known-summary edit is open.
     *
     * @var array<string, array{prefill_source: string, value: array<string, mixed>|null}>
     */
    public array $pendingKnownEdits = [];

    /** Show the m² field on the dimensions group (only m², not L×B). */
    public bool $showAreaOnlyField = false;

    /**
     * Request-local caches (BL-025). Not public — Livewire does not dehydrate these
     * across requests; they only collapse duplicate queries within one lifecycle.
     */
    private ?Intake $resolvedIntake = null;

    private ?IntakeTemplateVersion $resolvedVersion = null;

    /**
     * @var list<array{
     *     key: string,
     *     section_key: string,
     *     section_instance_key: string|null,
     *     question_key: string,
     *     title: string,
     *     section_title: string,
     *     description: string|null,
     *     help_text: string|null,
     *     is_repeatable: bool,
     *     is_required: bool,
     *     kind?: 'question'|'known_summary'|'question_group'|'closing_wishes',
     *     known_items?: list<array{
     *         question_key: string,
     *         section_instance_key: string|null,
     *         label: string,
     *         display_value: string,
     *         prefill_source: string
     *     }>,
     *     group_key?: string,
     *     group_question_keys?: list<string>,
     *     bundle_question_keys?: list<string>,
     *     sticky_photo_composite?: string|null,
     *     shared_scope?: bool,
     *     shared_target_instances?: list<string>,
     *     share_differs_label?: string,
     *     companion_question_keys?: list<string>,
     *     wish_prompts?: list<string>,
     *     dictation_hint?: bool,
     *     review_page?: bool
     * }>|null
     */
    private ?array $resolvedSteps = null;

    private ?string $resolvedStepsFormSignature = null;

    public function mount(string $token): void
    {
        $this->token = $token;

        $intake = request()->attributes->get('customer_intake');

        if (! $intake instanceof Intake) {
            $intake = app(ResolveIntakeByAccessToken::class)->handle($token);
        }

        $this->intakeId = $intake->id;

        // Volgend bezoek aan de klantlink: foto's die nog in de prullenbak staan
        // (tabblad binnen 8 s gesloten) gaan nu echt weg (BL-147, UX #16.4).
        app(DeleteFollowUpUpload::class)->purgePendingFor($intake);
        app(DeleteIntakeUpload::class)->purgePendingFor($intake);

        if ($intake->status === IntakeStatus::AwaitingCustomer) {
            $this->resolvedIntake = $intake->loadMissing(['answers', 'uploads']);
            $round = $intake->followUpRounds()
                ->where('status', FollowUpRoundStatus::Open)
                ->with('items')
                ->latest('round_number')
                ->firstOrFail();

            $this->followUpMode = true;
            $this->followUpRoundId = $round->id;
            $this->followUpResponses = $round->items
                ->mapWithKeys(static fn (IntakeFollowUpItem $item): array => [$item->id => $item->response_text])
                ->all();
            $this->restoreFollowUpStepIndex($round);

            return;
        }

        // Async prefill nog bezig → kalm wachtscherm; steplijst pas ná afronden (BL-140).
        // Geen wacht als de klant al begonnen is (cursor/eigen antwoord).
        if (! (bool) config('ai.request_prefill.sync_on_create', false)
            && DeriveIntentFromRequestJob::hasRecentPending($intake->id)
            && ! app(DeriveIntentFromRequest::class)->customerHasStarted($intake)) {
            $this->waitingForPrefill = true;
            $this->prefillWaitStartedAt = now()->getTimestamp();
            $this->resolvedIntake = $intake->loadMissing(['answers', 'uploads']);

            return;
        }

        $this->beginWizardAfterPrefill($intake);
    }

    /**
     * Poll tijdens prefill-wacht: klaar of timeout → lokale parse + steplijst.
     */
    public function pollPrefillWait(): void
    {
        if (! $this->waitingForPrefill) {
            return;
        }

        $maxWait = max(0, (int) config('ai.request_prefill.wizard_wait_seconds', 20));
        $started = $this->prefillWaitStartedAt ?? now()->getTimestamp();
        $timedOut = (now()->getTimestamp() - $started) >= $maxWait;
        $stillPending = DeriveIntentFromRequestJob::hasRecentPending($this->intakeId);

        if ($stillPending && ! $timedOut) {
            return;
        }

        $this->waitingForPrefill = false;
        $this->prefillWaitStartedAt = null;
        $resumeEmbed = $this->resumeAfterEmbedPrefill;
        $this->resumeAfterEmbedPrefill = false;
        $this->beginWizardAfterPrefill($this->intake());

        if ($resumeEmbed) {
            $this->landAfterEmbedPrefillWait();
        }
    }

    /**
     * Embed-opnames: request-prefill pas bij eerste klantactie (stap/foto), niet op mount/GET.
     * Idempotent; niet-embed = no-op (BL-153).
     */
    private function maybeDispatchEmbedRequestPrefill(): void
    {
        if ($this->followUpMode || $this->completed) {
            return;
        }

        app(DispatchEmbedRequestPrefillIfNeeded::class)->handle($this->intake());
    }

    /**
     * Na embed-prefill-wacht: niet opnieuw op request_reason blijven hangen.
     */
    private function landAfterEmbedPrefillWait(): void
    {
        $steps = $this->steps();
        if ($steps === []) {
            return;
        }

        foreach ($steps as $index => $step) {
            if (($step['kind'] ?? '') === 'known_summary') {
                $this->landOnStepIndex($steps, $index);

                return;
            }
        }

        foreach ($steps as $index => $step) {
            if ($step['question_key'] === 'request_reason') {
                if ($index < count($steps) - 1) {
                    $this->landOnStepIndex($steps, $index + 1);
                }

                return;
            }
        }
    }

    /**
     * Embed: na opslaan van de openingszin async prefill afwachten i.p.v. sync AI in de Livewire-request.
     */
    private function armEmbedPrefillWaitIfNeeded(): bool
    {
        $intake = $this->intake();
        if ($intake->source !== IntakeSource::Embed) {
            return false;
        }

        if ((bool) config('ai.request_prefill.sync_on_create', false)) {
            return false;
        }

        if (! DeriveIntentFromRequestJob::hasRecentPending($intake->id)) {
            return false;
        }

        $this->waitingForPrefill = true;
        $this->resumeAfterEmbedPrefill = true;
        $this->prefillWaitStartedAt = now()->getTimestamp();
        $this->saveMessage = '';

        return true;
    }

    private function beginWizardAfterPrefill(Intake $intake): void
    {
        // Herstelpass: zonder externe AI-call. Met tekst-AI aan is dit een no-op
        // (modelantwoorden blijven staan; lokale regex mag ze niet overschrijven).
        // Met tekst-AI uit draait alleen de bevroren lokale offline-fallback.
        // skipIfCustomerStarted: mount mag late prefill niet herhalen na klantstart.
        app(DeriveIntentFromRequest::class)->handle(
            $intake,
            allowExternal: false,
            skipIfCustomerStarted: true,
        );
        $intake = $intake->fresh() ?? $intake;
        $this->resolvedIntake = $intake->loadMissing(['answers', 'uploads']);

        $this->hydrateFormFromAnswers();

        $steps = $this->steps();
        $sectionKey = $intake->current_section_key;
        $questionKey = $intake->current_question_key;
        $instanceKey = $intake->current_section_instance_key;
        $this->stepIndex = app(IntakeStepBuilder::class)->indexForCursor(
            $steps,
            $sectionKey,
            $questionKey,
            $instanceKey,
        );
        $this->clampStepIndex($steps);
        // Wijzigen + refresh: forceShowKnown is gone, cursor points at a hidden step,
        // indexForCursor falls back to section start and skips earlier required work.
        // Only rewrite resume when the exact cursor target is missing from the list.
        $this->clampResumeWhenCursorMissing($steps, $sectionKey, $questionKey, $instanceKey);
        $this->syncActiveStepKey($steps);
        $this->knownStepKeys = array_map(
            static fn (array $step): string => $step['key'],
            $steps,
        );
        $this->applyPrefillForActiveStep();
        $this->recoverUnassessedUploads();
    }

    public function hydrate(): void
    {
        $intake = app(ResolveIntakeByAccessToken::class)->handle($this->token);
        abort_unless($intake->id === $this->intakeId, 404);

        $this->resolvedIntake = $intake->loadMissing(['answers', 'uploads']);
    }

    public function render(): View
    {
        $intake = $this->intake();
        $intake->loadMissing('company');
        $this->recoverUnassessedUploads();

        if ($this->followUpMode) {
            return $this->renderFollowUp($intake);
        }

        if ($this->waitingForPrefill) {
            return view('livewire.customer.intake-wizard', [
                'intake' => $intake,
                'token' => $this->token,
                'waitingForPrefill' => true,
                'completed' => false,
                'demoShortCustomer' => false,
                'demoCustomerPath' => false,
                'demoInstallerReturnUrl' => null,
                'progressPercent' => 0,
                'progressAnswered' => 0,
                'progressTotal' => 0,
                'progressExtraNote' => '',
                'step' => null,
                'steps' => [],
                'question' => null,
                'groupQuestions' => [],
                'bundleQuestions' => [],
                'visibility' => [],
                'uploadsByQuestion' => [],
                'displayPhotoHint' => [],
                'photoMismatchAssessment' => null,
                'photoNeedsOverride' => false,
                'photoNeedsQualityHint' => false,
                'distantPhotoIssues' => [],
                'photoNextBlockedByAssessment' => false,
                'stepDisplayNumber' => 0,
                'stepDisplayTotal' => 0,
                'stepDisplayTotalReady' => false,
                'saveMessage' => '',
                'isLastStep' => false,
                'isKnownSummary' => false,
                // BL-169: pandblok/intro niet op prefill-laadscherm (alleen echte stap 1).
                'showWizardIntro' => false,
                'missingRequired' => [],
                'uploadPhase' => '',
                'uploadPhaseMessage' => '',
                'uploadPhaseComposite' => '',
                'pendingAssessUploadIds' => [],
                'assessmentUiReleased' => [],
                'maxUploadKb' => PhotoUploadLimits::appMaxKilobytes(),
                'uploadHardMaxBytes' => PhotoUploadLimits::hardMaxBytes(),
                'uploadHardMaxMegapixels' => PhotoUploadLimits::hardMaxMegapixels(),
                'uploadTooLargeMessage' => PhotoUploadLimits::tooLargeMessage(),
            ]);
        }

        $version = $this->version();
        $steps = $this->steps();
        // Display and validation share one resolver: stable step key, never a bare index.
        $step = $this->resolveDisplayedStep($steps);
        if ($step === null && $steps !== []) {
            $this->realignToActiveStep();
            $steps = $this->steps();
            $step = $this->resolveDisplayedStep($steps);
        }
        // Progress / "Vraag X van Y" use the same index as the resolved step (BL-129 UX).
        $displayIndex = $this->stepIndex;
        // Banner-variant for the primary demo customer wizard (not a shortened allowlist).
        $demoCustomerPath = $intake->is_demo && ! $this->followUpMode;

        $question = null;
        $groupQuestions = [];
        $bundleQuestions = [];
        /** @var list<IntakeQuestion> $companionQuestions */
        $companionQuestions = [];
        $visibility = [];
        $uploadsByQuestion = [];
        $displayPhotoHint = [];
        $photoMismatchAssessment = null;
        $photoNeedsOverride = false;
        $photoNeedsQualityHint = false;
        $stepKind = is_array($step) ? ($step['kind'] ?? 'question') : 'question';

        if ($step !== null && ! $this->completed && $stepKind === 'closing_wishes') {
            $bundleKeys = $step['bundle_question_keys'] ?? IntakeStepBuilder::CLOSING_WISH_KEYS;
            foreach ($bundleKeys as $bundleKey) {
                $bundleQuestion = app(IntakeStepBuilder::class)->questionForStep(
                    $version,
                    $step['section_key'],
                    $bundleKey,
                );
                if ($bundleQuestion instanceof IntakeQuestion) {
                    $this->ensureAnswerShape($bundleQuestion, null);
                    $bundleQuestions[] = $bundleQuestion;
                }
            }
            $this->ensureDefaultBrandPreference();
        } elseif ($step !== null && ! $this->completed && $stepKind !== 'known_summary') {
            $question = app(IntakeStepBuilder::class)->questionForStep(
                $version,
                $step['section_key'],
                $step['question_key'],
            );

            $questionsForVisibility = collect();
            if ($question instanceof IntakeQuestion) {
                $questionsForVisibility->push($question);
            }

            // BL-172: optionele meevraag op hetzelfde scherm (gevelkant bij de kamerfoto).
            foreach ($step['companion_question_keys'] ?? [] as $companionKey) {
                $companionQuestion = app(IntakeStepBuilder::class)->questionForStep(
                    $version,
                    $step['section_key'],
                    $companionKey,
                );
                if ($companionQuestion instanceof IntakeQuestion) {
                    $companionQuestions[] = $companionQuestion;
                }
            }

            if ($stepKind === 'question_group') {
                foreach ($step['group_question_keys'] ?? [] as $groupKey) {
                    $groupQuestion = app(IntakeStepBuilder::class)->questionForStep(
                        $version,
                        $step['section_key'],
                        $groupKey,
                    );
                    if ($groupQuestion instanceof IntakeQuestion) {
                        $groupQuestions[] = $groupQuestion;
                        if (! $questionsForVisibility->contains(
                            static fn (IntakeQuestion $q): bool => $q->key === $groupQuestion->key,
                        )) {
                            $questionsForVisibility->push($groupQuestion);
                        }
                    }
                }
            }

            if ($questionsForVisibility->isNotEmpty()) {
                // Gedeelde ruimtevraag: evalueer zichtbaarheid alsof we op de eerste doelruimte zitten
                // (_shared heeft geen room_type e.d. voor regels).
                $visibilityInstance = $step['section_instance_key'];
                if (($step['shared_scope'] ?? false) === true
                    && is_array($step['shared_target_instances'] ?? null)
                    && ($step['shared_target_instances'][0] ?? null) !== null) {
                    $visibilityInstance = (string) $step['shared_target_instances'][0];
                }

                $visibility = $this->visibilityForQuestions(
                    $questionsForVisibility,
                    $visibilityInstance,
                );

                // Shared-scope: forceer zichtbaar op de _shared-composite (form key).
                if (($step['shared_scope'] ?? false) === true && $question instanceof IntakeQuestion) {
                    $sharedComposite = VisibilityResolver::compositeKey(
                        $question->key,
                        SharedRoomAnswers::SCOPE_INSTANCE,
                    );
                    $probeComposite = VisibilityResolver::compositeKey($question->key, $visibilityInstance);
                    $visibility[$sharedComposite] = [
                        'visible' => true,
                        'required' => (bool) ($visibility[$probeComposite]['required'] ?? $step['is_required']),
                    ];
                }

                // Only the composite IntakeStepBuilder marked sticky may be force-visible
                // (wall_outlet after AI sets outlet=present). Group members keep resolver results.
                $sticky = $step['sticky_photo_composite'] ?? null;
                if (is_string($sticky) && $sticky !== '') {
                    $visibility[$sticky] = [
                        'visible' => true,
                        'required' => (bool) ($visibility[$sticky]['required'] ?? false),
                    ];
                }
                $uploadsByQuestion = $this->uploadsForStep(
                    SharedRoomAnswers::isScopeInstance($step['section_instance_key'] ?? null)
                        ? null
                        : $step['section_instance_key'],
                );

                foreach ($questionsForVisibility as $visibleQuestion) {
                    $this->ensureAnswerShape($visibleQuestion, $step['section_instance_key']);
                }

                /** @var list<IntakeQuestion> $photoQuestionsForStep */
                $photoQuestionsForStep = [];
                if ($question instanceof IntakeQuestion && $question->type === QuestionType::Photo) {
                    $photoQuestionsForStep[] = $question;
                }
                if ($stepKind === 'question_group') {
                    foreach ($groupQuestions as $groupQuestion) {
                        if ($groupQuestion->type === QuestionType::Photo) {
                            $photoQuestionsForStep[] = $groupQuestion;
                        }
                    }
                }

                foreach ($photoQuestionsForStep as $photoQuestion) {
                    $composite = VisibilityResolver::compositeKey(
                        $photoQuestion->key,
                        $step['section_instance_key'],
                    );
                    $stepUploads = $uploadsByQuestion[$photoQuestion->key] ?? collect();

                    $scopedHint = $this->scopedPhotoHintMessage($composite, $stepUploads);
                    if ($scopedHint !== null) {
                        $displayPhotoHint[$composite] = $scopedHint;
                    } else {
                        $persistentHint = $this->persistentIntakePhotoHint(
                            $intake,
                            $photoQuestion,
                            $stepUploads,
                        );

                        if ($persistentHint !== null) {
                            $displayPhotoHint[$composite] = $persistentHint;
                        }
                    }

                    // Banner zolang de foto een expliciete override nodig heeft.
                    if (PhotoOverridePolicy::hasUnresolvedOverride($stepUploads)) {
                        $photoNeedsOverride = true;
                        $photoMismatchAssessment = PhotoContentSatisfaction::unresolvedWrongSubject(
                            $stepUploads,
                        );
                        // Dedup: één unieke hinttekst (categorie óf kwaliteit, niet beide).
                        $uniqueHints = PhotoOverridePolicy::uniqueCustomerFeedback($stepUploads);
                        if ($uniqueHints !== []) {
                            $displayPhotoHint[$composite] = $uniqueHints[0];
                        }
                    }

                    // Oranje kwaliteitshint alleen zonder override-panel (anders dubbel).
                    $photoNeedsQualityHint = ! $photoNeedsOverride
                        && $this->uploadsNeedQualityHint($stepUploads);
                }
            }
        }

        $stepTotal = count($steps);
        $progressPercent = $this->resolveStepProgressPercent($steps);
        // Zelfde bron als de %-balk: afgeronde stappen / totaal (huidige open telt niet mee).
        $progressAnswered = $this->completed
            ? $stepTotal
            : $this->countDoneSteps($steps);

        $isLastStep = $displayIndex >= $stepTotal - 1;
        $distantPhotoIssues = ($this->completed || $isLastStep)
            ? []
            : $this->distantUnresolvedPhotoIssues($steps, $step);
        $photoNextBlockedByAssessment = $this->stepHasLookingPhotos($step);
        $stepDisplay = $this->resolveStableStepDisplay($steps, $step, $displayIndex);
        // BL-169: pandblok/intro alleen op stap 1 — niet op laden of bekend-overzicht.
        $showWizardIntro = ! $this->completed
            && ! $this->waitingForPrefill
            && $displayIndex === 0
            && $step !== null
            && $stepKind !== 'known_summary';

        return view('livewire.customer.intake-wizard', [
            'intake' => $intake,
            'steps' => $steps,
            'step' => $step,
            'question' => $question,
            'groupQuestions' => $groupQuestions,
            'bundleQuestions' => $bundleQuestions,
            'companionQuestions' => $companionQuestions,
            'reviewFindings' => ! $this->completed
                && is_array($step)
                && ($step['review_page'] ?? false) === true
                && ($question?->meta['review_kind'] ?? null) !== 'answers'
                    ? CustomerFindings::forIntake($intake)
                    : null,
            'reviewAnswers' => ! $this->completed
                && is_array($step)
                && ($step['review_page'] ?? false) === true
                && ($question?->meta['review_kind'] ?? null) === 'answers'
                    ? CustomerAnswerOverview::forIntake($intake, $steps)
                    : null,
            'groupFieldErrors' => $this->groupFieldErrors($step),
            'topRequiredMessage' => $this->conditionalRequiredMessage($step, $visibility),
            'partnerName' => SurveyTemplates::customerPartnerName(
                $intake->company?->name,
                (string) ($intake->templateVersion?->template->key ?? ''),
            ),
            'isAircoIntake' => $this->isAircoTemplate(),
            'customerTemplateKey' => (string) ($intake->templateVersion?->template->key ?? ''),
            'demoProposalUrl' => $demoCustomerPath ? $this->demoProposalUrl() : null,
            'visibility' => $visibility,
            'uploadsByQuestion' => $uploadsByQuestion,
            'displayPhotoHint' => $displayPhotoHint,
            'photoMismatchAssessment' => $photoMismatchAssessment,
            'photoNeedsOverride' => $photoNeedsOverride,
            'photoNeedsQualityHint' => $photoNeedsQualityHint,
            'distantPhotoIssues' => $distantPhotoIssues,
            'photoNextBlockedByAssessment' => $photoNextBlockedByAssessment,
            // Prop name kept for BL-076 banner sibling; value means "primary customer path".
            'demoShortCustomer' => $demoCustomerPath,
            'demoInstallerReturnUrl' => $demoCustomerPath
                ? route('intakes.show', $intake)
                : null,
            'progressPercent' => $progressPercent,
            'progressAnswered' => $progressAnswered,
            'progressTotal' => $stepDisplay['total'],
            'stepDisplayNumber' => $stepDisplay['number'],
            'stepDisplayTotal' => $stepDisplay['total'],
            'stepDisplayTotalReady' => $stepDisplay['total_ready'],
            'progressExtraNote' => $this->progressExtraNote,
            'uploadPhase' => $this->uploadPhase,
            'uploadPhaseMessage' => $this->uploadPhaseMessage,
            'uploadPhaseComposite' => $this->uploadPhaseComposite,
            'pendingAssessUploadIds' => $this->pendingAssessUploadIds,
            'assessmentUiReleased' => $this->assessmentUiReleased,
            'currentStepPhotoComposites' => $this->photoCompositesForStep($step),
            'missingRequired' => $this->completionMissing,
            'isLastStep' => $isLastStep,
            'isKnownSummary' => $stepKind === 'known_summary',
            'showWizardIntro' => $showWizardIntro,
            'maxUploadKb' => PhotoUploadLimits::appMaxKilobytes(),
            'uploadHardMaxBytes' => PhotoUploadLimits::hardMaxBytes(),
            'uploadHardMaxMegapixels' => PhotoUploadLimits::hardMaxMegapixels(),
            'uploadTooLargeMessage' => PhotoUploadLimits::tooLargeMessage(),
        ]);
    }

    /**
     * Schildersdemo: “Vraag mijn voorstel aan” op de bedankpagina (geen sessie in Livewire-tests → null).
     */
    private function demoProposalUrl(): ?string
    {
        $request = request();

        return $request->hasSession()
            ? app(PublicDemoSession::class)->proposalUrl($request)
            : null;
    }

    /**
     * Fresh signed URL for retrying a Livewire temp upload after an empty/invalid 200 (BL-128).
     */
    #[Renderless]
    public function freshSignedUploadUrl(): string
    {
        return (new GenerateSignedUploadUrl)->forLocal();
    }

    /**
     * @param  Collection<int, IntakeUpload>  $uploads
     */
    private function uploadsNeedQualityHint(Collection $uploads): bool
    {
        foreach ($uploads as $upload) {
            $verdict = $upload->feedbackUsabilityVerdict();
            if ($verdict instanceof PhotoUsabilityVerdict && $verdict->customerHint() !== null) {
                return true;
            }
        }

        return false;
    }

    public function useSchildersDemoSamplePhoto(string $composite): void
    {
        $intake = $this->intake();
        $intake->loadMissing('templateVersion.template');
        $templateKey = (string) ($intake->templateVersion?->template->key ?? '');

        if (! $intake->is_demo || ! SurveyTemplates::isSchilders($templateKey)) {
            return;
        }

        $path = resource_path('demo/evidence/rear-facade.jpg');
        if (! is_file($path)) {
            $this->addError('photoFiles.'.$composite, 'Voorbeeldfoto ontbreekt.');

            return;
        }

        $file = new UploadedFile($path, 'voorbeeldfoto.jpg', 'image/jpeg', null, true);
        $this->uploadPhotosForComposite($composite, [$file]);
    }

    public function updatedPhotoFiles(mixed $value, ?string $key): void
    {
        if ($key === null || $key === '') {
            return;
        }

        $files = $this->normalizeUploadFiles($this->photoFiles[$key] ?? $value);

        if ($files === []) {
            return;
        }

        $this->uploadPhotosForComposite($key, $files);
    }

    public function updatedFollowUpPhotoFiles(mixed $value, ?string $key): void
    {
        $this->uploadFollowUpFiles($value, $key, FollowUpItemType::Photo);
    }

    public function updatedFollowUpDocumentFiles(mixed $value, ?string $key): void
    {
        $this->uploadFollowUpFiles($value, $key, FollowUpItemType::Document);
    }

    public function removeFollowUpUpload(int $itemId, int $uploadId): void
    {
        $this->finalizePendingFollowUpRemoval();

        $item = $this->followUpItem($itemId);
        $upload = IntakeUpload::query()->findOrFail($uploadId);
        $action = app(DeleteFollowUpUpload::class);

        try {
            if ($item->type === FollowUpItemType::Photo) {
                // Eerst alleen verbergen; echt wissen na 8 s of bij Volgende (UX #16.4).
                $previousAnsweredAt = $action->softRemove($this->intake(), $item, $upload);
                $this->pendingFollowUpRemoval = [
                    'item_id' => $item->id,
                    'upload_id' => $upload->id,
                    'answered_at' => $previousAnsweredAt?->toIso8601String(),
                ];
                $this->saveMessage = '';
            } else {
                $action->handle($this->intake(), $item, $upload);
                $this->saveMessage = 'Document verwijderd';
            }
            $this->forgetIntakeDerivedCaches();
            $this->resetErrorBag('follow_up');
        } catch (ValidationException $exception) {
            $this->addError('follow_up', $exception->errors()['upload'][0]
                ?? $exception->errors()['photo'][0]
                ?? 'Verwijderen mislukt.');
        }
    }

    /**
     * “Ongedaan maken”: zet de foto en de beoordeling terug.
     */
    public function undoFollowUpUploadRemoval(): void
    {
        $pending = $this->pendingFollowUpRemoval;
        $this->pendingFollowUpRemoval = null;

        if ($pending === null) {
            return;
        }

        try {
            app(DeleteFollowUpUpload::class)->restore(
                $this->intake(),
                $this->followUpItem((int) $pending['item_id']),
                (int) $pending['upload_id'],
                is_string($pending['answered_at']) ? Carbon::parse($pending['answered_at']) : null,
            );
            $this->forgetIntakeDerivedCaches();
            $this->resetErrorBag('follow_up');
        } catch (ValidationException $exception) {
            $this->addError('follow_up', $exception->errors()['upload'][0] ?? 'Ongedaan maken mislukt.');
        }
    }

    /**
     * Echt wissen van de weggehaalde foto (na 8 s vanuit de melding, of bij navigatie).
     */
    public function finalizePendingFollowUpRemoval(?int $uploadId = null): void
    {
        $pending = $this->pendingFollowUpRemoval;

        // A late timer from an earlier toast must not wipe a newer pending removal.
        if ($pending === null || ($uploadId !== null && (int) $pending['upload_id'] !== $uploadId)) {
            return;
        }

        $this->pendingFollowUpRemoval = null;

        app(DeleteFollowUpUpload::class)->finalize($this->intake(), (int) $pending['upload_id']);
    }

    public function removePhoto(int $uploadId): void
    {
        $this->finalizePendingWizardRemoval();

        $upload = IntakeUpload::query()->findOrFail($uploadId);
        $action = app(DeleteIntakeUpload::class);

        try {
            $snapshot = $action->snapshotDerivedState($this->intake(), $upload);
            $action->softRemove($this->intake(), $upload);

            $composite = VisibilityResolver::compositeKey(
                $upload->question_key,
                $upload->section_instance_key,
            );
            $this->pendingWizardRemoval = [
                'upload_id' => $upload->id,
                'question_key' => $upload->question_key,
                'section_instance_key' => $upload->section_instance_key,
                'composite' => $composite,
                'answers' => $snapshot['answers'],
                'facts' => $snapshot['facts'],
            ];

            // Een weggehaalde foto mag geen conclusie achterlaten die eruit was afgeleid.
            $this->invalidatePhotoDerivation($upload->question_key, $upload->section_instance_key);
            $this->runPhotoDerivation($upload->question_key, $upload->section_instance_key);

            $this->forgetIntakeDerivedCaches();
            $this->clearPhotoFeedbackForComposite($composite);
            $this->clearProgressExtraNoteIfRelatedToUpload($upload->id);
            $this->refreshAnswerInForm($composite);
            $this->saveMessage = '';
            $this->showMissing = false;
        } catch (ValidationException $e) {
            $this->addError('photo', $e->errors()['photo'][0] ?? 'Verwijderen mislukt.');
        }
    }

    public function undoWizardUploadRemoval(): void
    {
        $pending = $this->pendingWizardRemoval;
        $this->pendingWizardRemoval = null;

        if ($pending === null) {
            return;
        }

        try {
            $action = app(DeleteIntakeUpload::class);
            $action->restore($this->intake(), (int) $pending['upload_id']);
            $this->invalidatePhotoDerivation(
                (string) $pending['question_key'],
                $pending['section_instance_key'],
            );
            $action->restoreDerivedState($this->intake(), [
                'answers' => $pending['answers'],
                'facts' => $pending['facts'],
            ]);
            $this->forgetIntakeDerivedCaches();
            $this->refreshAnswerInForm((string) $pending['composite']);
            $this->resetErrorBag('photo');
        } catch (ValidationException $exception) {
            $this->addError('photo', $exception->errors()['photo'][0] ?? 'Ongedaan maken mislukt.');
        }
    }

    public function finalizePendingWizardRemoval(?int $uploadId = null): void
    {
        $pending = $this->pendingWizardRemoval;

        if ($pending === null || ($uploadId !== null && (int) $pending['upload_id'] !== $uploadId)) {
            return;
        }

        $this->pendingWizardRemoval = null;

        app(DeleteIntakeUpload::class)->finalize($this->intake(), (int) $pending['upload_id']);
    }

    public function updated(string $property): void
    {
        if (str_starts_with($property, 'followUpResponses.')) {
            $itemId = (int) substr($property, strlen('followUpResponses.'));

            if ($this->followUpMode && $itemId > 0) {
                app(SaveFollowUpTextResponse::class)->handle(
                    $this->intake(),
                    $this->followUpItem($itemId),
                    $this->followUpResponses[$itemId] ?? null,
                );
                $this->saveMessage = 'Opgeslagen';
            }

            return;
        }

        if (! str_starts_with($property, 'form.')) {
            return;
        }

        $remainder = substr($property, strlen('form.'));

        if (preg_match('/^(.*)\.(text|value|number|bool)$/', $remainder, $matches) === 1) {
            $composite = $matches[1];
            $field = $matches[2];

            unset($this->prefillNotice[$composite]);
            $this->dirtyFormComposites[$composite] = true;
            $structureChanged = $this->isStructureChange($composite, $field);
            $this->persistComposite($composite);
            if ($structureChanged) {
                $this->handleStructureChange();
            }
            $this->saveMessage = 'Opgeslagen';
            $this->showMissing = false;
            $this->realignToActiveStep();
            // BL-168: ontbrekende stap verdween na antwoord (bijv. gedeelde verdieping
            // via Afronden-link) — meteen terug, niet realign naar kamerfoto’s.
            $stepAfter = $this->currentStep();
            $stillOnAnswered = is_array($stepAfter)
                && (
                    VisibilityResolver::compositeKey(
                        $stepAfter['question_key'],
                        $stepAfter['section_instance_key'],
                    ) === $composite
                    || (
                        ($stepAfter['kind'] ?? 'question') === 'question_group'
                        && collect($stepAfter['group_question_keys'] ?? [])->contains(
                            static fn (string $groupKey): bool => VisibilityResolver::compositeKey(
                                $groupKey,
                                $stepAfter['section_instance_key'],
                            ) === $composite,
                        )
                    )
                );
            if (! $stillOnAnswered && $this->returnFromPhotoFixIfNeeded()) {
                return;
            }
            $this->maybeAutoAdvanceAfterChoice($composite, $field);

            return;
        }

        if (preg_match('/^(.*)\.values(?:\.\d+)?$/', $remainder, $matches) === 1) {
            unset($this->prefillNotice[$matches[1]]);
            $this->dirtyFormComposites[$matches[1]] = true;
            $this->persistComposite($matches[1]);
            $this->saveMessage = 'Opgeslagen';
            $this->showMissing = false;
            $this->realignToActiveStep();
        }
    }

    /**
     * Wisselt een antwoord met `meta.resets_progress` (bijv. binnen/buiten/beide) van waarde?
     * Vergelijkt met het opgeslagen antwoord, vóór dat wordt overschreven.
     */
    private function isStructureChange(string $composite, string $field): bool
    {
        if ($field !== 'value') {
            return false;
        }

        [$questionKey, $instanceKey] = $this->splitComposite($composite);
        $question = $this->questionByKey($questionKey);

        if (! $question instanceof IntakeQuestion || ($question->meta['resets_progress'] ?? false) !== true) {
            return false;
        }

        $previous = $this->answerForQuestion($questionKey, $instanceKey);
        $before = is_array($previous?->value) ? ($previous->value['value'] ?? null) : null;
        $after = is_array($this->form[$composite] ?? null) ? ($this->form[$composite]['value'] ?? null) : null;

        return is_string($before) && $before !== '' && is_string($after) && $after !== $before;
    }

    /**
     * Na een wissel van binnen/buiten/beide verandert de lijst met stappen: de voortgang rekent
     * opnieuw op de stappen die nu gelden, en eerder geüploade foto’s blijven bewaard (M2).
     */
    private function handleStructureChange(): void
    {
        $this->progressHighWater = 0;
        $this->stepDisplayOrdinals = [];
        $this->stepOrdinalSeq = 0;
        $this->forgetIntakeDerivedCaches();

        $intake = $this->intake();
        $intake->loadMissing('uploads');
        $hasPhotos = $intake->uploads->contains(
            static fn (IntakeUpload $upload): bool => $upload->purged_at === null
                && $upload->intake_follow_up_item_id === null,
        );

        if ($hasPhotos) {
            $this->progressExtraNote = 'Je wijzigt het type werk. Je eerdere foto’s blijven bewaard.';
        }
    }

    private function questionByKey(string $questionKey): ?IntakeQuestion
    {
        $version = $this->version();
        $version->loadMissing('sections.questions');

        foreach ($version->sections as $section) {
            foreach ($section->questions as $question) {
                if ($question->key === $questionKey) {
                    return $question;
                }
            }
        }

        return null;
    }

    public function nextFollowUp(): void
    {
        $this->finalizePendingFollowUpRemoval();

        if (! $this->currentFollowUpSatisfied()) {
            return;
        }

        $count = $this->followUpRound()->items->count();
        $this->followUpStepIndex = min($this->followUpStepIndex + 1, max(0, $count - 1));
        $this->saveMessage = '';
        $this->persistFollowUpStepIndex();
    }

    public function previousFollowUp(): void
    {
        $this->finalizePendingFollowUpRemoval();

        $this->followUpStepIndex = max(0, $this->followUpStepIndex - 1);
        $this->saveMessage = '';
        $this->persistFollowUpStepIndex();
    }

    public function completeFollowUp(): void
    {
        $this->finalizePendingFollowUpRemoval();

        if (! $this->currentFollowUpSatisfied()) {
            return;
        }

        // Hard gate: elke niet-goede foto vereist Vervang of Toch doorgaan.
        if ($this->followUpRoundHasUnresolvedOverride()) {
            $this->addError(
                'follow_up',
                PhotoOverridePolicy::OVERRIDE_MESSAGE,
            );

            return;
        }

        try {
            app(CompleteFollowUpRound::class)->handle(
                $this->intake(),
                $this->followUpRound(),
                $this->followUpResponses,
            );
            $this->forgetIntakeDerivedCaches();
            $this->completed = true;
            $this->saveMessage = '';
        } catch (ValidationException $exception) {
            $this->addError('follow_up', $exception->errors()['follow_up'][0] ?? 'Aanvulling afronden mislukt.');
        }
    }

    private function renderFollowUp(Intake $intake): View
    {
        $round = $this->followUpRound();
        $items = $round->items->values();
        $this->followUpStepIndex = max(0, min($this->followUpStepIndex, max(0, $items->count() - 1)));
        $item = $items->get($this->followUpStepIndex);
        $progress = app(FollowUpProgressCalculator::class)->calculate($items, $this->followUpResponses);
        $currentStatus = $item instanceof IntakeFollowUpItem
            ? ($progress['item_statuses'][$item->id] ?? null)
            : null;
        $followUpOverrideUpload = $item instanceof IntakeFollowUpItem
            && $item->type === FollowUpItemType::Photo
            ? PhotoOverridePolicy::unresolvedOverride($item->uploads)
            : null;
        $followUpMismatch = $followUpOverrideUpload instanceof IntakeUpload
            ? $followUpOverrideUpload->contentAssessment()
            : null;
        // Alleen wrong_subject-assessment voor mismatch-bannertekst; overige issues via hint/panel.
        if ($followUpMismatch instanceof PhotoContentAssessment
            && $followUpMismatch->status() !== PhotoContentAssessment::STATUS_WRONG_SUBJECT) {
            $followUpMismatch = null;
        }
        $followUpNeedsOverride = $followUpOverrideUpload instanceof IntakeUpload;
        $followUpFeedbackHints = $item instanceof IntakeFollowUpItem
            && $item->type === FollowUpItemType::Photo
            ? PhotoOverridePolicy::uniqueCustomerFeedback($item->uploads)
            : [];

        return view('livewire.customer.follow-up-wizard', [
            'intake' => $intake,
            'round' => $round,
            'items' => $items,
            'item' => $item,
            'isLastStep' => $this->followUpStepIndex >= $items->count() - 1,
            'progressPercent' => $this->completed ? 100 : $progress['percent'],
            'progressCompleted' => $progress['completed'],
            'progressTotal' => $progress['total'],
            'currentItemStatus' => $currentStatus,
            'uploadPhase' => $this->uploadPhase,
            'uploadPhaseMessage' => $this->uploadPhaseMessage,
            'uploadPhaseComposite' => $this->uploadPhaseComposite,
            'pendingAssessUploadIds' => $this->pendingAssessUploadIds,
            'assessmentUiReleased' => $this->assessmentUiReleased,
            'followUpPhotoHint' => $followUpFeedbackHints[0] ?? null,
            'followUpMismatchAssessment' => $followUpMismatch,
            'followUpNeedsOverride' => $followUpNeedsOverride,
            'followUpThankYouMessage' => PhotoOverridePolicy::THANK_YOU_COPY,
            'followUpDemoReturnUrl' => app(PublicDemoSession::class)->workspaceReturnUrl(request(), $intake),
            'followUpDemoProposalUrl' => $intake->is_demo ? $this->demoProposalUrl() : null,
            'isAircoIntake' => $this->isAircoTemplate(),
            'customerTemplateKey' => (string) ($intake->templateVersion?->template->key ?? ''),
            'partnerName' => SurveyTemplates::customerPartnerName(
                $intake->company?->name,
                (string) ($intake->templateVersion?->template->key ?? ''),
            ),
            'choiceOptions' => $item instanceof IntakeFollowUpItem
                && $item->type === FollowUpItemType::Choice
                ? $this->followUpChoiceOptions($item)
                : [],
            'maxUploadKb' => PhotoUploadLimits::appMaxKilobytes(),
            'uploadHardMaxBytes' => PhotoUploadLimits::hardMaxBytes(),
            'uploadHardMaxMegapixels' => PhotoUploadLimits::hardMaxMegapixels(),
            'uploadTooLargeMessage' => PhotoUploadLimits::tooLargeMessage(),
            'maxPhotos' => (int) config('intake.follow_up.max_photos_per_item', 5),
            'maxDocuments' => (int) config('intake.follow_up.max_documents_per_item', 3),
        ]);
    }

    private function followUpRound(): IntakeFollowUpRound
    {
        return IntakeFollowUpRound::query()
            ->with(['items.uploads'])
            ->where('intake_id', $this->intakeId)
            ->findOrFail($this->followUpRoundId);
    }

    private function followUpItem(int $itemId): IntakeFollowUpItem
    {
        return IntakeFollowUpItem::query()
            ->whereHas('round', fn ($query) => $query
                ->where('intake_id', $this->intakeId)
                ->where('id', $this->followUpRoundId))
            ->findOrFail($itemId);
    }

    private function currentFollowUpSatisfied(): bool
    {
        $item = $this->followUpRound()->items->get($this->followUpStepIndex);

        if (! $item instanceof IntakeFollowUpItem) {
            return false;
        }

        if ($item->type === FollowUpItemType::Text || $item->type === FollowUpItemType::Choice) {
            $response = trim((string) ($this->followUpResponses[$item->id] ?? ''));

            if ($response === '') {
                $this->addError(
                    'follow_up',
                    $item->type === FollowUpItemType::Choice
                        ? 'Kies eerst één van de opties.'
                        : 'Typ eerst je antwoord.',
                );

                return false;
            }

            if ($item->type === FollowUpItemType::Choice) {
                $allowed = collect($this->followUpChoiceOptions($item))
                    ->pluck('value')
                    ->all();
                if (! in_array($response, $allowed, true)) {
                    $this->addError('follow_up', 'Kies een van de getoonde opties.');

                    return false;
                }
            }

            app(SaveFollowUpTextResponse::class)->handle($this->intake(), $item, $response);

            return true;
        }

        if ($item->uploads->isEmpty()) {
            $this->addError(
                'follow_up',
                $item->type === FollowUpItemType::Photo
                    ? 'Voeg eerst minimaal één foto toe.'
                    : 'Voeg eerst minimaal één PDF-document toe.',
            );

            return false;
        }

        // Soft-timeout matches the client (ui_soft_timeout_seconds): after that the
        // customer may continue; pending assessment finishes in the background.
        if ($item->type === FollowUpItemType::Photo
            && $item->uploads->contains(
                static fn (IntakeUpload $upload): bool => PhotoAssessmentSoftTimeout::blocksCustomerProgress($upload),
            )) {
            $this->addError('follow_up', 'Even geduld: we beoordelen je foto nog.');

            return false;
        }

        // Known photo issues: block next/complete unless explicitly overridden.
        if ($item->type === FollowUpItemType::Photo
            && PhotoOverridePolicy::hasUnresolvedOverride($item->uploads)) {
            $this->addError(
                'follow_up',
                PhotoOverridePolicy::OVERRIDE_MESSAGE,
            );

            return false;
        }

        return true;
    }

    private function followUpRoundHasUnresolvedOverride(): bool
    {
        foreach ($this->followUpRound()->items as $item) {
            if ($item->type !== FollowUpItemType::Photo) {
                continue;
            }

            if (PhotoOverridePolicy::hasUnresolvedOverride($item->uploads)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Soft continue for follow-up: customer explicitly overrides a non-good photo
     * (wrong subject, low resolution, unusable, not_assessed).
     * Task may then be sent; installer still sees that review is needed.
     */
    public function acceptFollowUpPhotoMismatch(): void
    {
        if ($this->completed || ! $this->followUpMode) {
            return;
        }

        $item = $this->followUpRound()->items->get($this->followUpStepIndex);

        if (! $item instanceof IntakeFollowUpItem || $item->type !== FollowUpItemType::Photo) {
            return;
        }

        $item->loadMissing('uploads');
        $acceptedAny = PhotoOverridePolicy::acceptOverrides($item->uploads) > 0;

        if (! $acceptedAny) {
            return;
        }

        $this->resetErrorBag('follow_up');
        $this->forgetIntakeDerivedCaches();
        $this->saveMessage = PhotoOverridePolicy::OVERRIDE_ACCEPTED_FLASH;
    }

    /**
     * Replace non-good follow-up photos and open the file picker.
     */
    public function replaceFollowUpMismatchedPhoto(): void
    {
        $this->finalizePendingFollowUpRemoval();

        if ($this->completed || ! $this->followUpMode) {
            return;
        }

        $item = $this->followUpRound()->items->get($this->followUpStepIndex);

        if (! $item instanceof IntakeFollowUpItem || $item->type !== FollowUpItemType::Photo) {
            return;
        }

        $item->loadMissing('uploads');
        $intake = $this->intake();
        $removed = false;

        foreach ($item->uploads as $upload) {
            if (! PhotoOverridePolicy::needsOverride($upload)) {
                continue;
            }

            app(DeleteFollowUpUpload::class)->handle($intake, $item, $upload);
            $removed = true;
        }

        if (! $removed) {
            return;
        }

        $this->resetErrorBag('follow_up');
        $this->forgetIntakeDerivedCaches();
        $this->saveMessage = '';
        $inputId = 'follow-up-photo-input-'.$item->id;
        $this->js('document.getElementById('.json_encode($inputId).')?.click()');
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function followUpChoiceOptions(IntakeFollowUpItem $item): array
    {
        $task = ContributionTask::query()
            ->where('intake_follow_up_item_id', $item->id)
            ->first();
        $meta = is_array($task?->meta) ? $task->meta : [];
        $choices = $meta['choices'] ?? [];

        if (! is_array($choices)) {
            return [];
        }

        $normalized = [];
        foreach ($choices as $choice) {
            if (! is_array($choice)) {
                continue;
            }
            $value = trim((string) ($choice['value'] ?? ''));
            $label = trim((string) ($choice['label'] ?? ''));
            if ($value === '' || $label === '') {
                continue;
            }
            $normalized[] = [
                'value' => $value,
                'label' => $label,
            ];
        }

        return $normalized;
    }

    /**
     * Commit a short_text/number value from Enter, then advance (BL-023).
     * Needed because wire:model.blur has not synced yet when Enter is pressed.
     */
    public function advanceFromEnter(string $composite, string $field, mixed $value): void
    {
        if ($this->completed || ! in_array($field, ['text', 'number'], true)) {
            return;
        }

        if (! is_array($this->form[$composite] ?? null)) {
            $this->form[$composite] = [];
        }

        $this->form[$composite][$field] = $value;

        unset($this->prefillNotice[$composite]);

        $leavingForcedEdit = in_array($composite, $this->forceShowKnown, true);
        $this->persistComposite($composite);
        $this->saveMessage = 'Opgeslagen';
        $this->showMissing = false;
        $this->realignToActiveStep();

        if ($leavingForcedEdit) {
            $this->leaveForcedKnownEdit();

            return;
        }

        $step = $this->currentStep();
        if (($step['kind'] ?? 'question') === 'known_summary') {
            return;
        }

        $this->next();
    }

    /**
     * @return list<TemporaryUploadedFile>
     */
    private function normalizeUploadFiles(mixed $raw): array
    {
        if ($raw instanceof TemporaryUploadedFile) {
            return [$raw];
        }

        if (! is_array($raw)) {
            return [];
        }

        $files = [];

        foreach ($raw as $file) {
            if ($file instanceof TemporaryUploadedFile) {
                $files[] = $file;
            }
        }

        return $files;
    }

    private function uploadFollowUpFiles(mixed $value, ?string $key, FollowUpItemType $type): void
    {
        $this->finalizePendingFollowUpRemoval();

        if (! $this->followUpMode || $key === null || ! ctype_digit($key)) {
            return;
        }

        $itemId = (int) $key;
        $composite = (string) $itemId;
        $property = $type === FollowUpItemType::Photo
            ? 'followUpPhotoFiles'
            : 'followUpDocumentFiles';
        $errorBagKey = $property.'.'.$key;
        $this->resetErrorBag($errorBagKey);
        $files = $this->normalizeUploadFiles($this->{$property}[$itemId] ?? $value);

        if ($files === []) {
            return;
        }

        // Alleen deze item-fase resetten; pending van andere items blijft staan.
        $this->clearProgressExtraNote();
        $this->clearPendingIdsFor($composite);
        // New upload always gets a fresh soft-timeout clock (even when switching composite).
        $this->assessmentUiReleased = array_values(array_filter(
            $this->assessmentUiReleased,
            static fn (string $key): bool => $key !== $composite,
        ));
        $this->uploadPhase = '';
        $this->uploadPhaseMessage = '';
        $this->uploadPhaseStartedAt = null;

        $item = $this->followUpItem($itemId);
        $intake = $this->intake();
        $this->uploadPhaseComposite = $composite;

        $stored = 0;
        $error = null;
        $duplicateNotice = false;
        /** @var list<string> $skippedNames */
        $skippedNames = [];
        /** @var list<int> $storedUploadIds */
        $storedUploadIds = [];
        /** @var array<int, array<string, mixed>> $clientOriginals */
        $clientOriginals = $this->followUpPhotoClientOriginals[$composite] ?? [];

        foreach ($files as $index => $file) {
            try {
                if ($type === FollowUpItemType::Photo && ! $this->temporaryUploadLooksLikePhoto($file)) {
                    $skippedNames[] = $file->getClientOriginalName() ?: 'bestand';

                    continue;
                }

                $clientMeta = is_array($clientOriginals[$index] ?? null) ? $clientOriginals[$index] : [];
                $rawWidth = $clientMeta['width'] ?? null;
                $rawHeight = $clientMeta['height'] ?? null;
                $clientWidth = is_numeric($rawWidth) ? (int) $rawWidth : null;
                $clientHeight = is_numeric($rawHeight) ? (int) $rawHeight : null;

                $upload = app(StoreFollowUpUpload::class)->handle(
                    $intake,
                    $item,
                    $file,
                    clientOriginalWidth: $clientWidth,
                    clientOriginalHeight: $clientHeight,
                );

                if (! $upload->wasRecentlyCreated) {
                    $duplicateNotice = true;

                    if ($type === FollowUpItemType::Photo) {
                        $needsWork = $upload->usability_verdict === null
                            || ! app(PhotoAssessmentLifecycle::class)->isTerminal($upload);

                        if ($needsWork) {
                            $storedUploadIds[] = $upload->id;
                        }
                    }

                    continue;
                }

                $this->rememberStoredUpload($upload);
                $stored++;
                $storedUploadIds[] = $upload->id;
            } catch (ValidationException $exception) {
                $error = $exception->errors()['upload'][0]
                    ?? $exception->errors()['photo'][0]
                    ?? 'Bestand uploaden mislukt.';
            } catch (\Throwable $exception) {
                report($exception);
                $error = $this->customerThrowableMessage($exception, 'upload');
            }
        }

        $this->{$property}[$itemId] = null;
        $remainingOriginals = $this->followUpPhotoClientOriginals;
        unset($remainingOriginals[$composite]);
        $this->followUpPhotoClientOriginals = $remainingOriginals;
        $storedUploadIds = array_values(array_unique($storedUploadIds));

        if ($skippedNames !== []) {
            $skipMessage = collect($skippedNames)
                ->unique()
                ->map(static fn (string $name): string => $name.' is geen foto en is niet meegenomen.')
                ->implode(' ');
            $this->addError($errorBagKey, $skipMessage);
        }

        if ($storedUploadIds !== [] && $type === FollowUpItemType::Photo) {
            // BL-143: variants + usability + AI via ProcessIntakePhotoVariantsJob.
            // Always enter assessing so pollPendingAssessments applies quality hints
            // even when the sync queue already reached a terminal status.
            $this->setPendingIdsFor($composite, $storedUploadIds);
            $this->setUploadPhase('assessing', PhotoCustomerStatus::LOOKING);
            // UX: no top "Foto opgeslagen" banner while assessment is still running.
            $this->saveMessage = $duplicateNotice && $stored === 0
                ? 'Deze foto staat er al'
                : '';
            $this->persistFollowUpStepIndex();

            // Sync queue (tests / local): variants may already be terminal — resolve
            // hints/override UI in this same request instead of waiting for wire:poll.
            $this->pollPendingAssessments();

            return;
        }

        if ($stored > 0) {
            $this->clearUploadPhase();
            $this->saveMessage = $type === FollowUpItemType::Photo
                ? ($stored === 1 ? 'Foto opgeslagen' : "{$stored} foto's opgeslagen")
                : ($stored === 1 ? 'Document opgeslagen' : "{$stored} documenten opgeslagen");
            $this->persistFollowUpStepIndex();
        } elseif ($duplicateNotice) {
            $this->clearUploadPhase();
            $this->saveMessage = 'Deze foto staat er al';
        } elseif ($error !== null) {
            $this->setUploadPhase('failed', 'Uploaden mislukt. Je eerdere antwoorden blijven bewaard.');
            $this->addError($errorBagKey, $error);
            $this->saveMessage = '';
        } else {
            $this->clearUploadPhase();
            $this->saveMessage = '';
        }
    }

    /**
     * Poll: AI-beoordeling gebeurt in AssessUploadedPhotoJob; hier alleen resultaten ophalen.
     * Blijft beschikbaar als assessPendingUploads voor Alpine-timeout / legacy-tests.
     */
    public function assessPendingUploads(): void
    {
        $this->pollPendingAssessments();
    }

    /**
     * @param  string|null  $composite  Wizard step composite (wire:poll passes this). Defaults to uploadPhaseComposite.
     */
    public function pollPendingAssessments(?string $composite = null): void
    {
        $composite = is_string($composite) && $composite !== ''
            ? $composite
            : $this->uploadPhaseComposite;

        if ($composite === '' || $this->pendingIdsFor($composite) === []) {
            // Geen pending ids maar wel assessing op deze composite → vastgelopen fase opruimen.
            // Do not clear a failed panel via poll (failed is not a poll trigger).
            if ($composite !== ''
                && $composite === $this->uploadPhaseComposite
                && $this->uploadPhase === 'assessing') {
                $this->clearUploadPhase();
            }
            $this->skipRenderIfBackgroundPhotoPoll($composite);

            return;
        }

        if ($this->followUpMode) {
            $this->pollPendingFollowUpAssessments($composite);

            return;
        }

        $uploadIds = $this->pendingIdsFor($composite);
        $intake = $this->intake();
        [$questionKey, $instanceKey] = $this->splitComposite($composite);
        $lifecycle = app(PhotoAssessmentLifecycle::class);

        $stillPending = [];
        $hints = [];
        $previousKeys = app(ProgressCalculator::class)->calculate($intake, $this->version())['task_keys'];

        foreach ($uploadIds as $uploadId) {
            $upload = IntakeUpload::query()
                ->where('intake_id', $intake->id)
                ->whereKey($uploadId)
                ->first();

            if (! $upload instanceof IntakeUpload) {
                continue;
            }

            if ($questionKey === '') {
                $questionKey = $upload->question_key;
                $instanceKey = $upload->section_instance_key;
            }

            // Wacht tot assessment_status terminaal is (assessed / heuristic_rejected / not_assessed / reused).
            if (! $lifecycle->isTerminal($upload)) {
                $stillPending[] = $upload->id;

                continue;
            }

            $retakeHint = $upload->feedbackUsabilityVerdict() instanceof PhotoUsabilityVerdict
                ? $this->photoRetakeHint($upload->feedbackUsabilityVerdict(), $upload->question_key)
                : null;
            if ($retakeHint !== null) {
                $hints[] = $retakeHint;
            }

            $assessment = $upload->contentAssessment();
            if ($assessment instanceof PhotoContentAssessment
                && ($msg = $assessment->customerMessage()) !== null) {
                $hints[] = $msg;
            }
        }

        if ($stillPending !== []) {
            $softReleased = in_array($composite, $this->assessmentUiReleased, true);

            if ($this->assessmentSoftTimedOut($composite) && ! $softReleased) {
                $this->softReleasePendingAssessment($composite);
                $this->skipRenderIfBackgroundPhotoPoll($composite);

                return;
            }

            // After soft-release: quiet poll (no assessing busy UI) until terminal
            // or absolute max wait, then drop pending ids (watchdog still covers DB).
            if ($softReleased) {
                if ($this->assessmentQuietPollExhausted($composite)) {
                    $this->clearPendingIdsFor($composite);
                    if ($this->uploadPhaseComposite === $composite) {
                        $this->uploadPhaseComposite = '';
                    }
                    $this->skipRenderIfBackgroundPhotoPoll($composite);

                    return;
                }

                $this->setPendingIdsFor($composite, $stillPending);
                $this->skipRenderIfBackgroundPhotoPoll($composite);

                return;
            }

            $this->setPendingIdsFor($composite, $stillPending);
            // Re-anchor to oldest pending created_at (not now()) when poll switches composite.
            $this->beginAssessingFromPendingCreatedAt($composite, $stillPending);
            $this->skipRenderIfBackgroundPhotoPoll($composite);

            return;
        }

        // Decide skipRender BEFORE derive/realign: a current-step photo can become
        // rule-hidden (e.g. wall_outlet → outlet=present) and realign away — still render
        // so the assessment tile morphs (E2E 08). Background polls stay silent (E2E 01).
        $pollTargetsCurrentStep = $this->photoCompositeIsOnCurrentStep($composite);

        // Prefill/afgeleide antwoorden: alleen form verversen als deze fotostap zichtbaar is,
        // anders klantinvoer op de huidige stap overschrijven.
        if ($questionKey !== '') {
            if ($pollTargetsCurrentStep) {
                $this->applyPhotoDerivationResults($questionKey, $instanceKey);
            } else {
                // N30: derive draaide al in de job; markeer catch-up vóór defer (cursor kan al verder zijn).
                $this->markCatchUpAfterBackgroundDerive($questionKey, $instanceKey);
                $this->deferPhotoDerivation($questionKey, $instanceKey);
            }
        }

        $this->forgetIntakeDerivedCaches();
        $this->realignToActiveStep();

        $progressAfter = app(ProgressCalculator::class)->calculate($this->intake(), $this->version());
        $this->setProgressExtraNoteFromNewTasks($previousKeys, $progressAfter, $uploadIds);

        $this->storeScopedPhotoHint($composite, $uploadIds, $hints);

        $this->clearPendingIdsFor($composite);
        if ($this->uploadPhaseComposite === $composite) {
            $this->clearUploadPhase();
        }

        // Achtergrond-poll mag geen DOM-morph doen: concurrent wire:model.live (floor_level)
        // wordt anders binnen seconden weer unchecked (E2E 01).
        if (! $pollTargetsCurrentStep) {
            $this->skipRender();

            return;
        }

        // Waarschuwingspaneel vaak boven de sticky knop: scroll in beeld (BL-157).
        if ($questionKey !== '' && PhotoContentSatisfaction::unresolvedOverride(
            $this->intake()->uploads->filter(
                static function (IntakeUpload $upload) use ($questionKey, $instanceKey): bool {
                    if ($upload->question_key !== $questionKey) {
                        return false;
                    }

                    return $instanceKey === null
                        ? $upload->section_instance_key === null
                        : $upload->section_instance_key === $instanceKey;
                },
            ),
        ) instanceof IntakeUpload) {
            $this->dispatch('scroll-to-photo-mismatch');
        }
    }

    /**
     * Achtergrond-poll (foto op ándere stap): wel serverstate (catch-up, pending ids), geen HTML-morph.
     * Polls voor de huidige stap blijven renderen — anders blijft “We bekijken je foto” hangen (N3).
     */
    private function skipRenderIfBackgroundPhotoPoll(string $composite): void
    {
        if ($composite !== '' && ! $this->photoCompositeIsOnCurrentStep($composite)) {
            $this->skipRender();
        }
    }

    public function retryFailedUploadPhase(?string $composite = null): void
    {
        $composite = is_string($composite) && $composite !== ''
            ? $composite
            : $this->uploadPhaseComposite;

        $this->resetErrorBag();
        $this->clearSoftReleaseForComposite($composite);

        if ($composite === '' || $this->pendingIdsFor($composite) === []) {
            $this->recoverUnassessedUploads(force: true);

            $recovered = $this->uploadPhaseComposite;
            if ($recovered === '' || $this->pendingIdsFor($recovered) === []) {
                $this->clearUploadPhase();
                $this->saveMessage = 'Je kunt de foto opnieuw kiezen.';

                return;
            }

            // Soft-released composites must re-enter assessing after force-recover.
            $this->clearSoftReleaseForComposite($recovered);
            $this->uploadPhaseStartedAt = null;
            $this->setUploadPhase('assessing', PhotoCustomerStatus::LOOKING);

            return;
        }

        $this->uploadPhaseComposite = $composite;
        // Explicit retry = new assessing clock (also after soft-release).
        $this->uploadPhaseStartedAt = null;
        $this->redispatchPendingAssessments($composite);
        $this->setUploadPhase('assessing', PhotoCustomerStatus::LOOKING);
    }

    private function clearSoftReleaseForComposite(string $composite): void
    {
        if ($composite === '') {
            return;
        }

        $this->assessmentUiReleased = array_values(array_filter(
            $this->assessmentUiReleased,
            static fn (string $key): bool => $key !== $composite,
        ));
    }

    /**
     * Beoordeel alleen de pending follow-upfoto's van de gepollde composite.
     */
    private function pollPendingFollowUpAssessments(string $composite): void
    {
        $uploadIds = $this->pendingIdsFor($composite);
        $intake = $this->intake();
        $lifecycle = app(PhotoAssessmentLifecycle::class);

        $stillPending = [];

        foreach ($uploadIds as $uploadId) {
            $upload = IntakeUpload::query()
                ->where('intake_id', $intake->id)
                ->whereKey($uploadId)
                ->first();

            if (! $upload instanceof IntakeUpload) {
                continue;
            }

            if (! $lifecycle->isTerminal($upload)) {
                $stillPending[] = $upload->id;
            }
        }

        if ($stillPending !== []) {
            $softReleased = in_array($composite, $this->assessmentUiReleased, true);

            if ($this->assessmentSoftTimedOut($composite) && ! $softReleased) {
                $this->softReleasePendingAssessment($composite);

                return;
            }

            if ($softReleased) {
                if ($this->assessmentQuietPollExhausted($composite)) {
                    $this->clearPendingIdsFor($composite);
                    if ($this->uploadPhaseComposite === $composite) {
                        $this->uploadPhaseComposite = '';
                    }

                    return;
                }

                $this->setPendingIdsFor($composite, $stillPending);

                return;
            }

            $this->setPendingIdsFor($composite, $stillPending);
            // Re-anchor to oldest pending created_at (not now()) when poll switches composite.
            $this->beginAssessingFromPendingCreatedAt($composite, $stillPending);

            return;
        }

        // Override-/mismatch-panel (PhotoOverridePolicy) is the single place for
        // quality + wrong_subject copy in follow-up — no duplicate Livewire error bag.
        $this->clearPendingIdsFor($composite);
        if ($this->uploadPhaseComposite === $composite) {
            $this->clearUploadPhase();
        }
    }

    private function assessmentSoftTimedOut(string $composite): bool
    {
        $limit = PhotoAssessmentSoftTimeout::seconds();

        $startedAt = $this->uploadPhaseStartedAt;
        if ($startedAt !== null && $composite === $this->uploadPhaseComposite) {
            // Phase clock is authoritative while assessing is active for this composite.
            return (now()->getTimestamp() - (int) $startedAt) >= $limit;
        }

        // Fallback: oudste pending upload.created_at (not assessment_queued_at — that resets).
        foreach ($this->pendingIdsFor($composite) as $uploadId) {
            $createdAt = IntakeUpload::query()->whereKey($uploadId)->value('created_at');
            if ($createdAt !== null && now()->subSeconds($limit)->gte($createdAt)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Absolute ceiling for quiet background poll after soft-release (~10 min), per composite.
     * Uses created_at so pipeline resets of assessment_queued_at cannot stall forever.
     */
    private function assessmentQuietPollExhausted(string $composite): bool
    {
        $maxSeconds = 600;

        foreach ($this->pendingIdsFor($composite) as $uploadId) {
            $createdAt = IntakeUpload::query()->whereKey($uploadId)->value('created_at');
            if ($createdAt !== null && now()->subSeconds($maxSeconds)->gte($createdAt)) {
                return true;
            }
        }

        return false;
    }

    private function softReleasePendingAssessment(string $composite): void
    {
        // Keep pending ids so quiet wire:poll can pick up the terminal result
        // (staging intake 82: backend done at ~80s but UI stayed on Ontvangen).
        if (! in_array($composite, $this->assessmentUiReleased, true)) {
            $this->assessmentUiReleased[] = $composite;
        }

        // Clear busy UI only — do not clear pending ids.
        $this->uploadPhase = '';
        $this->uploadPhaseMessage = '';
        $this->uploadPhaseStartedAt = null;
        // Keep uploadPhaseComposite so quiet poll stays scoped.
        if ($this->uploadPhaseComposite === '') {
            $this->uploadPhaseComposite = $composite;
        }

        // Soft-timeoutregel staat in het fotomeldingsvak (niet als saveMessage / tegeltekst).
        $this->saveMessage = '';
    }

    private function setUploadPhase(string $phase, string $message): void
    {
        $this->uploadPhase = $phase;
        $this->uploadPhaseMessage = $message;

        if ($phase === 'assessing' && $this->uploadPhaseStartedAt === null) {
            $this->uploadPhaseStartedAt = now()->getTimestamp();
        }

        if ($phase !== 'assessing') {
            $this->uploadPhaseStartedAt = null;
        }
    }

    private function clearUploadPhase(): void
    {
        $this->uploadPhase = '';
        $this->uploadPhaseMessage = '';
        $this->uploadPhaseComposite = '';
        $this->uploadPhaseStartedAt = null;
    }

    /**
     * @return list<int>
     */
    private function pendingIdsFor(string $key): array
    {
        if (! array_key_exists($key, $this->pendingAssessUploadIds)) {
            return [];
        }

        return array_values(array_unique(array_map('intval', $this->pendingAssessUploadIds[$key])));
    }

    /**
     * @param  list<int>  $ids
     */
    private function setPendingIdsFor(string $key, array $ids): void
    {
        $normalized = array_values(array_unique(array_map('intval', $ids)));

        if ($normalized === []) {
            unset($this->pendingAssessUploadIds[$key]);

            return;
        }

        $this->pendingAssessUploadIds[$key] = $normalized;
    }

    private function clearPendingIdsFor(string $key): void
    {
        unset($this->pendingAssessUploadIds[$key]);
    }

    /**
     * Vangnet: usability_verdict mag nooit NULL blijven (voorkomt recovery-lus).
     *
     * @param  list<int>  $uploadIds
     */
    private function ensurePendingUploadsHaveUsabilityVerdict(array $uploadIds): void
    {
        foreach ($uploadIds as $uploadId) {
            $upload = IntakeUpload::query()
                ->where('intake_id', $this->intake()->id)
                ->whereKey($uploadId)
                ->first();

            if (! $upload instanceof IntakeUpload) {
                continue;
            }

            if ($upload->usability_verdict === null) {
                AssessPhotoUsability::persistFallbackVerdict($upload);
            }
        }
    }

    /**
     * @param  list<int>  $uploadIds
     */
    private function redispatchPendingAssessments(string $composite, ?array $uploadIds = null): void
    {
        $ids = $uploadIds ?? $this->pendingIdsFor($composite);
        $lifecycle = app(PhotoAssessmentLifecycle::class);

        foreach ($ids as $uploadId) {
            $upload = IntakeUpload::query()
                ->where('intake_id', $this->intake()->id)
                ->whereKey($uploadId)
                ->first();

            if (! $upload instanceof IntakeUpload) {
                continue;
            }

            // Forceer herbeoordeling: wis not_assessed zodat de job opnieuw mag draaien.
            $assessment = $upload->contentAssessment();
            if ($assessment instanceof PhotoContentAssessment && $assessment->needsReassessment()) {
                $upload->forceFill([
                    'content_assessment' => null,
                    'assessment_status' => PhotoAssessmentStatus::Pending,
                    'assessment_queued_at' => now(),
                ])->save();
            }

            if ($lifecycle->isTerminal($upload->fresh() ?? $upload)
                && ! ($upload->fresh()?->contentAssessment()?->needsReassessment() ?? false)) {
                continue;
            }

            $lifecycle->dispatch($upload->fresh() ?? $upload, $this->correlationIdForUpload($upload));
        }

        $this->setPendingIdsFor($composite, $ids);
        // Do NOT reset uploadPhaseStartedAt here — Alpine "Opnieuw beoordelen" /
        // quiet redispatch must not postpone the soft-timeout indefinitely
        // (demotest 8 okt taak 4).
    }

    /**
     * Na reload/timeout: uploads zonder usability of zonder AI-verdict opnieuw in de wachtrij.
     */
    private function recoverUnassessedUploads(bool $force = false): void
    {
        if ($this->queuedUnassessedRecovery || $this->completed) {
            return;
        }

        if (! $force && $this->uploadPhase === 'failed') {
            return;
        }

        if (
            ! $force
            && $this->uploadPhase === 'assessing'
            && $this->uploadPhaseComposite !== ''
            && $this->pendingIdsFor($this->uploadPhaseComposite) !== []
        ) {
            return;
        }

        if ($this->followUpMode) {
            $items = $this->followUpRound()->items->values();
            $item = $items->get($this->followUpStepIndex);

            if (! $item instanceof IntakeFollowUpItem || $item->type !== FollowUpItemType::Photo) {
                return;
            }

            $item->unsetRelation('uploads');
            $item->load('uploads');
            $ids = $item->uploads
                ->filter(static function (IntakeUpload $upload): bool {
                    if ($upload->usability_verdict === null) {
                        return true;
                    }

                    $status = $upload->assessment_status;

                    // Alleen niet-terminale status (pending). not_assessed is klaar tot expliciete retry.
                    return ! ($status instanceof PhotoAssessmentStatus && $status->isTerminal());
                })
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->values()
                ->all();

            if ($ids === []) {
                return;
            }

            $composite = (string) $item->id;
            if (in_array($composite, $this->assessmentUiReleased, true) && ! $force) {
                return;
            }
            foreach ($ids as $uploadId) {
                $upload = IntakeUpload::query()->find($uploadId);
                if ($upload instanceof IntakeUpload && $upload->usability_verdict === null) {
                    app(AssessPhotoUsability::class)->handle(
                        $upload,
                        correlationId: $this->correlationIdForUpload($upload),
                    );
                }
            }
            $this->ensurePendingUploadsHaveUsabilityVerdict($ids);
            $this->redispatchPendingAssessments($composite, $ids);
            $this->beginAssessingFromPendingCreatedAt($composite, $ids);
            $this->queuedUnassessedRecovery = true;

            return;
        }

        $intake = $this->intake();
        /** @var Collection<int, IntakeUpload> $unassessed */
        $unassessed = IntakeUpload::query()
            ->where('intake_id', $intake->id)
            ->whereNull('intake_follow_up_item_id')
            ->where('question_key', '!=', 'installer_evidence')
            ->orderBy('id')
            ->get()
            ->filter(function (IntakeUpload $upload): bool {
                if ($upload->usability_verdict === null) {
                    return true;
                }

                if ($this->photoAnalysisProfileName($upload->question_key) === null) {
                    // Geen AI: zorg dat status terminaal is.
                    if (! app(PhotoAssessmentLifecycle::class)->isTerminal($upload)) {
                        app(PhotoAssessmentLifecycle::class)->markAssessed($upload);
                    }

                    return false;
                }

                $status = $upload->assessment_status;

                // Alleen pending — not_assessed/heuristic_rejected/assessed/reused niet auto-herstellen.
                return ! ($status instanceof PhotoAssessmentStatus && $status->isTerminal());
            })
            ->values();

        if ($unassessed->isEmpty()) {
            return;
        }

        $step = $this->currentStep();
        $preferred = null;

        if ($step !== null) {
            $photoQuestion = $this->photoQuestionForStep($step);
            $preferredKey = $photoQuestion instanceof IntakeQuestion
                ? $photoQuestion->key
                : $step['question_key'];
            $preferredComposite = VisibilityResolver::compositeKey(
                $preferredKey,
                $step['section_instance_key'],
            );
            $matching = $unassessed->filter(
                static fn (IntakeUpload $upload): bool => VisibilityResolver::compositeKey(
                    $upload->question_key,
                    $upload->section_instance_key,
                ) === $preferredComposite,
            );

            if ($matching->isNotEmpty()) {
                $preferred = $matching;
            }
        }

        $group = $preferred ?? $unassessed->groupBy(
            static fn (IntakeUpload $upload): string => VisibilityResolver::compositeKey(
                $upload->question_key,
                $upload->section_instance_key,
            ),
        )->first();

        if (! $group instanceof Collection || $group->isEmpty()) {
            return;
        }

        /** @var IntakeUpload $first */
        $first = $group->first();
        $composite = VisibilityResolver::compositeKey(
            $first->question_key,
            $first->section_instance_key,
        );

        if (in_array($composite, $this->assessmentUiReleased, true) && ! $force) {
            return;
        }
        $ids = $group->pluck('id')->map(static fn ($id): int => (int) $id)->values()->all();

        foreach ($ids as $uploadId) {
            $upload = IntakeUpload::query()->find($uploadId);
            if ($upload instanceof IntakeUpload && $upload->usability_verdict === null) {
                app(AssessPhotoUsability::class)->handle(
                    $upload,
                    correlationId: $this->correlationIdForUpload($upload),
                );
            }
        }
        $this->ensurePendingUploadsHaveUsabilityVerdict($ids);
        $this->redispatchPendingAssessments($composite, $ids);
        $this->beginAssessingFromPendingCreatedAt($composite, $ids);
        $this->queuedUnassessedRecovery = true;
    }

    /**
     * Reload/recover: seed the UI soft-timeout clock from the oldest pending created_at
     * so a long-pending photo soft-releases immediately instead of restarting at now().
     *
     * @param  list<int>  $uploadIds
     */
    private function beginAssessingFromPendingCreatedAt(string $composite, array $uploadIds): void
    {
        $oldest = IntakeUpload::query()
            ->whereIn('id', $uploadIds)
            ->orderBy('created_at')
            ->value('created_at');

        $this->uploadPhaseComposite = $composite;
        $this->uploadPhaseStartedAt = $oldest !== null
            ? Carbon::parse($oldest)->getTimestamp()
            : null;
        $this->setUploadPhase('assessing', PhotoCustomerStatus::LOOKING);
    }

    /**
     * @param  list<string>  $previousTaskKeys
     * @param  list<int>  $sourceUploadIds
     * @param  array{
     *     percent: int,
     *     answered_required: int,
     *     total_required: int,
     *     missing_required: list<array{question_key: string, section_instance_key: string|null, label: string|null}>,
     *     task_keys: list<string>
     * }  $progressAfter
     */
    private function setProgressExtraNoteFromNewTasks(
        array $previousTaskKeys,
        array $progressAfter,
        array $sourceUploadIds = [],
    ): void {
        $newLabels = app(ProgressCalculator::class)->newTaskLabels($previousTaskKeys, $progressAfter);

        if ($newLabels === []) {
            $this->clearProgressExtraNote();

            return;
        }

        $this->progressExtraNote = count($newLabels) === 1
            ? 'Na je foto hebben we nog één vraag: '.$newLabels[0]
            : 'Na je foto hebben we nog een paar vragen: '.implode('; ', $newLabels);
        $this->progressExtraNoteUploadIds = array_values(array_unique(array_map(
            static fn (int $id): int => $id,
            $sourceUploadIds,
        )));
    }

    /**
     * Eerlijke klanttekst bij timeout vs. overige fouten; altijd na report($e).
     */
    private function customerThrowableMessage(\Throwable $exception, string $context): string
    {
        $message = strtolower($exception->getMessage());
        $isTimeout = $exception instanceof ConnectionException
            || str_contains($message, 'timed out')
            || str_contains($message, 'timeout')
            || str_contains($message, 'max_execution_time');

        if ($context === 'assess') {
            return $isTimeout
                ? 'Beoordelen duurde te lang. Je foto is wel opgeslagen — tik op Opnieuw proberen.'
                : 'Beoordelen mislukt. Je foto is wel opgeslagen — tik op Opnieuw proberen.';
        }

        return $isTimeout
            ? 'Upload duurde te lang. Je eerdere antwoorden blijven bewaard — probeer het opnieuw.'
            : 'Upload mislukt. Je eerdere antwoorden blijven bewaard — probeer het opnieuw.';
    }

    /**
     * Upload each selected file independently so one failure does not block the rest (BL-021).
     * Request: opslaan + lokale usability + queue AI-job. Resultaat via pollPendingAssessments.
     *
     * @param  list<UploadedFile>  $files
     */
    private function uploadPhotosForComposite(string $composite, array $files): void
    {
        // Embed: eerste foto triggert request-prefill als die nog ontbreekt (BL-153).
        $this->maybeDispatchEmbedRequestPrefill();

        $this->finalizePendingWizardRemoval();
        // N3: keuzes op hetzelfde groepscherm eerst vastzetten vóór foto-refresh.
        $this->persistCurrentGroupNonPhotoFields();

        $maxKb = PhotoUploadLimits::validationMaxKilobytes();
        [$questionKey, $instanceKey] = $this->splitComposite($composite);
        $intake = $this->intake();

        // Alleen deze composite resetten; pending van andere vragen blijft staan.
        $this->clearProgressExtraNote();
        $this->clearPhotoFeedbackForComposite($composite);
        $this->clearPendingIdsFor($composite);
        // New upload always gets a fresh soft-timeout clock (even when switching composite).
        $this->assessmentUiReleased = array_values(array_filter(
            $this->assessmentUiReleased,
            static fn (string $key): bool => $key !== $composite,
        ));
        $this->uploadPhase = '';
        $this->uploadPhaseMessage = '';
        $this->uploadPhaseStartedAt = null;
        $this->uploadPhaseComposite = $composite;

        $stored = 0;
        $duplicateNotice = false;
        /** @var list<string> $errors */
        $errors = [];
        /** @var list<int> $storedUploadIds */
        $storedUploadIds = [];
        /** @var array<int, array<string, mixed>> $clientOriginals */
        $clientOriginals = is_array($this->photoClientOriginals[$composite] ?? null)
            ? $this->photoClientOriginals[$composite]
            : [];

        foreach ($files as $index => $file) {
            try {
                Validator::make(
                    ['photo' => $file],
                    ['photo' => ['required', 'file', 'max:'.$maxKb]],
                    [],
                    ['photo' => 'foto'],
                )->validate();

                $clientMeta = is_array($clientOriginals[$index] ?? null) ? $clientOriginals[$index] : [];
                $rawWidth = $clientMeta['width'] ?? null;
                $rawHeight = $clientMeta['height'] ?? null;
                $clientWidth = is_numeric($rawWidth) ? (int) $rawWidth : null;
                $clientHeight = is_numeric($rawHeight) ? (int) $rawHeight : null;

                $upload = app(StoreIntakeUpload::class)->handle(
                    $intake,
                    $questionKey,
                    $instanceKey,
                    $file,
                    clientOriginalWidth: $clientWidth,
                    clientOriginalHeight: $clientHeight,
                );

                if (! $upload->wasRecentlyCreated) {
                    $duplicateNotice = true;

                    if ($upload->usability_verdict === null
                        || ! app(PhotoAssessmentLifecycle::class)->isTerminal($upload)
                        || ($this->photoAnalysisProfileName($upload->question_key) !== null
                            && $upload->contentAssessment()?->needsReassessment())) {
                        $storedUploadIds[] = $upload->id;
                    }

                    continue;
                }

                $this->rememberStoredUpload($upload);
                $stored++;
                $storedUploadIds[] = $upload->id;

                // BL-025: invalidate request-cache after the upload changed intake state.
                $this->forgetIntakeDerivedCaches();
            } catch (ValidationException $e) {
                $errors[] = $e->errors()['photo'][0]
                    ?? $e->errors()['photoFiles.'.$composite][0]
                    ?? 'Upload mislukt. Probeer het opnieuw.';
            } catch (\Throwable $exception) {
                report($exception);
                $errors[] = $this->customerThrowableMessage($exception, 'upload');
            }
        }

        // Alleen deze foto-composite verversen — volledige hydrate wist niet-opgeslagen velden.
        $this->photoFiles[$composite] = [];
        unset($this->photoClientOriginals[$composite]);
        $this->refreshAnswerInForm($composite);
        $this->showMissing = false;
        $this->resetErrorBag('photoFiles.'.$composite);

        if ($errors !== []) {
            $this->addError('photoFiles.'.$composite, implode(' ', array_values(array_unique($errors))));
        }

        $storedUploadIds = array_values(array_unique($storedUploadIds));

        if ($storedUploadIds !== []) {
            // BL-143: heavy decode/resize/usability/AI runs in ProcessIntakePhotoVariantsJob
            // (ai-photo). The Livewire update only persisted source bytes.
            $this->setPendingIdsFor($composite, $storedUploadIds);
            $this->setUploadPhase('assessing', PhotoCustomerStatus::LOOKING);
            $this->forgetIntakeDerivedCaches();
            // UX: no top "Foto opgeslagen" banner while assessment is still running.
            $this->saveMessage = $duplicateNotice && $stored === 0
                ? 'Deze foto staat er al'
                : '';

            // Sync queue: resolve terminal variants in this request (quality hints / clear phase).
            $this->pollPendingAssessments();

            return;
        }

        if ($stored > 0) {
            // Variants/AI may already be terminal on sync queue; still clear cleanly.
            $this->clearUploadPhase();
            $this->forgetIntakeDerivedCaches();
            $this->saveMessage = $stored === 1 ? 'Foto opgeslagen' : $stored." foto's opgeslagen";
        } elseif ($duplicateNotice) {
            $this->clearUploadPhase();
            $this->saveMessage = 'Deze foto staat er al';
        } elseif ($errors !== []) {
            $this->setUploadPhase('failed', 'Uploaden mislukt. Je eerdere antwoorden blijven bewaard.');
            $this->saveMessage = '';
        } else {
            $this->clearUploadPhase();
            $this->saveMessage = '';
        }
    }

    private function applyPhotoDerivationResults(string $questionKey, ?string $instanceKey): void
    {
        $profileName = $this->photoAnalysisProfileName($questionKey);

        if ($profileName === null) {
            return;
        }

        if ($profileName === 'fusebox') {
            if ($instanceKey === null) {
                $this->applyFuseboxAssessment();
            }

            return;
        }

        $profile = PhotoDerivationProfile::find($profileName);

        if ($profile instanceof PhotoDerivationProfile) {
            // Snapshot vóór form-refresh: cached steps kennen nog de pre-derive skip-staat.
            $beforeSatisfied = $this->derivedStepSatisfactionSnapshot($profile, $instanceKey);
            $this->applyPhotoDerivation($instanceKey, $profile);
            $this->markCatchUpForUnsatisfiedDerivedSteps($beforeSatisfied, $instanceKey);
        }
    }

    private function deferPhotoDerivation(string $questionKey, ?string $instanceKey): void
    {
        foreach ($this->deferredPhotoDerivations as $entry) {
            if ($entry['question_key'] === $questionKey
                && $entry['instance_key'] === $instanceKey) {
                return;
            }
        }

        $this->deferredPhotoDerivations[] = [
            'question_key' => $questionKey,
            'instance_key' => $instanceKey,
        ];
    }

    private function flushDeferredPhotoDerivationsForCurrentStep(): void
    {
        if ($this->deferredPhotoDerivations === []) {
            return;
        }

        $remaining = [];

        foreach ($this->deferredPhotoDerivations as $entry) {
            $composite = VisibilityResolver::compositeKey(
                $entry['question_key'],
                $entry['instance_key'],
            );

            if ($this->photoCompositeIsOnCurrentStep($composite)) {
                $this->applyPhotoDerivationResults(
                    $entry['question_key'],
                    $entry['instance_key'],
                );
            } else {
                $remaining[] = $entry;
            }
        }

        $this->deferredPhotoDerivations = $remaining;
    }

    private function photoCompositeIsOnCurrentStep(string $composite): bool
    {
        return in_array($composite, $this->photoCompositesForStep($this->currentStep()), true);
    }

    /**
     * @param  array{
     *     key?: string,
     *     section_key?: string,
     *     section_instance_key?: string|null,
     *     question_key?: string,
     *     kind?: string,
     *     group_question_keys?: list<string>
     * }|null  $step
     * @return list<string>
     */
    private function photoCompositesForStep(?array $step): array
    {
        if ($step === null) {
            return [];
        }

        $instanceKey = $step['section_instance_key'] ?? null;
        $composites = [];
        $kind = $step['kind'] ?? 'question';

        if ($kind === 'question_group') {
            foreach ($step['group_question_keys'] ?? [] as $groupKey) {
                $groupQuestion = app(IntakeStepBuilder::class)->questionForStep(
                    $this->version(),
                    (string) ($step['section_key'] ?? ''),
                    $groupKey,
                );
                if ($groupQuestion instanceof IntakeQuestion && $groupQuestion->type === QuestionType::Photo) {
                    $composites[] = VisibilityResolver::compositeKey($groupQuestion->key, $instanceKey);
                }
            }

            return array_values(array_unique($composites));
        }

        $photoQuestion = $this->photoQuestionForStep($step);
        if ($photoQuestion instanceof IntakeQuestion) {
            $composites[] = VisibilityResolver::compositeKey($photoQuestion->key, $instanceKey);
        }

        return $composites;
    }

    private function photoRetakeHint(PhotoUsabilityVerdict $verdict, string $questionKey): ?string
    {
        $qualityHint = $verdict->customerHint();

        if ($qualityHint === null) {
            return null;
        }

        foreach ($this->version()->sections as $section) {
            foreach ($section->questions as $question) {
                if ($question->key !== $questionKey) {
                    continue;
                }

                $instruction = trim((string) $question->photo_instructions);

                if ($instruction === '') {
                    return $qualityHint;
                }

                return $qualityHint.' Zorg dat dit opnieuw duidelijk in beeld staat: '
                    .rtrim($instruction, '.').'.';
            }
        }

        return $qualityHint;
    }

    /** @param Collection<int, IntakeUpload> $uploads */
    private function persistentIntakePhotoHint(
        Intake $intake,
        IntakeQuestion $question,
        Collection $uploads,
    ): ?string {
        $hints = [];

        foreach ($uploads as $upload) {
            $verdict = $upload->feedbackUsabilityVerdict();

            if ($verdict instanceof PhotoUsabilityVerdict) {
                $hint = $this->photoRetakeHint($verdict, $question->key);

                if ($hint !== null) {
                    $hints[] = $hint;
                }
            }
        }

        // Mismatch-/retake-tekst alleen uit opgeslagen content_assessment (één bron).
        foreach ($uploads as $upload) {
            $assessment = $upload->contentAssessment();

            if ($assessment !== null
                && $assessment->status() !== PhotoContentAssessment::STATUS_OK
                && ($msg = $assessment->customerMessage()) !== null) {
                $hints[] = $msg;
            }
        }

        return $hints === [] ? null : implode(' ', array_values(array_unique($hints)));
    }

    /**
     * Runs whatever photo-analysis profile the question opted into via `meta.photo_analysis`.
     * The fusebox keeps its dedicated action — it derives phase alongside the free-group answer,
     * which does not fit the generic single-shape profile.
     * Customer-facing mismatch/retake text comes only from stored content_assessment.
     */
    private function runPhotoDerivation(string $questionKey, ?string $instanceKey): void
    {
        $profileName = $this->photoAnalysisProfileName($questionKey);

        if ($profileName === null) {
            return;
        }

        $correlationId = $this->latestUploadCorrelationId($questionKey, $instanceKey);

        if ($profileName === 'fusebox') {
            if ($instanceKey === null) {
                app(AssessFuseboxPhotos::class)->handle($this->intake(), correlationId: $correlationId);
                $this->applyFuseboxAssessment();
            }

            return;
        }

        $profile = PhotoDerivationProfile::find($profileName);

        if (! $profile instanceof PhotoDerivationProfile) {
            return;
        }

        $beforeSatisfied = $this->derivedStepSatisfactionSnapshot($profile, $instanceKey);
        app(DerivePhotoAnswers::class)->handle(
            $this->intake(),
            $questionKey,
            $instanceKey,
            $profile,
            correlationId: $correlationId,
        );
        $this->applyPhotoDerivation($instanceKey, $profile);
        $this->markCatchUpForUnsatisfiedDerivedSteps($beforeSatisfied, $instanceKey);
    }

    private function invalidatePhotoDerivation(string $questionKey, ?string $instanceKey): void
    {
        $profileName = $this->photoAnalysisProfileName($questionKey);

        if ($profileName === null) {
            return;
        }

        if ($profileName === 'fusebox') {
            if ($instanceKey === null) {
                app(AssessFuseboxPhotos::class)->invalidateDerivedState($this->intake());
            }

            return;
        }

        $profile = PhotoDerivationProfile::find($profileName);

        if ($profile instanceof PhotoDerivationProfile) {
            $beforeSatisfied = $this->derivedStepSatisfactionSnapshot($profile, $instanceKey);
            app(DerivePhotoAnswers::class)->invalidateDerivedState(
                $this->intake(),
                $questionKey,
                $instanceKey,
                $profile,
            );
            $this->markCatchUpForUnsatisfiedDerivedSteps($beforeSatisfied, $instanceKey);
        }
    }

    /**
     * Job-derive is al klaar; flag catch-up t.o.v. cached pre-derive step-staat.
     */
    private function markCatchUpAfterBackgroundDerive(string $questionKey, ?string $instanceKey): void
    {
        $profileName = $this->photoAnalysisProfileName($questionKey);
        if ($profileName === null || $profileName === 'fusebox') {
            return;
        }

        $profile = PhotoDerivationProfile::find($profileName);
        if (! $profile instanceof PhotoDerivationProfile) {
            return;
        }

        $beforeSatisfied = $this->derivedStepSatisfactionSnapshot($profile, $instanceKey);
        $this->markCatchUpForUnsatisfiedDerivedSteps($beforeSatisfied, $instanceKey);
    }

    /**
     * Per profielvraag: true = stap ontbrak (prefill-skip) of was verplicht voldaan.
     *
     * @return array<string, bool>
     */
    private function derivedStepSatisfactionSnapshot(PhotoDerivationProfile $profile, ?string $instanceKey): array
    {
        $steps = $this->steps();
        $snapshot = [];

        foreach ($profile->questionKeys() as $derivedKey) {
            $step = null;
            foreach ($steps as $candidate) {
                if ($candidate['question_key'] === $derivedKey
                    && ($candidate['section_instance_key'] ?? null) === $instanceKey) {
                    $step = $candidate;
                    break;
                }
            }

            // Afwezig (stil overgeslagen) of aanwezig én voldaan → voorheen “ok”.
            $snapshot[$derivedKey] = $step === null || $this->stepRequiredSatisfied($step);
        }

        return $snapshot;
    }

    /**
     * N30: flag catch-up wanneer een afgeleide vraag ná derive/invalidate weer open+zichtbaar
     * is vóór de cursor — ook als de DB-rij blijft bestaan (bijv. AI-`unknown` overwrite).
     *
     * @param  array<string, bool>  $beforeSatisfied  question_key => was skippable/satisfied
     */
    private function markCatchUpForUnsatisfiedDerivedSteps(array $beforeSatisfied, ?string $instanceKey): void
    {
        if ($beforeSatisfied === []) {
            return;
        }

        $this->forgetIntakeDerivedCaches();
        $steps = $this->steps();
        $currentKey = $this->displayedStepKey($steps) ?? $this->activeStepKey;
        $currentIdx = $currentKey !== ''
            ? app(IntakeStepBuilder::class)->indexForStepKey($steps, $currentKey)
            : null;

        foreach ($beforeSatisfied as $derivedKey => $wasOk) {
            if (! $wasOk) {
                continue;
            }

            $derivedStepIndex = null;
            $step = null;
            foreach ($steps as $idx => $candidate) {
                if ($candidate['question_key'] === $derivedKey
                    && ($candidate['section_instance_key'] ?? null) === $instanceKey) {
                    $derivedStepIndex = $idx;
                    $step = $candidate;
                    break;
                }
            }

            if ($step === null || $derivedStepIndex === null) {
                continue;
            }
            if ($currentIdx !== null && $derivedStepIndex >= $currentIdx) {
                continue;
            }
            if ($this->stepRequiredSatisfied($step)) {
                continue;
            }

            $this->catchUpQuestionKeys[$derivedKey] = true;
        }
    }

    private function photoAnalysisProfileName(string $questionKey): ?string
    {
        foreach ($this->version()->sections as $section) {
            foreach ($section->questions as $question) {
                if ($question->key !== $questionKey) {
                    continue;
                }

                $profileName = $question->meta['photo_analysis'] ?? null;

                return is_string($profileName) && $profileName !== '' ? $profileName : null;
            }
        }

        return null;
    }

    private function applyPhotoDerivation(
        ?string $instanceKey,
        PhotoDerivationProfile $profile,
    ): void {
        // N3: klantkeuze op groepscherm behouden vóór refresh van afgeleide velden.
        $this->persistCurrentGroupNonPhotoFields();

        foreach ($profile->questionKeys() as $questionKey) {
            $composite = VisibilityResolver::compositeKey($questionKey, $instanceKey);
            $this->refreshAnswerInForm($composite);

            $answer = $this->intake()->answers()
                ->where('question_key', $questionKey)
                ->when(
                    $instanceKey === null,
                    static fn ($query) => $query->whereNull('section_instance_key'),
                    static fn ($query) => $query->where('section_instance_key', $instanceKey),
                )
                ->first();

            if (PrefillSources::isPhotoSuggestion($answer?->prefill_source)) {
                $this->prefillNotice[$composite] = 'We hebben dit uit je foto gehaald — klopt het?';
            } else {
                unset($this->prefillNotice[$composite]);
            }
        }
    }

    private function applyFuseboxAssessment(): void
    {
        foreach (['free_group_known', 'fusebox_clarity'] as $questionKey) {
            $composite = VisibilityResolver::compositeKey($questionKey, null);
            $this->refreshAnswerInForm($composite);
            unset($this->prefillNotice[$composite]);
        }
    }

    /**
     * Soft continue: customer accepts a non-good photo.
     * Marks the upload(s); shows brief feedback, then advances (installer attention via CompletenessChecker).
     */
    public function acceptPhotoMismatch(): void
    {
        if ($this->completed) {
            return;
        }

        $step = $this->currentStep();
        if ($step === null) {
            return;
        }

        $question = $this->photoQuestionForStep($step);
        if (! $question instanceof IntakeQuestion) {
            return;
        }

        $intake = $this->intake();
        $intake->loadMissing('uploads');

        $uploads = $intake->uploads->filter(static function (IntakeUpload $upload) use ($step, $question): bool {
            if ($upload->question_key !== $question->key) {
                return false;
            }

            return $step['section_instance_key'] === null
                ? $upload->section_instance_key === null
                : $upload->section_instance_key === $step['section_instance_key'];
        });

        $acceptedAny = PhotoOverridePolicy::acceptOverrides($uploads) > 0;

        if (! $acceptedAny) {
            return;
        }

        // Afgekeurde ruimtefoto + Toch doorgaan: geen verplichte extra wand/deur-foto (BL-157).
        if ($question->key === 'room_photos') {
            $this->clearForcedExtraRoomOverview($step['section_instance_key']);
        }

        // Afgekeurde meterkastfoto + Toch doorgaan: geen verplichte extra meterkastfoto (BL-158).
        if ($question->key === 'fusebox_photo') {
            $this->clearForcedExtraFuseboxPhoto();
        }

        $composite = VisibilityResolver::compositeKey($question->key, $step['section_instance_key']);
        $this->clearPhotoFeedbackForComposite($composite);
        $this->forgetIntakeDerivedCaches();
        $this->showMissing = false;
        $this->saveMessage = PhotoOverridePolicy::OVERRIDE_ACCEPTED_FLASH;
        $this->photoOverrideAdvancePending = true;

        if ($this->returnFromPhotoFixIfNeeded()) {
            $this->photoOverrideAdvancePending = false;

            return;
        }

        // Kort feedbackmoment (tegel + banner), daarna door. Livewire-tests: advanceAfterPhotoOverride.
        $this->js('setTimeout(() => $wire.advanceAfterPhotoOverride(), 1200)');
    }

    /**
     * Na Toch doorgaan op een afgekeurde ruimtefoto: zet needs_photo terug naar
     * complete zodat indoor_unit_position_photo verdwijnt (BL-157).
     */
    private function clearForcedExtraRoomOverview(?string $sectionInstanceKey): void
    {
        $query = IntakeAnswer::query()
            ->where('intake_id', $this->intakeId)
            ->where('question_key', 'room_extra_overview_needed');

        if ($sectionInstanceKey === null) {
            $query->whereNull('section_instance_key');
        } else {
            $query->where('section_instance_key', $sectionInstanceKey);
        }

        $answer = $query->first();
        if (! $answer instanceof IntakeAnswer) {
            return;
        }

        $value = is_array($answer->value) ? ($answer->value['value'] ?? null) : null;
        if ($value !== 'needs_photo') {
            return;
        }

        app(SaveIntakeAnswer::class)->handle(
            $this->intake(),
            'room_extra_overview_needed',
            $sectionInstanceKey,
            ['value' => 'complete'],
            PrefillSources::AI_PHOTO,
        );

        // liveAnswers() wint van de DB: zonder form-refresh blijft needs_photo
        // de extra wand/deur-stap forceren.
        $composite = VisibilityResolver::compositeKey('room_extra_overview_needed', $sectionInstanceKey);
        $this->form[$composite] = ['value' => 'complete'];
        unset($this->dirtyFormComposites[$composite]);
    }

    /**
     * Na Toch doorgaan op een afgekeurde meterkastfoto: zet fusebox_clarity op
     * clear zodat fusebox_photo_extra verdwijnt (BL-158/BL-161, spiegel van BL-157).
     * Altijd upsert — ook als clarity nog ontbrak (late AI) of al clear stond.
     */
    private function clearForcedExtraFuseboxPhoto(): void
    {
        app(SaveIntakeAnswer::class)->handle(
            $this->intake(),
            'fusebox_clarity',
            null,
            ['value' => 'clear'],
            PrefillSources::AI_PHOTO,
        );

        $composite = VisibilityResolver::compositeKey('fusebox_clarity', null);
        $this->form[$composite] = ['value' => 'clear'];
        unset($this->dirtyFormComposites[$composite]);
    }

    /**
     * Auto-advance na “Toch doorgaan”-feedback (of direct vanuit Pest).
     */
    public function advanceAfterPhotoOverride(): void
    {
        if ($this->completed || ! $this->photoOverrideAdvancePending) {
            return;
        }

        $this->photoOverrideAdvancePending = false;

        if ($this->returnFromPhotoFixIfNeeded()) {
            return;
        }

        $this->next();
    }

    /**
     * Echte vervanging: verwijder uploads die een override nodig hebben en open de file picker.
     */
    public function replaceMismatchedPhoto(): void
    {
        if ($this->completed) {
            return;
        }

        $step = $this->currentStep();
        if ($step === null) {
            return;
        }

        $question = $this->photoQuestionForStep($step);
        if (! $question instanceof IntakeQuestion) {
            return;
        }

        $intake = $this->intake();
        $intake->loadMissing('uploads');

        $removed = false;

        foreach ($intake->uploads as $upload) {
            if ($upload->question_key !== $question->key) {
                continue;
            }

            if ($step['section_instance_key'] === null
                ? $upload->section_instance_key !== null
                : $upload->section_instance_key !== $step['section_instance_key']) {
                continue;
            }

            if (! PhotoOverridePolicy::needsOverride($upload)) {
                continue;
            }

            app(DeleteIntakeUpload::class)->handle($intake, $upload);
            $removed = true;
        }

        if (! $removed) {
            return;
        }

        $this->invalidatePhotoDerivation($question->key, $step['section_instance_key']);
        $this->runPhotoDerivation($question->key, $step['section_instance_key']);
        $this->forgetIntakeDerivedCaches();

        $composite = VisibilityResolver::compositeKey($question->key, $step['section_instance_key']);
        $this->clearPhotoFeedbackForComposite($composite);
        $this->clearProgressExtraNote();
        $this->refreshAnswerInForm($composite);
        $this->showMissing = false;
        $this->saveMessage = '';

        $inputId = 'photo-input-'.str_replace(['.', ' '], '-', $composite);
        $this->js('document.getElementById('.json_encode($inputId).')?.click()');
    }

    /**
     * Vervang één probleemfoto (per-thumbnail knop) en open de file picker.
     */
    public function replaceSinglePhoto(int $uploadId): void
    {
        if ($this->completed) {
            return;
        }

        $upload = IntakeUpload::query()->find($uploadId);
        if (! $upload instanceof IntakeUpload || $upload->intake_id !== $this->intake()->id) {
            return;
        }

        if (! PhotoOverridePolicy::needsOverride($upload)) {
            return;
        }

        $questionKey = $upload->question_key;
        $instanceKey = $upload->section_instance_key;

        $this->finalizePendingWizardRemoval();
        app(DeleteIntakeUpload::class)->handle($this->intake(), $upload);

        $this->invalidatePhotoDerivation($questionKey, $instanceKey);
        $this->runPhotoDerivation($questionKey, $instanceKey);
        $this->forgetIntakeDerivedCaches();

        $composite = VisibilityResolver::compositeKey($questionKey, $instanceKey);
        $this->clearPhotoFeedbackForComposite($composite);
        $this->clearProgressExtraNote();
        $this->refreshAnswerInForm($composite);
        $this->showMissing = false;
        $this->saveMessage = '';

        $inputId = 'photo-input-'.str_replace(['.', ' '], '-', $composite);
        $this->js('document.getElementById('.json_encode($inputId).')?.click()');
    }

    /**
     * Vervang één follow-up probleemfoto en open de file picker.
     */
    public function replaceFollowUpSinglePhoto(int $itemId, int $uploadId): void
    {
        if ($this->completed || ! $this->followUpMode) {
            return;
        }

        $item = $this->followUpItem($itemId);
        if ($item->type !== FollowUpItemType::Photo) {
            return;
        }

        $upload = $item->uploads->firstWhere('id', $uploadId);
        if (! $upload instanceof IntakeUpload) {
            return;
        }

        if (! PhotoOverridePolicy::needsOverride($upload)) {
            return;
        }

        app(DeleteFollowUpUpload::class)->handle($this->intake(), $item, $upload);

        $this->resetErrorBag('follow_up');
        $this->forgetIntakeDerivedCaches();
        $this->saveMessage = '';

        $inputId = 'follow-up-photo-input-'.$item->id;
        $this->js('document.getElementById('.json_encode($inputId).')?.click()');
    }

    /**
     * Foto-vraag van de huidige stap — ook binnen question_group (group_question_keys).
     *
     * @param  array{
     *     kind?: string,
     *     section_key: string,
     *     question_key: string,
     *     group_question_keys?: list<string>
     * }  $step
     */
    private function photoQuestionForStep(array $step): ?IntakeQuestion
    {
        $version = $this->version();

        if (($step['kind'] ?? 'question') === 'question_group') {
            foreach ($step['group_question_keys'] ?? [] as $groupKey) {
                $groupQuestion = app(IntakeStepBuilder::class)->questionForStep(
                    $version,
                    $step['section_key'],
                    $groupKey,
                );
                if ($groupQuestion instanceof IntakeQuestion && $groupQuestion->type === QuestionType::Photo) {
                    return $groupQuestion;
                }
            }

            return null;
        }

        $question = app(IntakeStepBuilder::class)->questionForStep(
            $version,
            $step['section_key'],
            $step['question_key'],
        );

        return $question instanceof IntakeQuestion && $question->type === QuestionType::Photo
            ? $question
            : null;
    }

    /**
     * @return array<string, Collection<int, IntakeUpload>>
     */
    private function uploadsForStep(?string $sectionInstanceKey): array
    {
        $intake = $this->intake();
        $intake->loadMissing('uploads');

        $grouped = [];

        foreach ($intake->uploads as $upload) {
            if ($upload->section_instance_key !== $sectionInstanceKey) {
                continue;
            }

            $grouped[$upload->question_key][] = $upload;
        }

        $result = [];

        foreach ($grouped as $questionKey => $items) {
            $result[$questionKey] = collect($items)->sortBy('sort_order')->values();
        }

        return $result;
    }

    public function saveCurrentStep(): void
    {
        if ($this->completed) {
            return;
        }

        $this->saveStep($this->currentStep());
    }

    /**
     * @param  array{
     *     key?: string,
     *     section_key: string,
     *     section_instance_key: string|null,
     *     question_key: string,
     *     kind?: 'question'|'known_summary'|'question_group'|'closing_wishes',
     *     group_question_keys?: list<string>,
     *     bundle_question_keys?: list<string>,
     *     sticky_photo_composite?: string|null,
     *     shared_scope?: bool,
     *     shared_target_instances?: list<string>,
     *     share_differs_label?: string,
     *     companion_question_keys?: list<string>,
     *     wish_prompts?: list<string>,
     *     dictation_hint?: bool,
     *     review_page?: bool
     * }|null  $step
     */
    private function saveStep(?array $step): void
    {
        if ($step === null || ($step['kind'] ?? 'question') === 'known_summary') {
            return;
        }

        if (($step['kind'] ?? 'question') === 'closing_wishes') {
            $this->persistDefaultBrandPreferenceIfNeeded();
            $keys = $step['bundle_question_keys'] ?? IntakeStepBuilder::CLOSING_WISH_KEYS;
            foreach ($keys as $questionKey) {
                $composite = VisibilityResolver::compositeKey($questionKey, null);
                if (! isset($this->form[$composite]) || ! is_array($this->form[$composite])) {
                    continue;
                }
                $this->persistComposite($composite);
            }
            $this->saveMessage = 'Opgeslagen';

            return;
        }

        if (($step['kind'] ?? 'question') === 'question_group') {
            $reader = app(AnswerValueReader::class);
            foreach ($step['group_question_keys'] ?? [] as $groupKey) {
                $groupQuestion = app(IntakeStepBuilder::class)->questionForStep(
                    $this->version(),
                    $step['section_key'],
                    $groupKey,
                );
                if (! $groupQuestion instanceof IntakeQuestion || $groupQuestion->type === QuestionType::Photo) {
                    continue;
                }
                $composite = VisibilityResolver::compositeKey($groupQuestion->key, $step['section_instance_key']);
                $payload = is_array($this->form[$composite] ?? null) ? $this->form[$composite] : [];
                // Leeg form niet opnieuw opslaan: voorkomt (1) wissen van een eerdere klantkeuze
                // bij foto-poll/Livewire-race en (2) herintroduceren van een AI-afleiding als
                // klantantwoord nadat invalidatePhotoDerivation de rij al verwijderde.
                if (! $reader->isFilled($payload, $groupQuestion->type)) {
                    continue;
                }
                $this->persistComposite($composite);
            }
            $this->saveMessage = 'Opgeslagen';

            return;
        }

        $question = app(IntakeStepBuilder::class)->questionForStep(
            $this->version(),
            $step['section_key'],
            $step['question_key'],
        );

        if (! $question instanceof IntakeQuestion || $question->type === QuestionType::Photo) {
            return;
        }

        $composite = VisibilityResolver::compositeKey($question->key, $step['section_instance_key']);
        $this->persistComposite($composite);
        $this->saveMessage = 'Opgeslagen';
    }

    /**
     * Toon het m²-veld op het matenscherm (alleen oppervlak, zonder L×B).
     */
    public function revealAreaOnlyField(): void
    {
        $this->showAreaOnlyField = true;
    }

    /**
     * Gedeelde ruimtevraag: klant kiest “Verschilt per ruimte” → per-ruimte-stappen.
     */
    public function chooseSharedDiffers(): void
    {
        if ($this->completed) {
            return;
        }

        $step = $this->currentStep();
        if ($step === null || ($step['shared_scope'] ?? false) !== true) {
            return;
        }

        $questionKey = $step['question_key'];
        if ($questionKey === '') {
            return;
        }

        $targets = [];
        foreach ($step['shared_target_instances'] ?? [] as $target) {
            if ($target !== '') {
                $targets[] = $target;
            }
        }

        $composite = VisibilityResolver::compositeKey($questionKey, SharedRoomAnswers::SCOPE_INSTANCE);
        $this->form[$composite] = array_merge($this->form[$composite] ?? [], [
            'value' => SharedRoomAnswers::DIFFERS_VALUE,
        ]);
        $this->dirtyFormComposites[$composite] = true;
        $this->persistComposite($composite);
        $this->persistSharedDiffersMarker($questionKey);
        $this->showMissing = false;
        $this->completionMissing = [];
        $this->confirmSaveAfterAdvance = true;

        // Cache invalideren en landen op de eerste per-kamer-stap van deze vraag.
        $this->resolvedSteps = null;
        $this->resolvedStepsFormSignature = null;
        $steps = $this->steps();
        if ($this->landOnFirstPerRoomStep($steps, $questionKey)) {
            return;
        }

        // Per-kamer-stappen ontbreken (sticky/visibility): forceer ze zichtbaar.
        foreach ($targets as $roomInstance) {
            $roomComposite = VisibilityResolver::compositeKey($questionKey, $roomInstance);
            if (! in_array($roomComposite, $this->forceShowKnown, true)) {
                $this->forceShowKnown[] = $roomComposite;
            }
        }
        $this->resolvedSteps = null;
        $this->resolvedStepsFormSignature = null;
        $steps = $this->steps();
        if ($this->landOnFirstPerRoomStep($steps, $questionKey)) {
            return;
        }

        // Laatste vangnet: niet via next() met stale knownStepKeys (slaat nieuwe stappen over).
        $this->knownStepKeys = array_map(
            static fn (array $row): string => $row['key'],
            $steps,
        );
        $this->realignToActiveStep();
    }

    /**
     * Optionele vraag overslaan (foto of short_text met allow_skip), zonder verplichte inhoud.
     */
    public function skipOptionalPhoto(): void
    {
        if ($this->completed) {
            return;
        }

        $this->finalizePendingWizardRemoval();

        $step = $this->currentStep();
        if ($step === null || ($step['kind'] ?? 'question') === 'known_summary') {
            return;
        }

        $question = app(IntakeStepBuilder::class)->questionForStep(
            $this->version(),
            $step['section_key'],
            $step['question_key'],
        );

        if (! $question instanceof IntakeQuestion) {
            return;
        }

        $allowSkip = ($question->meta['allow_skip'] ?? false) === true
            || ($step['kind'] ?? 'question') === 'question_group';
        if (! $allowSkip && $step['is_required']) {
            return;
        }

        if (($step['kind'] ?? 'question') === 'question_group') {
            $this->showAreaOnlyField = false;
            $this->showMissing = false;
            $this->completionMissing = [];
            $this->next();

            return;
        }

        if ($question->type === QuestionType::Photo) {
            // Optioneel: Volgende zonder foto; geen antwoord forceren.
            $this->showMissing = false;
            $this->completionMissing = [];
            $this->next();

            return;
        }

        if ($question->type === QuestionType::ShortText && $allowSkip) {
            $skipValue = $question->meta['skip_value'] ?? 'Laat installateur kiezen';
            if (! is_string($skipValue) || trim($skipValue) === '') {
                $skipValue = 'Laat installateur kiezen';
            }
            $composite = VisibilityResolver::compositeKey($question->key, $step['section_instance_key'] ?? null);
            $this->form[$composite] = array_merge($this->form[$composite] ?? [], [
                'text' => $skipValue,
            ]);
            $this->persistComposite($composite);
            $this->showMissing = false;
            $this->completionMissing = [];
            $this->saveMessage = 'Opgeslagen';
            $this->next();
        }
    }

    /**
     * Merkvoorkeur UX: radio “geen voorkeur” / “ik heb een voorkeur” + één select.
     * Opslag blijft multi_choice `values` (compatibel met bestaande antwoorden).
     */
    public function setBrandPreferenceMode(string $mode): void
    {
        if ($this->completed) {
            return;
        }

        $this->ensureAnswerShapeForKey('brand_preference', null);
        if ($mode === 'prefer') {
            $this->brandPreferenceChoice = 'prefer';
            $current = is_array($this->form['brand_preference']['values'] ?? null)
                ? $this->form['brand_preference']['values']
                : [];
            $specific = array_values(array_filter(
                $current,
                static fn (mixed $value): bool => is_string($value) && $value !== '' && $value !== 'no_preference',
            ));
            $this->form['brand_preference']['values'] = $specific;
            if ($specific !== []) {
                $this->persistComposite('brand_preference');
            }
        } else {
            $this->brandPreferenceChoice = 'none';
            $this->form['brand_preference']['values'] = ['no_preference'];
            $this->persistComposite('brand_preference');
        }
        $this->saveMessage = 'Opgeslagen';
    }

    public function setBrandPreferenceBrand(string $brand): void
    {
        if ($this->completed || $brand === '' || $brand === 'no_preference') {
            return;
        }

        $this->brandPreferenceChoice = 'prefer';
        $this->ensureAnswerShapeForKey('brand_preference', null);
        $this->form['brand_preference']['values'] = [$brand];
        $this->persistComposite('brand_preference');
        $this->saveMessage = 'Opgeslagen';
    }

    private function ensureDefaultBrandPreference(): void
    {
        $this->ensureAnswerShapeForKey('brand_preference', null);
        $values = $this->form['brand_preference']['values'] ?? null;
        $specific = is_array($values)
            ? array_values(array_filter(
                $values,
                static fn (mixed $value): bool => is_string($value) && $value !== '' && $value !== 'no_preference',
            ))
            : [];

        // Alleen UI-keuze syncen; lege `values` blijven [] tot de klant kiest of afrondt
        // (anders bindt multi_choice verkeerd én faalt de lege-array-invariant).
        if ($this->brandPreferenceChoice === 'auto') {
            $this->brandPreferenceChoice = $specific !== [] ? 'prefer' : 'none';
        }
    }

    /**
     * Bij opslaan van closing_wishes: lege merkvoorkeur → no_preference (radio-default).
     */
    private function persistDefaultBrandPreferenceIfNeeded(): void
    {
        $this->ensureAnswerShapeForKey('brand_preference', null);
        $values = $this->form['brand_preference']['values'] ?? null;
        $specific = is_array($values)
            ? array_values(array_filter(
                $values,
                static fn (mixed $value): bool => is_string($value) && $value !== '' && $value !== 'no_preference',
            ))
            : [];

        if ($this->brandPreferenceChoice !== 'prefer' && $specific === []) {
            $this->brandPreferenceChoice = 'none';
            $this->form['brand_preference']['values'] = ['no_preference'];
        }
    }

    private function ensureAnswerShapeForKey(string $questionKey, ?string $sectionInstanceKey): void
    {
        foreach ($this->version()->sections as $section) {
            foreach ($section->questions as $question) {
                if ($question->key === $questionKey) {
                    $this->ensureAnswerShape($question, $sectionInstanceKey);

                    return;
                }
            }
        }
    }

    /**
     * Laat een eerder overgeslagen bekend veld opnieuw als klantvraag zien (wijzigen).
     * Bron blijft staan tot de opgeslagen waarde echt verandert.
     */
    public function editKnownAnswer(string $questionKey, ?string $sectionInstanceKey = null): void
    {
        if ($this->completed || $questionKey === '' || $questionKey === '_known_summary') {
            return;
        }

        $question = null;
        foreach ($this->version()->sections as $section) {
            foreach ($section->questions as $candidate) {
                if ($candidate->key === $questionKey) {
                    $question = $candidate;
                    break 2;
                }
            }
        }

        if (! $question instanceof IntakeQuestion || ! KnownSummaryCatalog::allows($question)) {
            return;
        }

        $answer = $this->intake()->answers()
            ->where('question_key', $questionKey)
            ->when(
                $sectionInstanceKey === null,
                static fn ($query) => $query->whereNull('section_instance_key'),
                static fn ($query) => $query->where('section_instance_key', $sectionInstanceKey),
            )
            ->first();

        if ($answer === null || ! KnownSummaryCatalog::allowsSource($answer->prefill_source)) {
            return;
        }

        $composite = VisibilityResolver::compositeKey($questionKey, $sectionInstanceKey);
        if (! in_array($composite, $this->forceShowKnown, true)) {
            $this->forceShowKnown[] = $composite;
        }
        $this->pendingKnownEdits[$composite] = [
            'prefill_source' => (string) $answer->prefill_source,
            'value' => is_array($answer->value) ? $answer->value : null,
        ];
        // Oppervlak zit in de L×B-groep (#176); toon het m²-veld met bekende waarde.
        if ($questionKey === 'room_area_m2') {
            $this->showAreaOnlyField = true;
        }
        $this->forgetIntakeDerivedCaches();

        $steps = $this->steps();
        $index = app(IntakeStepBuilder::class)->indexForCursor(
            $steps,
            null,
            $questionKey,
            $sectionInstanceKey,
        );
        $this->stepIndex = $index;
        $this->syncActiveStepKey($steps);
        // Persist the known-summary cursor, not the session-only forced-edit step.
        // Refresh then resumes on "Dit hebben we al uit je aanvraag" instead of a
        // hidden floor/room step that indexForCursor would map to section start.
        $this->intake()->update([
            'current_section_key' => 'request',
            'current_question_key' => '_known_summary',
            'current_section_instance_key' => null,
        ]);
        $this->hydrateFormFromAnswers();
        $this->saveMessage = '';
    }

    public function complete(): void
    {
        if ($this->completed) {
            return;
        }

        $this->finalizePendingWizardRemoval();
        $this->saveCurrentStep();

        if (! $this->currentStepRequiredSatisfied()) {
            $this->showMissing = true;
            $this->saveMessage = '';

            return;
        }

        $intake = $this->intake();

        $version = $this->version();
        $check = app(CompletenessChecker::class)->check($intake, $version);

        if (! $check['is_complete']) {
            $this->completionMissing = $this->enrichCompletionMissing($check['missing']);
            $this->showMissing = true;
            $this->saveMessage = '';

            return;
        }

        try {
            app(CompleteIntake::class)->handle($intake);
            $this->forgetIntakeDerivedCaches();
            $this->completed = true;
            $this->completionMissing = [];
            $this->showMissing = false;
            $this->saveMessage = '';
        } catch (ValidationException $e) {
            $this->addError('completeness', $e->errors()['completeness'][0] ?? 'Afronden mislukt.');
        }
    }

    public function next(?string $expectedStepKey = null): void
    {
        if ($this->completed) {
            return;
        }

        // Stale Volgende: choice already auto-advanced; ignore the queued click for the old step.
        if ($expectedStepKey !== null && $expectedStepKey !== $this->displayedStepKey($this->steps())) {
            return;
        }

        if ($this->waitingForPrefill) {
            return;
        }

        $this->finalizePendingWizardRemoval();
        $this->clearProgressExtraNote();

        $knownBeforeSave = $this->knownStepKeys;
        $stepsBeforeSave = $this->steps();
        $currentKey = $this->displayedStepKey($stepsBeforeSave);
        $currentStep = null;
        if (is_string($currentKey) && $currentKey !== '') {
            $beforeIndex = app(IntakeStepBuilder::class)->indexForStepKey($stepsBeforeSave, $currentKey);
            $currentStep = $beforeIndex === null ? null : $stepsBeforeSave[$beforeIndex];
        }
        $leavingForcedEdit = $currentStep !== null
            && ($currentStep['kind'] ?? 'question') !== 'known_summary'
            && $this->forcedKnownCompositesOnStep($currentStep) !== [];

        // Eerst opslaan (zodat request_reason in de DB staat), dán verplicht valideren —
        // pas daarna embed-prefill/wacht. Leeg verplicht veld mag nooit door (BL-169).
        if ($currentStep !== null) {
            $this->saveStep($currentStep);
        }

        // Recompute after save; keep navigating by the key we showed, not a shifted index.
        $steps = $this->steps();
        $currentIndex = is_string($currentKey)
            ? app(IntakeStepBuilder::class)->indexForStepKey($steps, $currentKey)
            : null;

        if ($currentIndex === null && is_string($currentKey) && $currentKey !== '') {
            // Via Afronden-melding: na beantwoorden van de ontbrekende stap (die
            // daarna uit de lijst verdwijnt) direct terug — niet 20 stappen vooruit.
            if ($this->returnFromPhotoFixIfNeeded()) {
                return;
            }

            // The displayed question left the list (e.g. room_name after fill). Land on
            // the successor without validating a different question under a stale index.
            if ($knownBeforeSave !== []) {
                $this->knownStepKeys = $knownBeforeSave;
            }
            $this->activeStepKey = $currentKey;
            $this->resolvedSteps = null;
            $this->resolvedStepsFormSignature = null;
            $this->realignToActiveStep();
            $this->showMissing = false;
            $this->completionMissing = [];
            $this->hydrateFormFromAnswers();
            $this->applyPrefillForActiveStep();
            $this->flushDeferredPhotoDerivationsForCurrentStep();
            $this->saveMessage = '';

            return;
        }

        if ($currentIndex !== null) {
            $this->stepIndex = $currentIndex;
            $this->activeStepKey = $currentKey ?? '';
        }

        $stepToValidate = $currentIndex !== null
            ? ($steps[$currentIndex] ?? $currentStep)
            : $currentStep;

        // Volgende blijft max 15 s gedimd terwijl we bekijken (UX §1.3).
        if ($this->stepHasLookingPhotos($stepToValidate)) {
            return;
        }

        if (! $this->stepRequiredSatisfied($stepToValidate ?? $currentStep)) {
            $this->showMissing = true;
            $this->completionMissing = [];
            $this->saveMessage = '';

            // Foto-waarschuwing staat vaak boven de sticky knop (390 px): scroll in beeld.
            if ($this->stepHasUnresolvedPhotoOverride($stepToValidate ?? $currentStep)) {
                $this->dispatch('scroll-to-photo-mismatch');
            } else {
                // BL-187: foutmelding/veld in beeld (ook als showMissing al true was).
                $this->dispatch('wizard-scroll-to-error');
            }

            return;
        }

        $this->showMissing = false;
        $this->completionMissing = [];

        $this->maybeDispatchEmbedRequestPrefill();
        if ($this->armEmbedPrefillWaitIfNeeded()) {
            return;
        }

        // Na Wijzigen: terug naar overzicht, niet vooruit in de flow.
        if ($leavingForcedEdit) {
            $this->leaveForcedKnownEdit();

            return;
        }

        // Via banner/Afronden-link: na fix terug naar de stap waar de klant was.
        if ($this->returnFromPhotoFixIfNeeded()) {
            return;
        }

        // N30: catch-up alleen via markCatchUp* — nooit blinde forget+hydrate op elke Volgende
        // (wist een net live-aangevinkte keuze weg voordat de DB-relatie vers is; E2E 01).
        if ($this->catchUpQuestionKeys !== []) {
            $this->forgetIntakeDerivedCaches();
            $steps = $this->steps();
            $currentIndex = is_string($currentKey)
                ? app(IntakeStepBuilder::class)->indexForStepKey($steps, $currentKey)
                : $this->stepIndex;
            if ($currentIndex !== null) {
                $this->stepIndex = $currentIndex;
            }

            // Geen hydrate vóór de check: form heeft de live keuze al (net gepersisteerd).
            $behindRequired = $this->indexOfFirstUnsatisfiedRequiredBefore(
                $steps,
                $currentIndex ?? $this->stepIndex,
            );
            if ($behindRequired !== null) {
                $this->landOnStepIndex($steps, $behindRequired);

                return;
            }
        }

        $steps = $this->steps();
        if ($this->stepIndex < count($steps) - 1) {
            $this->landOnStepIndex($steps, $this->stepIndex + 1);
        }
    }

    /**
     * BL-187: validatiefout → foutmelding/veld in beeld (niet stil onder de kop).
     */
    public function updatedShowMissing(mixed $value): void
    {
        if ($value !== true) {
            return;
        }

        $this->dispatch('wizard-scroll-to-error');
    }

    /**
     * Land on a wizard step: sync cursor, then hydrate from DB (dirty composites preserved).
     *
     * @param  list<array{key: string}>  $steps
     */
    private function landOnStepIndex(array $steps, int $index): void
    {
        $this->stepIndex = $index;
        $this->showAreaOnlyField = false;
        $this->syncActiveStepKey($steps);
        // BL-164: keep knownStepKeys in sync when the list grows (rooms / differs),
        // otherwise realign after a vanished _shared step falls back to the last
        // key from the stale short list and jumps near Afronden (~97% high-water).
        $this->knownStepKeys = array_map(
            static fn (array $step): string => $step['key'],
            $steps,
        );
        $this->rememberCurrentCursor();
        // Hydrate while dirty flags still set so a just-checked choice is not wiped, then clear.
        $this->hydrateFormFromAnswers();
        $this->dirtyFormComposites = [];
        $this->applyPrefillForActiveStep();
        $this->flushDeferredPhotoDerivationsForCurrentStep();
        // Verse stap: geen achtergebleven “verplicht”-melding van de vorige stap.
        $this->showMissing = false;
        $this->completionMissing = [];
        if ($this->confirmSaveAfterAdvance) {
            $this->saveMessage = 'Opgeslagen';
            $this->confirmSaveAfterAdvance = false;
        } else {
            $this->saveMessage = '';
        }
    }

    /**
     * After a single_choice/boolean save: advance one step when still on that question (BL-023).
     * Skips multi_choice / text / photo. Does not auto-complete the last step.
     * realignToActiveStep() must run first so a newly visible follow-up is never skipped.
     */
    private function maybeAutoAdvanceAfterChoice(string $composite, string $field): void
    {
        if (! in_array($field, ['value', 'bool'], true)) {
            return;
        }

        $step = $this->currentStep();
        if ($step === null) {
            return;
        }

        // Groepscherm (maten, afvoer+foto): keuze mag de optionele foto niet overslaan.
        if (($step['kind'] ?? 'question') === 'question_group') {
            return;
        }

        $stepComposite = VisibilityResolver::compositeKey(
            $step['question_key'],
            $step['section_instance_key'],
        );

        // realign moved us off this question — stay put (e.g. current became hidden).
        if ($stepComposite !== $composite) {
            return;
        }

        $question = app(IntakeStepBuilder::class)->questionForStep(
            $this->version(),
            $step['section_key'],
            $step['question_key'],
        );

        if (! $question instanceof IntakeQuestion) {
            return;
        }

        if (! in_array($question->type, [QuestionType::SingleChoice, QuestionType::Boolean], true)) {
            return;
        }

        if (! $this->currentStepRequiredSatisfied()) {
            return;
        }

        $steps = $this->steps();
        if ($this->stepIndex >= count($steps) - 1) {
            return;
        }

        // Defer advance so THIS wire:model.live response keeps the checked radio in the DOM
        // (E2E selectFirstRadioAndSave). Pass the current step key so a queued Volgende with
        // the same key is treated as stale after this deferred next lands (BL-023) — bare
        // $wire.next() would double-advance. Livewire::test does not run JS; Pest asserts
        // the expression and calls next($key) explicitly.
        $stepKey = $this->activeStepKey;
        $this->confirmSaveAfterAdvance = true;
        $this->js('setTimeout(() => $wire.next('.json_encode($stepKey).'), 50)');
    }

    public function previous(): void
    {
        if ($this->stepIndex <= 0 && $this->activeStepKey === '') {
            return;
        }

        $this->finalizePendingWizardRemoval();
        $this->clearProgressExtraNote();
        $this->photoFixReturnStepKey = '';

        $stepsBeforeSave = $this->steps();
        $currentKey = $this->displayedStepKey($stepsBeforeSave);
        $currentStep = null;
        if (is_string($currentKey) && $currentKey !== '') {
            $beforeIndex = app(IntakeStepBuilder::class)->indexForStepKey($stepsBeforeSave, $currentKey);
            $currentStep = $beforeIndex === null ? null : $stepsBeforeSave[$beforeIndex];
        }
        $leavingForcedEdit = $currentStep !== null
            && ($currentStep['kind'] ?? 'question') !== 'known_summary'
            && $this->forcedKnownCompositesOnStep($currentStep) !== [];

        if ($currentStep !== null) {
            $this->saveStep($currentStep);
        }

        // Geforceerde known-edit: terug naar overzicht, niet naar de stap ervoor.
        if ($leavingForcedEdit) {
            $this->leaveForcedKnownEdit();
            $this->saveMessage = '';
            $this->showMissing = false;

            return;
        }

        $steps = $this->steps();
        $currentIndex = is_string($currentKey)
            ? app(IntakeStepBuilder::class)->indexForStepKey($steps, $currentKey)
            : null;

        if ($currentIndex === null && is_string($currentKey) && $currentKey !== '') {
            $this->activeStepKey = $currentKey;
            $this->realignToActiveStep();
            $this->hydrateFormFromAnswers();
            $this->applyPrefillForActiveStep();
            $this->flushDeferredPhotoDerivationsForCurrentStep();
            $this->saveMessage = '';
            $this->showMissing = false;

            return;
        }

        $currentIndex ??= $this->stepIndex;
        $this->stepIndex = max(0, $currentIndex - 1);
        $this->showAreaOnlyField = false;
        $this->syncActiveStepKey($steps);
        $this->rememberCurrentCursor();
        $this->hydrateFormFromAnswers();
        $this->applyPrefillForActiveStep();
        $this->flushDeferredPhotoDerivationsForCurrentStep();
        $this->saveMessage = '';
        $this->showMissing = false;
    }

    public function goToStep(int $index): void
    {
        $steps = $this->steps();
        if ($index < 0 || $index >= count($steps)) {
            return;
        }

        $this->photoFixReturnStepKey = '';

        $targetKey = $steps[$index]['key'];
        $this->saveCurrentStep();
        $this->finalizeForcedKnownEditIfOnForcedStep();

        $steps = $this->steps();
        if ($steps === []) {
            $this->stepIndex = 0;
        } else {
            $resolved = app(IntakeStepBuilder::class)->indexForStepKey($steps, $targetKey);
            $this->stepIndex = $resolved ?? max(0, min($index, count($steps) - 1));
        }
        $this->showAreaOnlyField = false;
        $this->syncActiveStepKey($steps);
        $this->rememberCurrentCursor();
        $this->hydrateFormFromAnswers();
        $this->applyPrefillForActiveStep();
        $this->flushDeferredPhotoDerivationsForCurrentStep();
        $this->saveMessage = '';
        $this->showMissing = false;
    }

    /**
     * “Wijzigen” op het controle-overzicht: spring naar de stap van dit blok en kom na Volgende
     * terug op het overzicht (zonder stil te versturen).
     */
    public function editFromReview(string $questionKey, ?string $sectionInstanceKey = null): void
    {
        $this->goToMissing($questionKey, $sectionInstanceKey);

        $this->photoFixReturnSkipsComplete = $this->photoFixReturnStepKey !== '';
    }

    /**
     * Jump to a missing required question from the completion alert (BL-022)
     * or the distant photo banner (UX 10 okt 2026 §1.5).
     */
    public function goToMissing(string $questionKey, ?string $sectionInstanceKey = null): void
    {
        $this->photoFixReturnSkipsComplete = false;
        $steps = $this->steps();
        $returnKey = $this->displayedStepKey($steps);
        $answers = $this->answerMapForSharedNavigation();
        $targetInstance = SharedRoomAnswers::navigableInstanceKey(
            $questionKey,
            $sectionInstanceKey,
            $steps,
            $answers,
        );

        if ($this->goToMissingStep($steps, $questionKey, $targetInstance, $returnKey)) {
            return;
        }

        // Shareable: exacte room-N-stap ontbreekt (gedeeld scherm of differs nog niet
        // geëxpandeerd) — forceer zichtbaarheid en probeer opnieuw.
        if (SharedRoomAnswers::isShareable($questionKey)) {
            $forceInstance = $targetInstance;
            if ($forceInstance === null || $forceInstance === SharedRoomAnswers::SCOPE_INSTANCE) {
                $forceInstance = is_string($sectionInstanceKey) && str_starts_with($sectionInstanceKey, 'room-')
                    ? $sectionInstanceKey
                    : 'room-1';
            }
            $forceComposite = VisibilityResolver::compositeKey($questionKey, $forceInstance);
            if (! in_array($forceComposite, $this->forceShowKnown, true)) {
                $this->forceShowKnown[] = $forceComposite;
            }
            if (SharedRoomAnswers::customerChoseDiffers($answers, $questionKey)
                || (is_string($sectionInstanceKey) && str_starts_with($sectionInstanceKey, 'room-'))) {
                // Differs of completeness-room: toon per kamer, niet opnieuw het gedeelde scherm.
                $sharedComposite = VisibilityResolver::compositeKey($questionKey, SharedRoomAnswers::SCOPE_INSTANCE);
                $this->forceShowKnown = array_values(array_filter(
                    $this->forceShowKnown,
                    static fn (string $key): bool => $key !== $sharedComposite,
                ));
            }
            $this->resolvedSteps = null;
            $this->resolvedStepsFormSignature = null;
            $steps = $this->steps();
            $answers = $this->answerMapForSharedNavigation();
            $targetInstance = SharedRoomAnswers::navigableInstanceKey(
                $questionKey,
                $sectionInstanceKey,
                $steps,
                $answers,
            );
            if ($this->goToMissingStep($steps, $questionKey, $targetInstance, $returnKey)) {
                return;
            }
            // Laatste poging: gedeelde stap als die er wél is.
            if ($this->goToMissingStep($steps, $questionKey, SharedRoomAnswers::SCOPE_INSTANCE, $returnKey)) {
                return;
            }
        }

        $this->photoFixReturnStepKey = '';
    }

    /**
     * @param  list<array{key: string, question_key: string, section_instance_key: string|null}>  $steps
     */
    private function goToMissingStep(
        array $steps,
        string $questionKey,
        ?string $sectionInstanceKey,
        ?string $returnKey,
    ): bool {
        foreach ($steps as $index => $step) {
            if ($step['question_key'] !== $questionKey) {
                continue;
            }

            if ($step['section_instance_key'] !== $sectionInstanceKey) {
                continue;
            }

            $this->goToStep($index);
            if (is_string($returnKey) && $returnKey !== '') {
                $this->photoFixReturnStepKey = $returnKey;
            }
            $this->dispatch('scroll-to-photo-mismatch');

            return true;
        }

        return false;
    }

    /**
     * @return array<string, array<string, mixed>|null>
     */
    private function answerMapForSharedNavigation(): array
    {
        $answers = [];
        $intake = $this->intake();
        $intake->loadMissing('answers');
        foreach ($intake->answers as $answer) {
            $answers[VisibilityResolver::compositeKey($answer->question_key, $answer->section_instance_key)] = $answer->value;
        }
        foreach ($this->liveAnswers() as $key => $value) {
            if (is_array($value)) {
                $answers[$key] = $value;
            }
        }

        return $answers;
    }

    /**
     * @param  list<array{key: string, question_key: string, section_instance_key: string|null}>  $steps
     */
    private function landOnFirstPerRoomStep(array $steps, string $questionKey): bool
    {
        foreach ($steps as $index => $candidate) {
            if ($candidate['question_key'] !== $questionKey) {
                continue;
            }
            $instance = $candidate['section_instance_key'] ?? null;
            if (is_string($instance) && str_starts_with($instance, 'room-')) {
                $this->knownStepKeys = array_map(
                    static fn (array $row): string => $row['key'],
                    $steps,
                );
                $this->landOnStepIndex($steps, $index);

                return true;
            }
        }

        return false;
    }

    private function intake(): Intake
    {
        if ($this->resolvedIntake === null) {
            $this->resolvedIntake = Intake::query()
                ->with(['answers', 'uploads', 'company'])
                ->findOrFail($this->intakeId);
        }

        return $this->resolvedIntake;
    }

    private function version(): IntakeTemplateVersion
    {
        if ($this->resolvedVersion === null) {
            $this->resolvedVersion = $this->intake()
                ->templateVersion()
                ->with(['sections.questions.options', 'sections.questions.rules'])
                ->firstOrFail();
        }

        return $this->resolvedVersion;
    }

    /**
     * @return list<array{
     *     key: string,
     *     section_key: string,
     *     section_instance_key: string|null,
     *     question_key: string,
     *     title: string,
     *     section_title: string,
     *     description: string|null,
     *     help_text: string|null,
     *     is_repeatable: bool,
     *     is_required: bool,
     *     kind?: 'question'|'known_summary'|'question_group'|'closing_wishes',
     *     known_items?: list<array{
     *         question_key: string,
     *         section_instance_key: string|null,
     *         label: string,
     *         display_value: string,
     *         prefill_source: string,
     *     }>,
     *     group_key?: string,
     *     group_question_keys?: list<string>,
     *     bundle_question_keys?: list<string>,
     *     sticky_photo_composite?: string|null,
     *     shared_scope?: bool,
     *     shared_target_instances?: list<string>,
     *     share_differs_label?: string,
     *     companion_question_keys?: list<string>,
     *     wish_prompts?: list<string>,
     *     dictation_hint?: bool,
     *     review_page?: bool
     * }>
     */
    private function steps(): array
    {
        $stickyStepKeys = $this->activeStepKey !== '' ? [$this->activeStepKey] : [];
        $signature = $this->liveAnswersSignature()
            .'|'.implode(',', $this->forceShowKnown)
            .'|'.implode(',', $stickyStepKeys);

        if ($this->resolvedSteps !== null && $this->resolvedStepsFormSignature === $signature) {
            return $this->resolvedSteps;
        }

        $steps = app(IntakeStepBuilder::class)->build(
            $this->intake(),
            $this->version(),
            $this->liveAnswers(),
            $this->forceShowKnown,
            $stickyStepKeys,
        );
        $steps = $this->omitAtticSizeClassSteps($steps);

        $this->resolvedSteps = $steps;
        $this->resolvedStepsFormSignature = $signature;

        return $this->resolvedSteps;
    }

    /**
     * Zolder vraagt geen grootteklasse vóór L×B — alleen lengte×breedte.
     *
     * @param  list<array{
     *     key: string,
     *     section_key: string,
     *     section_instance_key: string|null,
     *     question_key: string,
     *     title: string,
     *     section_title: string,
     *     description: string|null,
     *     help_text: string|null,
     *     is_repeatable: bool,
     *     is_required: bool,
     *     kind?: 'question'|'known_summary'|'question_group'|'closing_wishes',
     *     known_items?: list<array{
     *         question_key: string,
     *         section_instance_key: string|null,
     *         label: string,
     *         display_value: string,
     *         prefill_source: string,
     *     }>,
     *     group_key?: string,
     *     group_question_keys?: list<string>,
     *     bundle_question_keys?: list<string>,
     *     sticky_photo_composite?: string|null,
     *     shared_scope?: bool,
     *     shared_target_instances?: list<string>,
     *     share_differs_label?: string,
     *     companion_question_keys?: list<string>,
     *     wish_prompts?: list<string>,
     *     dictation_hint?: bool,
     *     review_page?: bool
     * }>  $steps
     * @return list<array{
     *     key: string,
     *     section_key: string,
     *     section_instance_key: string|null,
     *     question_key: string,
     *     title: string,
     *     section_title: string,
     *     description: string|null,
     *     help_text: string|null,
     *     is_repeatable: bool,
     *     is_required: bool,
     *     kind?: 'question'|'known_summary'|'question_group'|'closing_wishes',
     *     known_items?: list<array{
     *         question_key: string,
     *         section_instance_key: string|null,
     *         label: string,
     *         display_value: string,
     *         prefill_source: string,
     *     }>,
     *     group_key?: string,
     *     group_question_keys?: list<string>,
     *     bundle_question_keys?: list<string>,
     *     sticky_photo_composite?: string|null,
     *     shared_scope?: bool,
     *     shared_target_instances?: list<string>,
     *     share_differs_label?: string,
     *     companion_question_keys?: list<string>,
     *     wish_prompts?: list<string>,
     *     dictation_hint?: bool,
     *     review_page?: bool
     * }>
     */
    private function omitAtticSizeClassSteps(array $steps): array
    {
        $atticInstances = $this->atticRoomInstances();
        if ($atticInstances === []) {
            return $steps;
        }

        return array_values(array_filter(
            $steps,
            static function (array $step) use ($atticInstances): bool {
                if ($step['question_key'] !== 'room_size_indication') {
                    return true;
                }

                $instance = $step['section_instance_key'] ?? null;

                return ! is_string($instance) || ! isset($atticInstances[$instance]);
            },
        ));
    }

    /**
     * @return array<string, true>
     */
    private function atticRoomInstances(): array
    {
        $answers = $this->liveAnswers();
        $this->intake()->loadMissing('answers');
        foreach ($this->intake()->answers as $answer) {
            if (! in_array($answer->question_key, ['room_type', 'floor_level'], true)
                || ! is_string($answer->section_instance_key)) {
                continue;
            }
            $composite = VisibilityResolver::compositeKey($answer->question_key, $answer->section_instance_key);
            if (! isset($answers[$composite]) && is_array($answer->value)) {
                $answers[$composite] = $answer->value;
            }
        }

        return RoomLabelResolver::atticInstances($answers);
    }

    /**
     * Na verlaten van zolder: wis size=unknown zodat de grootteklasse weer open staat.
     */
    private function clearUnknownRoomSizeIndication(string $instanceKey): void
    {
        $size = $this->intake()->answers()
            ->where('question_key', 'room_size_indication')
            ->where('section_instance_key', $instanceKey)
            ->first();

        if (! $size instanceof IntakeAnswer) {
            return;
        }

        $value = is_array($size->value) ? ($size->value['value'] ?? null) : null;
        if ($value !== 'unknown') {
            return;
        }

        $size->delete();
        $composite = VisibilityResolver::compositeKey('room_size_indication', $instanceKey);
        unset($this->form[$composite], $this->dirtyFormComposites[$composite]);
        $this->forgetIntakeDerivedCaches();
        $this->hydrateFormFromAnswers();
    }

    /**
     * Drop caches that depend on intake row / answers / uploads (BL-025).
     * Template version graph stays cached — it does not change mid-request.
     */
    private function forgetIntakeDerivedCaches(): void
    {
        $this->resolvedIntake = null;
        $this->resolvedSteps = null;
        $this->resolvedStepsFormSignature = null;
    }

    private function liveAnswersSignature(): string
    {
        return hash('xxh3', (string) json_encode(
            $this->liveAnswers(),
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE,
        ));
    }

    /**
     * @return array<string, array<string, mixed>|null>
     */
    private function liveAnswers(): array
    {
        $answers = [];

        foreach ($this->form as $key => $value) {
            if (is_array($value)) {
                $answers[$key] = $value;
            }
        }

        return $answers;
    }

    /**
     * Zorgt dat de formulierstaat van de actieve vraag al de juiste vorm heeft.
     *
     * `hydrateFormFromAnswers()` maakt alleen entries voor vragen die al beantwoord zijn.
     * Bij een nog onbeantwoorde `multi_choice` bestaat `form.<composite>.values` daardoor
     * niet, en dan bindt Livewire de hele checkboxgroep aan één scalair — één vinkje zet
     * de waarde op `true` en alle vakjes lijken aangevinkt.
     */
    private function ensureAnswerShape(IntakeQuestion $question, ?string $sectionInstanceKey): void
    {
        if ($question->type !== QuestionType::MultiChoice) {
            return;
        }

        $composite = VisibilityResolver::compositeKey($question->key, $sectionInstanceKey);
        $current = $this->form[$composite] ?? [];

        if (! is_array($current)) {
            $current = [];
        }

        if (! is_array($current['values'] ?? null)) {
            $current['values'] = [];
        }

        $this->form[$composite] = $current;
    }

    private function hydrateFormFromAnswers(): void
    {
        $intake = $this->intake();
        $intake->loadMissing('answers');
        $version = $this->version();
        $version->loadMissing('sections.questions');

        $mustAcceptKeys = [];
        foreach ($version->sections as $section) {
            foreach ($section->questions as $question) {
                if (MustAcceptQuestions::requiresAcceptance($question)) {
                    $mustAcceptKeys[$question->key] = true;
                }
            }
        }

        // E2E/N30: net aangevinkte keuzes (dirty) nooit weghydraten vóór/tijdens next()/poll.
        $preservedDirty = [];
        foreach (array_keys($this->dirtyFormComposites) as $composite) {
            $current = $this->form[$composite] ?? null;
            if (is_array($current)) {
                $preservedDirty[$composite] = $current;
            }
        }

        $form = [];
        $notices = [];

        foreach ($intake->answers as $answer) {
            $composite = VisibilityResolver::compositeKey($answer->question_key, $answer->section_instance_key);
            $isPrefill = $answer->prefill_source !== null && $answer->prefill_source !== '';

            // Must-accept never enters the form from a prefill — customer must tick explicitly.
            if ($isPrefill && isset($mustAcceptKeys[$answer->question_key])) {
                continue;
            }

            $form[$composite] = $answer->value ?? [];

            // A prefill remains editable and is only authoritative after customer confirmation.
            if ($answer->prefill_source === 'installer') {
                $notices[$composite] = 'Je installateur heeft dit alvast ingevuld — klopt het?';
            } elseif (PrefillSources::isPhotoSuggestion($answer->prefill_source)) {
                $notices[$composite] = 'We hebben dit uit je foto gehaald — klopt het?';
            }
        }

        foreach ($preservedDirty as $composite => $value) {
            $form[$composite] = $value;
            unset($notices[$composite]);
        }

        $this->form = $form;
        $this->prefillNotice = $notices;
    }

    /**
     * Offer a repeatable-instance prefill for the active step as an editable voorzet (BL-016).
     * Only fills when the step has no value yet; the value is persisted when the applicant advances.
     */
    private function applyPrefillForActiveStep(): void
    {
        $step = $this->currentStep();

        if ($step === null
            || ($step['kind'] ?? 'question') === 'known_summary'
            || ($step['kind'] ?? 'question') === 'closing_wishes') {
            return;
        }

        if (($step['kind'] ?? 'question') === 'question_group') {
            $this->prefillGroupFromIntake($step);
        }

        $composite = VisibilityResolver::compositeKey($step['question_key'], $step['section_instance_key']);

        $existing = $this->form[$composite] ?? null;
        if (is_array($existing) && $existing !== []) {
            return;
        }

        $suggestion = app(IntakePrefillResolver::class)->suggestionFor(
            $this->intake(),
            $this->version(),
            $step['question_key'],
            $step['section_instance_key'],
        );

        if ($suggestion === null) {
            return;
        }

        // “Verschilt per ruimte”: nooit stil kopiëren van een andere kamer — de klant
        // koos expliciet om per ruimte te antwoorden (anders verdwijnt de vraag).
        if (SharedRoomAnswers::isShareable($step['question_key'])) {
            $answers = $this->answerMapForSharedNavigation();
            if (SharedRoomAnswers::customerChoseDiffers($answers, $step['question_key'])) {
                return;
            }

            // Zonder differs: stil overnemen + opslaan (BL-153, één gedeeld antwoord).
            $this->form[$composite] = $suggestion['value'];
            unset($this->prefillNotice[$composite]);
            $this->persistComposite($composite);

            return;
        }

        $this->form[$composite] = $suggestion['value'];
        $this->prefillNotice[$composite] = 'Overgenomen van '.$suggestion['source_label'].' — klopt het zo?';
    }

    /**
     * H6: contactgegevens die al in de aanvraag staan, vooraf invullen als “Klopt dit?”-voorzet.
     * Alleen tekstvelden met `meta.intake_prefill`, nooit boven een bestaand antwoord; de klant
     * bevestigt (of past aan) met Volgende en pas dan wordt het als antwoord opgeslagen.
     *
     * @param  array{
     *     section_key: string,
     *     section_instance_key: string|null,
     *     question_key: string,
     *     group_question_keys?: list<string>
     * }  $step
     */
    private function prefillGroupFromIntake(array $step): void
    {
        $intake = $this->intake();
        $filledAny = false;
        $alreadyFilledKnown = false;

        foreach ($step['group_question_keys'] ?? [] as $groupKey) {
            $question = app(IntakeStepBuilder::class)->questionForStep(
                $this->version(),
                $step['section_key'],
                $groupKey,
            );
            if (! $question instanceof IntakeQuestion || $question->type !== QuestionType::ShortText) {
                continue;
            }

            $attribute = $question->meta['intake_prefill'] ?? null;
            if (! is_string($attribute) || $attribute === '') {
                continue;
            }

            $composite = VisibilityResolver::compositeKey($question->key, $step['section_instance_key']);
            $current = $this->form[$composite] ?? null;
            $value = $this->intakeContactValue($intake, $attribute);
            if (is_array($current) && trim((string) ($current['text'] ?? '')) !== '') {
                // Al ingevuld (ook als opgeslagen antwoord): de gegevens uit de aanvraag blijven bekend.
                $alreadyFilledKnown = $alreadyFilledKnown || ($value !== null && $this->isSchildersTemplate());

                continue;
            }

            if ($value === null) {
                continue;
            }

            $this->form[$composite] = ['text' => $value];
            $filledAny = true;
        }

        if ($filledAny || $alreadyFilledKnown) {
            $primary = VisibilityResolver::compositeKey($step['question_key'], $step['section_instance_key']);
            $this->prefillNotice[$primary] = 'Deze gegevens staan al in je aanvraag. Klopt dit? Pas aan wat niet klopt.';
        }
    }

    private function intakeContactValue(Intake $intake, string $attribute): ?string
    {
        $value = match ($attribute) {
            'customer_name' => (string) $intake->customer_name,
            'customer_email' => (string) $intake->customer_email,
            'customer_phone' => (string) $intake->customer_phone,
            'address_line' => (string) $intake->address_line,
            'address_postal_code' => $intake->formattedPostalCode(),
            default => '',
        };
        $value = trim($value);

        return $value === '' ? null : $value;
    }

    private function refreshAnswerInForm(string $composite): void
    {
        // Net aangeraakte klantkeuze nooit overschrijven — ook niet als de DB-rij (nog) anders is.
        if (($this->dirtyFormComposites[$composite] ?? false) === true) {
            return;
        }

        [$questionKey, $instanceKey] = $this->splitComposite($composite);

        $query = $this->intake()->answers()
            ->where('question_key', $questionKey);

        if ($instanceKey === null) {
            $query->whereNull('section_instance_key');
        } else {
            $query->where('section_instance_key', $instanceKey);
        }

        $answer = $query->first();
        if ($answer === null) {
            // N3/#183: lege DB mag een net aangeraakte klantkeuze niet wissen; wél AI-prefill
            // die al was weggehaald (geen dirty-markering) wissen zodat die niet als klantantwoord
            // terugkomt bij Volgende.
            $this->form[$composite] = [];

            return;
        }

        $this->form[$composite] = $answer->value ?? [];
    }

    /**
     * Persist non-photo fields on the current question_group before photo work can refresh form.
     */
    private function persistCurrentGroupNonPhotoFields(): void
    {
        $step = $this->currentStep();
        if ($step === null || ($step['kind'] ?? 'question') !== 'question_group') {
            return;
        }

        $reader = app(AnswerValueReader::class);
        foreach ($step['group_question_keys'] ?? [] as $groupKey) {
            $groupQuestion = app(IntakeStepBuilder::class)->questionForStep(
                $this->version(),
                $step['section_key'],
                $groupKey,
            );
            if (! $groupQuestion instanceof IntakeQuestion || $groupQuestion->type === QuestionType::Photo) {
                continue;
            }
            $composite = VisibilityResolver::compositeKey($groupQuestion->key, $step['section_instance_key']);
            // Alleen klant-dirty velden — AI-prefill niet stil als klantantwoord vastzetten (P1-3).
            if (($this->dirtyFormComposites[$composite] ?? false) !== true) {
                continue;
            }
            $payload = is_array($this->form[$composite] ?? null) ? $this->form[$composite] : [];
            if (! $reader->isFilled($payload, $groupQuestion->type)) {
                continue;
            }
            $this->persistComposite($composite);
        }
    }

    private function persistComposite(string $composite): void
    {
        [$questionKey, $instanceKey] = $this->splitComposite($composite);
        $payload = $this->form[$composite] ?? [];

        if (! is_array($payload)) {
            $payload = [];
        }

        // Leeg m² niet opslaan: anders overschrijft Volgende de derived_lxw uit L×B.
        if ($questionKey === 'room_area_m2') {
            $number = $payload['number'] ?? null;
            if (! is_numeric($number) || (float) $number <= 0) {
                return;
            }
        }

        // Gedeelde ruimtevraag: broadcast naar alle room-* óf markeer “verschilt”.
        if (SharedRoomAnswers::isScopeInstance($instanceKey) && SharedRoomAnswers::isShareable($questionKey)) {
            $this->persistSharedRoomAnswer($questionKey, $payload);
            $this->maybeDispatchEmbedRequestPrefill();

            return;
        }

        $previousRoomType = null;
        if (in_array($questionKey, ['room_type', 'floor_level'], true) && is_string($instanceKey)) {
            $previous = $this->intake()->answers()
                ->where('question_key', $questionKey)
                ->where('section_instance_key', $instanceKey)
                ->first();
            $previousRoomType = is_array($previous?->value) ? ($previous->value['value'] ?? null) : null;
        }

        // Eerst opslaan: embed-prefill moet de openingszin kunnen lezen (BL-153 afronding).
        app(SaveIntakeAnswer::class)->handle(
            $this->intake(),
            $questionKey,
            $instanceKey,
            $payload,
        );
        $this->forgetIntakeDerivedCaches();

        // Embed: dispatch ná save; nooit sync catalogus-AI in de Livewire-request (~20s freeze).
        $this->maybeDispatchEmbedRequestPrefill();

        // Zolder → ander type: laat geen size=unknown achter als prefill op de grootteklasse.
        if (in_array($questionKey, ['room_type', 'floor_level'], true)
            && is_string($instanceKey)
            && $previousRoomType === 'attic'
            && ($payload['value'] ?? null) !== 'attic'
            && ! isset($this->atticRoomInstances()[$instanceKey])) {
            $this->clearUnknownRoomSizeIndication($instanceKey);
        }

        // Een vraag kan via meta.text_analysis latere vragen beantwoorden — de reden van de
        // aanvraag noemt vaak al de ruimtes en of het om koelen of verwarmen gaat.
        // Known-summary staat direct na request_reason; next() landt erop zonder sprong.
        // Embed: async job + wachtscherm (armEmbedPrefillWaitIfNeeded); geen sync handle().
        if ($instanceKey === null && $this->hasTextAnalysis($questionKey)) {
            if ($this->intake()->source !== IntakeSource::Embed) {
                app(DeriveIntentFromRequest::class)->handle($this->intake());
                $this->forgetIntakeDerivedCaches();
            }
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function persistSharedRoomAnswer(string $questionKey, array $payload): void
    {
        $intake = $this->intake();
        $save = app(SaveIntakeAnswer::class);
        $targets = $this->sharedTargetInstancesFromCurrentStep($questionKey);

        if (SharedRoomAnswers::isDiffersPayload($payload)) {
            // Direct opslaan: Number-normalize zou `value` weggooien.
            IntakeAnswer::query()->updateOrCreate(
                [
                    'intake_id' => $intake->id,
                    'question_key' => $questionKey,
                    'section_instance_key' => SharedRoomAnswers::SCOPE_INSTANCE,
                ],
                [
                    'value' => ['value' => SharedRoomAnswers::DIFFERS_VALUE],
                    'prefill_source' => null,
                    'fact_provenance' => 'stated',
                    'fact_confidence' => 100,
                    'fact_evidence' => null,
                    'fact_source' => 'klantantwoord',
                    'answered_at' => now(),
                ],
            );
            $this->persistSharedDiffersMarker($questionKey);
            $this->forgetIntakeDerivedCaches();

            return;
        }

        // Zelfde antwoord voor alle ruimtes → per instance (rapport/export blijft per ruimte).
        foreach ($targets as $roomInstance) {
            $save->handle($intake, $questionKey, $roomInstance, $payload);
        }

        // Ruim eventueel eerdere “verschilt”-markering op _shared + duurzame marker.
        $intake->answers()
            ->where('question_key', $questionKey)
            ->where('section_instance_key', SharedRoomAnswers::SCOPE_INSTANCE)
            ->delete();
        $intake->answers()
            ->where('question_key', SharedRoomAnswers::differsMarkerKey($questionKey))
            ->whereNull('section_instance_key')
            ->delete();

        $this->forgetIntakeDerivedCaches();
    }

    /**
     * Duurzame differs-markering (overleeft per ongeluk wissen van `_shared`-antwoord).
     * Wordt gelezen door {@see SharedRoomAnswers::customerChoseDiffers()}.
     */
    private function persistSharedDiffersMarker(string $questionKey): void
    {
        IntakeAnswer::query()->updateOrCreate(
            [
                'intake_id' => $this->intake()->id,
                'question_key' => SharedRoomAnswers::differsMarkerKey($questionKey),
                'section_instance_key' => null,
            ],
            [
                'value' => [
                    'bool' => true,
                    'value' => SharedRoomAnswers::DIFFERS_VALUE,
                ],
                'prefill_source' => null,
                'fact_provenance' => 'stated',
                'fact_confidence' => 100,
                'fact_evidence' => null,
                'fact_source' => 'klantantwoord',
                'answered_at' => now(),
            ],
        );
    }

    /**
     * @return list<string>
     */
    private function sharedTargetInstancesFromCurrentStep(string $questionKey): array
    {
        $step = $this->currentStep();
        if ($step !== null
            && ($step['shared_scope'] ?? false) === true
            && $step['question_key'] === $questionKey
            && array_key_exists('shared_target_instances', $step)) {
            $targets = [];
            foreach ($step['shared_target_instances'] as $key) {
                if ($key !== '') {
                    $targets[] = $key;
                }
            }

            if ($targets !== []) {
                return $targets;
            }
        }

        // Fallback: alle bekende room-* instanties uit indoor_unit_count / antwoorden.
        $steps = $this->steps();
        foreach ($steps as $candidate) {
            if (($candidate['shared_scope'] ?? false) !== true
                || $candidate['question_key'] !== $questionKey
                || ! array_key_exists('shared_target_instances', $candidate)) {
                continue;
            }

            $targets = [];
            foreach ($candidate['shared_target_instances'] as $key) {
                if ($key !== '') {
                    $targets[] = $key;
                }
            }

            if ($targets !== []) {
                return $targets;
            }
        }

        $count = 0;
        foreach ($this->intake()->answers as $answer) {
            if ($answer->question_key === 'indoor_unit_count'
                && is_array($answer->value)
                && is_numeric($answer->value['number'] ?? null)) {
                $count = (int) $answer->value['number'];
            }
        }

        $targets = [];
        for ($i = 1; $i <= max(0, $count); $i++) {
            $targets[] = 'room-'.$i;
        }

        return $targets;
    }

    /**
     * Na Wijzigen via Volgende/Enter/Vorige: forced edit afronden en terug naar known-summary.
     */
    private function leaveForcedKnownEdit(): void
    {
        $this->finalizeForcedKnownEditIfOnForcedStep();
        $this->returnToKnownSummary();
    }

    /**
     * Forced known-edit afronden (zonder navigatie). Gebruikt door leaveForcedKnownEdit en goToStep.
     * Bij question_group (bijv. room_area_m2 in room_dimensions) alle geforceerde leden afronden.
     */
    private function finalizeForcedKnownEditIfOnForcedStep(): void
    {
        $currentStep = $this->currentStep();
        if ($currentStep === null || ($currentStep['kind'] ?? 'question') === 'known_summary') {
            return;
        }

        $instanceKey = $currentStep['section_instance_key'] ?? null;
        foreach ($this->forcedKnownCompositesOnStep($currentStep) as $composite) {
            [$questionKey] = $this->splitComposite($composite);
            $saved = $this->answerForQuestion($questionKey, $instanceKey);
            $this->finalizeForcedKnownEdit(
                $questionKey,
                $instanceKey,
                is_array($saved?->value) ? $saved->value : [],
            );
        }

        $this->showAreaOnlyField = false;
    }

    /**
     * Composites in forceShowKnown die bij deze stap horen (primaire key of group-leden).
     *
     * @param  array{
     *     question_key: string,
     *     section_instance_key: string|null,
     *     kind?: string,
     *     group_question_keys?: list<string>
     * }  $step
     * @return list<string>
     */
    private function forcedKnownCompositesOnStep(array $step): array
    {
        if ($this->forceShowKnown === []) {
            return [];
        }

        $instanceKey = $step['section_instance_key'] ?? null;
        $keys = [$step['question_key']];
        if (($step['kind'] ?? 'question') === 'question_group') {
            foreach ($step['group_question_keys'] ?? [] as $groupKey) {
                if ($groupKey !== '') {
                    $keys[] = $groupKey;
                }
            }
        }

        $forced = [];
        foreach (array_values(array_unique($keys)) as $questionKey) {
            $composite = VisibilityResolver::compositeKey($questionKey, $instanceKey);
            if (in_array($composite, $this->forceShowKnown, true)) {
                $forced[] = $composite;
            }
        }

        return $forced;
    }

    private function answerForQuestion(string $questionKey, ?string $instanceKey): ?IntakeAnswer
    {
        return $this->intake()->answers()
            ->where('question_key', $questionKey)
            ->when(
                $instanceKey === null,
                static fn ($query) => $query->whereNull('section_instance_key'),
                static fn ($query) => $query->where('section_instance_key', $instanceKey),
            )
            ->first();
    }

    /**
     * @param  array<string, mixed>  $normalizedSavedValue  waarde zoals SaveIntakeAnswer die opsloeg
     */
    private function finalizeForcedKnownEdit(
        string $questionKey,
        ?string $instanceKey,
        array $normalizedSavedValue,
    ): void {
        $composite = VisibilityResolver::compositeKey($questionKey, $instanceKey);
        $pending = $this->pendingKnownEdits[$composite] ?? null;

        $this->forceShowKnown = array_values(array_filter(
            $this->forceShowKnown,
            static fn (string $key): bool => $key !== $composite,
        ));
        unset($this->pendingKnownEdits[$composite]);

        if (! is_array($pending)) {
            return;
        }

        $unchanged = $this->answerValuesEqual($pending['value'] ?? null, $normalizedSavedValue);
        if (! $unchanged) {
            // SaveIntakeAnswer already cleared prefill_source — value really changed.
            return;
        }

        $answer = $this->answerForQuestion($questionKey, $instanceKey);

        if ($answer !== null) {
            $answer->update(['prefill_source' => $pending['prefill_source']]);
            $this->forgetIntakeDerivedCaches();
        }
    }

    private function returnToKnownSummary(): void
    {
        $steps = $this->steps();
        foreach ($steps as $index => $step) {
            if (($step['kind'] ?? 'question') === 'known_summary') {
                $this->stepIndex = $index;
                $this->syncActiveStepKey($steps);
                $this->rememberCurrentCursor();
                $this->hydrateFormFromAnswers();

                return;
            }
        }
    }

    /**
     * @param  array<string, mixed>|null  $left
     * @param  array<string, mixed>|null  $right
     */
    private function answerValuesEqual(?array $left, ?array $right): bool
    {
        return json_encode($left ?? []) === json_encode($right ?? []);
    }

    private function hasTextAnalysis(string $questionKey): bool
    {
        foreach ($this->version()->sections as $section) {
            foreach ($section->questions as $question) {
                if ($question->key === $questionKey) {
                    return ($question->meta['text_analysis'] ?? null) === 'request_intent';
                }
            }
        }

        return false;
    }

    /**
     * @return array{0: string, 1: string|null}
     */
    private function splitComposite(string $composite): array
    {
        if (str_contains($composite, '__')) {
            [$instance, $questionKey] = explode('__', $composite, 2);

            return [$questionKey, $instance];
        }

        return [$composite, null];
    }

    /**
     * @param  Collection<int, IntakeQuestion>  $questions
     * @return array<string, array{visible: bool, required: bool}>
     */
    private function visibilityForQuestions(Collection $questions, ?string $sectionInstanceKey): array
    {
        $intake = $this->intake();
        $version = $this->version();
        $answers = [];

        foreach ($intake->answers as $answer) {
            $answers[VisibilityResolver::compositeKey($answer->question_key, $answer->section_instance_key)] = $answer->value;
        }

        // Merge in-memory form values for live conditional UI
        foreach ($this->form as $key => $value) {
            if (is_array($value)) {
                $answers[$key] = $value;
            }
        }

        $questionTypes = [];
        $sectionsByQuestionKey = [];
        $allQuestions = collect();
        foreach ($version->sections as $section) {
            foreach ($section->questions as $question) {
                $questionTypes[$question->key] = $question->type;
                $sectionsByQuestionKey[$question->key] = $section;
                $question->setRelation('section', $section);
                $allQuestions->push($question);
            }
        }

        $targets = [];
        foreach ($questions as $question) {
            $targets[] = [
                'question_key' => $question->key,
                'section_instance_key' => $sectionInstanceKey,
            ];
        }

        return app(VisibilityResolver::class)->resolve(
            $allQuestions,
            $answers,
            $questionTypes,
            $sectionsByQuestionKey,
            $targets,
            customerMode: true,
        );
    }

    private function currentStepRequiredSatisfied(): bool
    {
        return $this->stepRequiredSatisfied($this->currentStep());
    }

    /**
     * Validate the step that is (or will be) displayed — never a drifted array index.
     *
     * @param  array{
     *     key?: string,
     *     section_key: string,
     *     section_instance_key: string|null,
     *     question_key: string,
     *     is_required?: bool,
     *     kind?: 'question'|'known_summary'|'question_group'|'closing_wishes',
     *     group_question_keys?: list<string>,
     *     bundle_question_keys?: list<string>,
     *     sticky_photo_composite?: string|null,
     *     shared_scope?: bool,
     *     shared_target_instances?: list<string>,
     *     share_differs_label?: string,
     *     companion_question_keys?: list<string>,
     *     wish_prompts?: list<string>,
     *     dictation_hint?: bool,
     *     review_page?: bool
     * }|null  $step
     */
    private function stepRequiredSatisfied(?array $step): bool
    {
        if ($step === null || ($step['kind'] ?? 'question') === 'known_summary') {
            return true;
        }

        $kind = $step['kind'] ?? 'question';
        if ($kind === 'closing_wishes') {
            return true;
        }

        if ($kind === 'question_group') {
            if (! $step['is_required']) {
                return true;
            }

            foreach ($step['group_question_keys'] ?? [] as $groupKey) {
                $groupQuestion = app(IntakeStepBuilder::class)->questionForStep(
                    $this->version(),
                    $step['section_key'],
                    $groupKey,
                );
                if (! $groupQuestion instanceof IntakeQuestion) {
                    continue;
                }

                $visibility = $this->visibilityForQuestions(
                    collect([$groupQuestion]),
                    $step['section_instance_key'],
                );
                $key = VisibilityResolver::compositeKey($groupQuestion->key, $step['section_instance_key']);
                $state = $visibility[$key] ?? ['visible' => false, 'required' => false];
                if (! $state['visible'] || ! $state['required']) {
                    continue;
                }

                $reader = app(AnswerValueReader::class);
                $value = is_array($this->form[$key] ?? null) ? $this->form[$key] : null;
                if (! $reader->isFilled($value, $groupQuestion->type)) {
                    return false;
                }

                // H6: e-mailadres (meta.format) moet ook geldig zijn, niet alleen ingevuld.
                if (AnswerFormatValidator::errorFor($groupQuestion, $value) !== null) {
                    return false;
                }
            }

            return true;
        }

        $question = app(IntakeStepBuilder::class)->questionForStep(
            $this->version(),
            $step['section_key'],
            $step['question_key'],
        );

        if (! $question instanceof IntakeQuestion) {
            return true;
        }

        $visibility = $this->visibilityForQuestions(
            collect([$question]),
            $step['section_instance_key'],
        );
        $key = VisibilityResolver::compositeKey($question->key, $step['section_instance_key']);
        $state = $visibility[$key] ?? ['visible' => false, 'required' => false];

        if (! $state['visible'] || ! $state['required']) {
            return true;
        }

        // Photos: trust DB uploads, not possibly stale Livewire form upload_ids (reload used to "fix" this).
        if ($question->type === QuestionType::Photo) {
            if (PhotoFollowUpWaiver::waives($this->intake(), $this->version(), $question, $step['section_instance_key'])) {
                return true;
            }

            return $this->photoStepContentSatisfied($question->key, $step['section_instance_key']);
        }

        $reader = app(AnswerValueReader::class);
        $value = is_array($this->form[$key] ?? null) ? $this->form[$key] : null;

        if (! $reader->isFilled($value, $question->type)) {
            return false;
        }

        if (AnswerFormatValidator::errorFor($question, $value) !== null) {
            return false;
        }

        // AI-`unknown` telt niet als beantwoord (zelfde definitie als ProgressCalculator / N30).
        $answerRow = $this->intake()->answers()
            ->where('question_key', $question->key)
            ->when(
                $step['section_instance_key'] === null,
                static fn ($query) => $query->whereNull('section_instance_key'),
                static fn ($query) => $query->where('section_instance_key', $step['section_instance_key']),
            )
            ->first();
        if (PrefillSources::isAiUnknownChoice($answerRow?->prefill_source, $value)) {
            return false;
        }

        if (MustAcceptQuestions::requiresAcceptance($question)) {
            return MustAcceptQuestions::isAccepted($value);
        }

        return true;
    }

    /**
     * Per leeg verplicht veld “Vul dit in.” en bij een ongeldig e-mailadres de formaatmelding (H6).
     * Alleen voor niet-airco groepsstappen; airco houdt zijn bestaande melding bovenaan.
     *
     * @param  array{
     *     section_key: string,
     *     section_instance_key: string|null,
     *     kind?: string,
     *     group_question_keys?: list<string>
     * }|null  $step
     * @return array<string, string> composite → melding
     */
    private function groupFieldErrors(?array $step): array
    {
        if (! $this->showMissing
            || $step === null
            || ($step['kind'] ?? 'question') !== 'question_group'
            || $this->isAircoTemplate()) {
            return [];
        }

        $reader = app(AnswerValueReader::class);
        $errors = [];

        foreach ($step['group_question_keys'] ?? [] as $groupKey) {
            $question = app(IntakeStepBuilder::class)->questionForStep(
                $this->version(),
                $step['section_key'],
                $groupKey,
            );
            if (! $question instanceof IntakeQuestion || $question->type === QuestionType::Photo) {
                continue;
            }

            $composite = VisibilityResolver::compositeKey($question->key, $step['section_instance_key']);
            $state = $this->visibilityForQuestions(collect([$question]), $step['section_instance_key'])[$composite]
                ?? ['visible' => false, 'required' => false];
            if (! $state['visible']) {
                continue;
            }

            $value = is_array($this->form[$composite] ?? null) ? $this->form[$composite] : null;
            if ($state['required'] && ! $reader->isFilled($value, $question->type)) {
                $errors[$composite] = AnswerFormatValidator::REQUIRED_MESSAGE;

                continue;
            }

            $formatError = AnswerFormatValidator::errorFor($question, $value);
            if ($formatError !== null) {
                $errors[$composite] = $formatError;
            }
        }

        return $errors;
    }

    /**
     * Specifieke melding als een foto pas door een eerdere keuze verplicht is (M1), bijv.
     * “Je koos ‘matig’. Voeg ook een close-up van de schade toe.”
     *
     * @param  array{
     *     section_key: string,
     *     section_instance_key: string|null,
     *     question_key: string,
     *     kind?: string,
     *     group_question_keys?: list<string>
     * }|null  $step
     * @param  array<string, array{visible: bool, required: bool}>  $visibility
     */
    private function conditionalRequiredMessage(?array $step, array $visibility): ?string
    {
        if (! $this->showMissing || $step === null) {
            return null;
        }

        $keys = ($step['kind'] ?? 'question') === 'question_group'
            ? ($step['group_question_keys'] ?? [])
            : [$step['question_key']];

        foreach ($keys as $key) {
            $question = app(IntakeStepBuilder::class)->questionForStep(
                $this->version(),
                $step['section_key'],
                $key,
            );
            if (! $question instanceof IntakeQuestion || $question->type !== QuestionType::Photo) {
                continue;
            }

            $composite = VisibilityResolver::compositeKey($question->key, $step['section_instance_key']);
            if (! ($visibility[$composite]['required'] ?? false)
                || $this->photoStepContentSatisfied($question->key, $step['section_instance_key'])) {
                continue;
            }

            // Mist ook een altijd-verplichte foto (bijv. de overzichtsfoto): eerst die, algemene melding.
            if ($question->is_required) {
                return null;
            }

            $sourceKey = ConditionalRequiredCopy::sourceKey($question);
            if ($sourceKey === null) {
                continue;
            }

            $source = $this->form[VisibilityResolver::compositeKey($sourceKey, $step['section_instance_key'])] ?? null;
            $message = ConditionalRequiredCopy::message($question, is_array($source) ? $source : null);
            if ($message !== null) {
                return $message;
            }
        }

        return null;
    }

    private function isSchildersTemplate(): bool
    {
        $intake = $this->intake();
        $intake->loadMissing('templateVersion.template');
        $templateKey = (string) ($intake->templateVersion?->template->key ?? '');

        return SurveyTemplates::isSchilders($templateKey);
    }

    private function isAircoTemplate(): bool
    {
        $intake = $this->intake();
        $intake->loadMissing('templateVersion.template');
        $templateKey = (string) ($intake->templateVersion?->template->key ?? '');

        return $templateKey === '' || SurveyTemplates::isAirco($templateKey);
    }

    private function photoStepContentSatisfied(string $questionKey, ?string $sectionInstanceKey): bool
    {
        if ($questionKey === OutdoorPhotoReuse::TARGET_KEY
            && OutdoorPhotoReuse::aroundHouseSatisfiedByReuse($this->intake())) {
            return true;
        }

        return PhotoContentSatisfaction::isSatisfied($this->intake(), $questionKey, $sectionInstanceKey);
    }

    /**
     * @param  array{
     *     section_key?: string,
     *     section_instance_key?: string|null,
     *     question_key?: string,
     *     kind?: string,
     *     group_question_keys?: list<string>
     * }|null  $step
     */
    private function stepHasUnresolvedPhotoOverride(?array $step): bool
    {
        if ($step === null) {
            return false;
        }

        $question = $this->photoQuestionForStep($step);
        if (! $question instanceof IntakeQuestion) {
            return false;
        }

        $instanceKey = $step['section_instance_key'] ?? null;
        $intake = $this->intake();
        $intake->loadMissing('uploads');

        $uploads = $intake->uploads->filter(
            static function (IntakeUpload $upload) use ($question, $instanceKey): bool {
                if ($upload->question_key !== $question->key) {
                    return false;
                }

                return $instanceKey === null
                    ? $upload->section_instance_key === null
                    : $upload->section_instance_key === $instanceKey;
            },
        );

        return PhotoOverridePolicy::hasUnresolvedOverride($uploads);
    }

    /**
     * @param  array{
     *     key?: string,
     *     section_key?: string,
     *     section_instance_key?: string|null,
     *     question_key?: string,
     *     kind?: string,
     *     group_question_keys?: list<string>
     * }|null  $step
     */
    private function stepHasLookingPhotos(?array $step): bool
    {
        if ($step === null || $this->followUpMode) {
            return false;
        }

        foreach ($this->photoUploadsForStep($step) as $entry) {
            $label = PhotoCustomerStatus::forUpload(
                $entry['upload'],
                $entry['composite'],
                $this->uploadPhase,
                $this->uploadPhaseComposite,
                $this->pendingAssessUploadIds[$entry['composite']] ?? [],
                $this->assessmentUiReleased,
            );

            if ($label === PhotoCustomerStatus::LOOKING) {
                return true;
            }
        }

        return false;
    }

    /**
     * Afgekeurde verplichte foto’s op eerdere stappen (banner, UX §1.5).
     *
     * @param  list<array{
     *     key: string,
     *     section_key: string,
     *     section_instance_key: string|null,
     *     question_key: string,
     *     title: string,
     *     section_title: string,
     *     is_required: bool,
     *     kind?: string,
     *     group_question_keys?: list<string>
     * }>  $steps
     * @param  array{key: string, question_key: string, section_instance_key: string|null}|null  $currentStep
     * @return list<array{question_key: string, section_instance_key: string|null, label: string, room_label: string|null}>
     */
    private function distantUnresolvedPhotoIssues(array $steps, ?array $currentStep): array
    {
        $intake = $this->intake();
        $intake->loadMissing('uploads');
        $issues = [];
        $currentKey = is_array($currentStep) ? $currentStep['key'] : null;

        foreach ($steps as $step) {
            if ($step['key'] === $currentKey) {
                continue;
            }

            if (! $step['is_required']) {
                continue;
            }

            $photoQuestion = $this->photoQuestionForStep($step);
            if (! $photoQuestion instanceof IntakeQuestion) {
                continue;
            }

            $instanceKey = $step['section_instance_key'];
            $uploads = $intake->uploads->filter(
                static function (IntakeUpload $upload) use ($photoQuestion, $instanceKey): bool {
                    if ($upload->question_key !== $photoQuestion->key) {
                        return false;
                    }

                    return $instanceKey === null
                        ? $upload->section_instance_key === null
                        : $upload->section_instance_key === $instanceKey;
                },
            );

            if ($uploads->isEmpty()) {
                continue;
            }

            if (! PhotoOverridePolicy::hasUnresolvedOverride($uploads)) {
                continue;
            }

            if (PhotoContentSatisfaction::uploadsSatisfy($uploads)) {
                continue;
            }

            $issues[] = [
                'question_key' => $photoQuestion->key,
                'section_instance_key' => $instanceKey,
                'label' => $photoQuestion->label,
                'room_label' => $this->roomLabelForStep($step),
            ];
        }

        return $issues;
    }

    /**
     * @param  array{title: string, section_title: string, section_instance_key: string|null}  $step
     */
    private function roomLabelForStep(array $step): ?string
    {
        $instanceKey = $step['section_instance_key'];
        if ($instanceKey === null || $instanceKey === '') {
            return null;
        }

        $sectionTitle = trim($step['section_title']);

        return $sectionTitle !== '' ? $sectionTitle : null;
    }

    /**
     * @param  list<array{question_key: string, section_instance_key: string|null, reason: string, label: string, instance_label: string|null}>  $missing
     * @return list<array{question_key: string, section_instance_key: string|null, reason: string, label: string, instance_label: string|null}>
     */
    private function enrichCompletionMissing(array $missing): array
    {
        $intake = $this->intake();
        $intake->loadMissing('uploads');
        $steps = $this->steps();
        $answers = $this->answerMapForSharedNavigation();
        $enriched = [];
        /** @var array<string, true> $seen */
        $seen = [];

        foreach ($missing as $item) {
            $questionKey = $item['question_key'];
            $instanceKey = $item['section_instance_key'];
            $reason = $item['reason'];

            // Completeness telt shareable vragen per room-*; de wizard toont `_shared`
            // tot “Verschilt per ruimte”. Remap naar een bestaande stap zodat de link werkt.
            $navigableInstance = SharedRoomAnswers::navigableInstanceKey(
                $questionKey,
                $instanceKey,
                $steps,
                $answers,
            );
            $dedupeKey = $questionKey.'|'.(string) ($navigableInstance ?? '');
            if (isset($seen[$dedupeKey])) {
                continue;
            }
            $seen[$dedupeKey] = true;
            $instanceKey = $navigableInstance;

            $matchingStep = null;
            foreach ($steps as $step) {
                if ($step['question_key'] === $questionKey
                    && $step['section_instance_key'] === $instanceKey) {
                    $matchingStep = $step;
                    break;
                }
            }

            $roomLabel = $matchingStep !== null
                ? $this->roomLabelForStep($matchingStep)
                : null;
            if ($roomLabel === null
                && $instanceKey === SharedRoomAnswers::SCOPE_INSTANCE
                && is_string($item['instance_label'] ?? null)) {
                // Eén gedeelde link i.p.v. “Ruimtes 1/2/3”.
                $roomLabel = null;
                $item['instance_label'] = null;
            }

            if ($reason === 'required_photo') {
                $uploads = $intake->uploads->filter(
                    static function (IntakeUpload $upload) use ($questionKey, $instanceKey): bool {
                        if ($upload->question_key !== $questionKey) {
                            return false;
                        }

                        return $instanceKey === null
                            ? $upload->section_instance_key === null
                            : $upload->section_instance_key === $instanceKey;
                    },
                );

                if ($uploads->isNotEmpty() && PhotoOverridePolicy::hasUnresolvedOverride($uploads)) {
                    $reason = 'required_photo_not_good';
                }
            }

            $enriched[] = [
                'question_key' => $questionKey,
                'section_instance_key' => $instanceKey,
                'reason' => $reason,
                'label' => $item['label'],
                'instance_label' => $roomLabel ?? $item['instance_label'],
            ];
        }

        return $enriched;
    }

    private function returnFromPhotoFixIfNeeded(): bool
    {
        $returnKey = $this->photoFixReturnStepKey;
        if ($returnKey === '') {
            return false;
        }

        $steps = $this->steps();
        $index = app(IntakeStepBuilder::class)->indexForStepKey($steps, $returnKey);
        $this->photoFixReturnStepKey = '';
        $skipComplete = $this->photoFixReturnSkipsComplete;
        $this->photoFixReturnSkipsComplete = false;

        if ($index === null) {
            return false;
        }

        $this->landOnStepIndex($steps, $index);
        $this->showMissing = false;
        $this->completionMissing = [];

        // BL-168: terug van Afronden-link → opnieuw Afronden-check (bedankt of
        // volgende ontbrekende), zonder beantwoorde stappen opnieuw te tonen.
        // Terug van Wijzigen op het controle-overzicht blijft op het overzicht staan.
        if ($index === count($steps) - 1 && ! $skipComplete) {
            $this->complete();
        }

        return true;
    }

    /**
     * @param  array{
     *     section_key?: string,
     *     section_instance_key?: string|null,
     *     question_key?: string,
     *     kind?: string,
     *     group_question_keys?: list<string>
     * }  $step
     * @return list<array{upload: IntakeUpload, composite: string}>
     */
    private function photoUploadsForStep(array $step): array
    {
        $intake = $this->intake();
        $intake->loadMissing('uploads');
        $entries = [];

        foreach ($this->photoCompositesForStep($step) as $composite) {
            [$questionKey, $instanceKey] = $this->splitComposite($composite);

            foreach ($intake->uploads as $upload) {
                if ($upload->question_key !== $questionKey) {
                    continue;
                }
                if ($instanceKey === null
                    ? $upload->section_instance_key !== null
                    : $upload->section_instance_key !== $instanceKey) {
                    continue;
                }
                $entries[] = [
                    'upload' => $upload,
                    'composite' => $composite,
                ];
            }
        }

        return $entries;
    }

    /**
     * @return array{
     *     key: string,
     *     section_key: string,
     *     section_instance_key: string|null,
     *     question_key: string,
     *     title: string,
     *     section_title: string,
     *     description: string|null,
     *     help_text: string|null,
     *     is_repeatable: bool,
     *     is_required: bool,
     *     kind?: 'question'|'known_summary'|'question_group'|'closing_wishes',
     *     known_items?: list<array{
     *         question_key: string,
     *         section_instance_key: string|null,
     *         label: string,
     *         display_value: string,
     *         prefill_source: string,
     *     }>,
     *     group_key?: string,
     *     group_question_keys?: list<string>,
     *     bundle_question_keys?: list<string>,
     *     sticky_photo_composite?: string|null,
     *     shared_scope?: bool,
     *     shared_target_instances?: list<string>,
     *     share_differs_label?: string,
     *     companion_question_keys?: list<string>,
     *     wish_prompts?: list<string>,
     *     dictation_hint?: bool,
     *     review_page?: bool
     * }|null
     */
    private function currentStep(): ?array
    {
        return $this->resolveDisplayedStep($this->steps());
    }

    /**
     * Resolve the step the customer sees. Prefer stable {@see $activeStepKey}; sync index from it.
     * Never return a different question via a stale {@see $stepIndex} when the key is set but gone.
     *
     * @param  list<array{
     *     key: string,
     *     section_key: string,
     *     section_instance_key: string|null,
     *     question_key: string,
     *     title: string,
     *     section_title: string,
     *     description: string|null,
     *     help_text: string|null,
     *     is_repeatable: bool,
     *     is_required: bool,
     *     kind?: 'question'|'known_summary'|'question_group'|'closing_wishes',
     *     known_items?: list<array{
     *         question_key: string,
     *         section_instance_key: string|null,
     *         label: string,
     *         display_value: string,
     *         prefill_source: string,
     *     }>,
     *     group_key?: string,
     *     group_question_keys?: list<string>,
     *     bundle_question_keys?: list<string>,
     *     sticky_photo_composite?: string|null,
     *     shared_scope?: bool,
     *     shared_target_instances?: list<string>,
     *     share_differs_label?: string,
     *     companion_question_keys?: list<string>,
     *     wish_prompts?: list<string>,
     *     dictation_hint?: bool,
     *     review_page?: bool
     * }>  $steps
     * @return array{
     *     key: string,
     *     section_key: string,
     *     section_instance_key: string|null,
     *     question_key: string,
     *     title: string,
     *     section_title: string,
     *     description: string|null,
     *     help_text: string|null,
     *     is_repeatable: bool,
     *     is_required: bool,
     *     kind?: 'question'|'known_summary'|'question_group'|'closing_wishes',
     *     known_items?: list<array{
     *         question_key: string,
     *         section_instance_key: string|null,
     *         label: string,
     *         display_value: string,
     *         prefill_source: string,
     *     }>,
     *     group_key?: string,
     *     group_question_keys?: list<string>,
     *     bundle_question_keys?: list<string>,
     *     sticky_photo_composite?: string|null,
     *     shared_scope?: bool,
     *     shared_target_instances?: list<string>,
     *     share_differs_label?: string,
     *     companion_question_keys?: list<string>,
     *     wish_prompts?: list<string>,
     *     dictation_hint?: bool,
     *     review_page?: bool
     * }|null
     */
    private function resolveDisplayedStep(array $steps): ?array
    {
        if ($steps === []) {
            $this->stepIndex = 0;
            $this->activeStepKey = '';

            return null;
        }

        if ($this->activeStepKey !== '') {
            $index = app(IntakeStepBuilder::class)->indexForStepKey($steps, $this->activeStepKey);
            if ($index !== null) {
                $this->stepIndex = $index;

                return $steps[$index];
            }

            // Key missing: do not fall back to a drifted index (that is a different question).
            return null;
        }

        $this->clampStepIndex($steps);
        $step = $steps[$this->stepIndex] ?? null;
        if ($step !== null) {
            $this->activeStepKey = $step['key'];
        }

        return $step;
    }

    /**
     * @param  list<array{key: string}>  $steps
     */
    private function displayedStepKey(array $steps): ?string
    {
        if ($this->activeStepKey !== '') {
            return $this->activeStepKey;
        }

        return $steps[$this->stepIndex]['key'] ?? null;
    }

    private function rememberCurrentCursor(): void
    {
        $step = $this->currentStep();
        if ($step === null) {
            return;
        }

        $this->intake()->update([
            'current_section_key' => $step['section_key'],
            'current_question_key' => $step['question_key'],
            'current_section_instance_key' => $step['section_instance_key'],
        ]);
    }

    /**
     * After an answer changes visibility, keep the wizard on the same question when possible.
     * When the active question disappears, compare with the previous step list and move to
     * the first remaining real task after the old step.
     */
    private function realignToActiveStep(): void
    {
        $previousKeys = $this->knownStepKeys;
        $steps = $this->steps();
        if ($steps === []) {
            $this->stepIndex = 0;
            $this->activeStepKey = '';
            $this->knownStepKeys = [];

            return;
        }

        $newKeys = array_map(
            static fn (array $step): string => $step['key'],
            $steps,
        );

        $preferredKey = $this->activeStepKey !== ''
            ? $this->activeStepKey
            : ($previousKeys[$this->stepIndex] ?? ($newKeys[$this->stepIndex] ?? null));

        $targetKey = null;
        $preferredWasKnown = false;

        if (is_string($preferredKey) && in_array($preferredKey, $newKeys, true)) {
            $targetKey = $preferredKey;
            $preferredWasKnown = true;
        } elseif (is_string($preferredKey) && $previousKeys !== []) {
            $oldIndex = array_search($preferredKey, $previousKeys, true);

            if ($oldIndex !== false) {
                $preferredWasKnown = true;
                for ($i = $oldIndex + 1; $i < count($previousKeys); $i++) {
                    if (in_array($previousKeys[$i], $newKeys, true)) {
                        $targetKey = $previousKeys[$i];
                        break;
                    }
                }

                // Geen opvolger ná de verdwenen stap: neem de dichtstbijzijnde
                // eerdere stap die nog bestaat (niet de allerlaatste van de oude lijst).
                if ($targetKey === null) {
                    for ($i = $oldIndex - 1; $i >= 0; $i--) {
                        if (in_array($previousKeys[$i], $newKeys, true)) {
                            $targetKey = $previousKeys[$i];
                            break;
                        }
                    }
                }
            }
        }

        // BL-164: stale knownStepKeys (lijst groeide na ruimtes/prefill) mag nooit
        // naar de laatste overlevende oude key springen → dat zette progressHighWater ≈ 97%.
        if ($targetKey === null && ! $preferredWasKnown) {
            $anchor = min(max(0, $this->stepIndex), max(0, count($newKeys) - 1));
            $targetKey = $newKeys[$anchor] ?? null;
        }

        $index = $targetKey === null
            ? null
            : app(IntakeStepBuilder::class)->indexForStepKey($steps, $targetKey);

        $this->stepIndex = $index ?? min(max(0, $this->stepIndex), count($steps) - 1);
        $this->clampStepIndex($steps);
        $this->syncActiveStepKey($steps);
        $this->knownStepKeys = $newKeys;
        $this->rememberCurrentCursor();
    }

    /**
     * @param  list<array{key: string}>  $steps
     */
    private function syncActiveStepKey(array $steps): void
    {
        $previousKey = $this->activeStepKey;
        $this->activeStepKey = $steps[$this->stepIndex]['key'] ?? '';

        // Sticky step keys are derived from activeStepKey; drop the cached list when it changes
        // so the previous question can leave the wizard after Volgende.
        if ($previousKey !== $this->activeStepKey) {
            $this->resolvedSteps = null;
            $this->resolvedStepsFormSignature = null;
            // BL-187: alleen bij echte stapwissel (niet de eerste landingsstap na mount).
            if ($previousKey !== '' && $this->activeStepKey !== '') {
                $this->dispatch('wizard-scroll-top');
            }
        }
    }

    /**
     * render() leidt de getoonde stap af uit activeStepKey; een losse stepIndex
     * moet die sleutel dus meenemen, anders springt de wizard terug.
     */
    public function updatedStepIndex(mixed $value): void
    {
        $steps = $this->steps();
        $this->clampStepIndex($steps);
        $this->syncActiveStepKey($steps);
    }

    /**
     * @param  list<array{key: string}>  $steps
     */
    private function clampStepIndex(array $steps): void
    {
        if ($steps === []) {
            $this->stepIndex = 0;

            return;
        }

        $this->stepIndex = min(max(0, $this->stepIndex), count($steps) - 1);
    }

    /**
     * When the persisted cursor names a step that is no longer in the list (prefill-skipped
     * after losing forceShowKnown), land on the first unanswered required step instead of
     * the section-start fallback from indexForCursor.
     *
     * @param  list<array{
     *     key: string,
     *     section_key: string,
     *     section_instance_key: string|null,
     *     question_key: string,
     *     title: string,
     *     section_title: string,
     *     description: string|null,
     *     help_text: string|null,
     *     is_repeatable: bool,
     *     is_required: bool,
     *     kind?: 'question'|'known_summary'|'question_group'|'closing_wishes',
     *     known_items?: list<array<string, mixed>>,
     *     group_key?: string,
     *     group_question_keys?: list<string>,
     *     bundle_question_keys?: list<string>,
     *     sticky_photo_composite?: string|null,
     *     shared_scope?: bool,
     *     shared_target_instances?: list<string>,
     *     share_differs_label?: string,
     *     companion_question_keys?: list<string>,
     *     wish_prompts?: list<string>,
     *     dictation_hint?: bool,
     *     review_page?: bool
     * }>  $steps
     */
    private function clampResumeWhenCursorMissing(
        array $steps,
        ?string $sectionKey,
        ?string $questionKey,
        ?string $sectionInstanceKey,
    ): void {
        if ($questionKey === null || $questionKey === '') {
            return;
        }

        if (app(IntakeStepBuilder::class)->indexForExactCursor(
            $steps,
            $sectionKey,
            $questionKey,
            $sectionInstanceKey,
        ) !== null) {
            return;
        }

        $firstMissing = $this->indexOfFirstUnsatisfiedRequired($steps);
        if ($firstMissing !== null) {
            $this->stepIndex = $firstMissing;
        }
    }

    /**
     * @param  list<array{
     *     key: string,
     *     section_key: string,
     *     section_instance_key: string|null,
     *     question_key: string,
     *     title: string,
     *     section_title: string,
     *     description: string|null,
     *     help_text: string|null,
     *     is_repeatable: bool,
     *     is_required: bool,
     *     kind?: 'question'|'known_summary'|'question_group'|'closing_wishes',
     *     known_items?: list<array<string, mixed>>,
     *     group_key?: string,
     *     group_question_keys?: list<string>,
     *     bundle_question_keys?: list<string>,
     *     sticky_photo_composite?: string|null,
     *     shared_scope?: bool,
     *     shared_target_instances?: list<string>,
     *     share_differs_label?: string,
     *     companion_question_keys?: list<string>,
     *     wish_prompts?: list<string>,
     *     dictation_hint?: bool,
     *     review_page?: bool
     * }>  $steps
     */
    private function indexOfFirstUnsatisfiedRequired(array $steps): ?int
    {
        foreach ($steps as $index => $step) {
            if (! $this->stepRequiredSatisfied($step)) {
                return $index;
            }
        }

        return null;
    }

    /**
     * Eerste verplichte open catch-up-stap strikt vóór $beforeIndex (N30).
     * Alleen keys in catchUpQuestionKeys (gezet bij foto-invalidate).
     *
     * @param  list<array<string, mixed>>  $steps
     */
    private function indexOfFirstUnsatisfiedRequiredBefore(array $steps, int $beforeIndex): ?int
    {
        if ($this->catchUpQuestionKeys === []) {
            return null;
        }

        $limit = min($beforeIndex, count($steps));
        for ($index = 0; $index < $limit; $index++) {
            $step = $steps[$index] ?? null;
            if (! is_array($step)) {
                continue;
            }
            $questionKey = $step['question_key'] ?? null;
            if (! is_string($questionKey) || ! isset($this->catchUpQuestionKeys[$questionKey])) {
                continue;
            }
            if (! $this->stepRequiredSatisfied($step)) {
                return $index;
            }
            // Vraag is weer beantwoord — catch-up-markering mag weg.
            unset($this->catchUpQuestionKeys[$questionKey]);
        }

        return null;
    }

    private function clearProgressExtraNote(): void
    {
        $this->progressExtraNote = '';
        $this->progressExtraNoteUploadIds = [];
    }

    private function clearProgressExtraNoteIfRelatedToUpload(int $uploadId): void
    {
        if ($this->progressExtraNoteUploadIds === [] || in_array($uploadId, $this->progressExtraNoteUploadIds, true)) {
            $this->clearProgressExtraNote();
        }
    }

    private function clearPhotoFeedbackForComposite(string $composite): void
    {
        $this->photoHint[$composite] = null;
        $this->photoHintScope[$composite] = null;
    }

    /**
     * @param  list<int>  $uploadIds
     * @param  list<string>  $hints
     */
    private function storeScopedPhotoHint(string $composite, array $uploadIds, array $hints): void
    {
        $uploadIds = array_values(array_unique(array_map(
            static fn (int $id): int => $id,
            $uploadIds,
        )));

        if ($hints === [] || $uploadIds === []) {
            $this->clearPhotoFeedbackForComposite($composite);

            return;
        }

        $token = $this->analysisTokenForUploadIds($uploadIds);
        $this->photoHint[$composite] = implode(' ', array_values(array_unique($hints)));
        $this->photoHintScope[$composite] = [
            'upload_ids' => $uploadIds,
            'analysis_token' => $token,
        ];
    }

    /**
     * @param  Collection<int, IntakeUpload>  $uploads
     */
    private function scopedPhotoHintMessage(string $composite, Collection $uploads): ?string
    {
        $message = $this->photoHint[$composite] ?? null;
        $scope = $this->photoHintScope[$composite] ?? null;

        if (! is_string($message) || $message === '' || ! is_array($scope)) {
            return null;
        }

        $scopedIds = $scope['upload_ids'] ?? null;
        $scopedToken = $scope['analysis_token'] ?? null;

        if (! is_array($scopedIds) || ! is_string($scopedToken) || $scopedToken === '') {
            $this->clearPhotoFeedbackForComposite($composite);

            return null;
        }

        /** @var list<int> $activeIds */
        $activeIds = $uploads->pluck('id')->map(static fn ($id): int => (int) $id)->sort()->values()->all();
        $scopedSorted = array_values(array_unique(array_map(
            static fn (mixed $id): int => (int) $id,
            $scopedIds,
        )));
        sort($scopedSorted);

        if ($activeIds !== $scopedSorted) {
            $this->clearPhotoFeedbackForComposite($composite);

            return null;
        }

        if ($this->analysisTokenForUploadIds($activeIds) !== $scopedToken) {
            $this->clearPhotoFeedbackForComposite($composite);

            return null;
        }

        return $message;
    }

    /**
     * Stable fingerprint of the active upload set + their analysis/usability outcome (BL-131).
     *
     * @param  list<int>  $uploadIds
     */
    private function analysisTokenForUploadIds(array $uploadIds): string
    {
        if ($uploadIds === []) {
            return '';
        }

        $uploads = IntakeUpload::query()
            ->where('intake_id', $this->intake()->id)
            ->whereIn('id', $uploadIds)
            ->orderBy('id')
            ->get();

        $parts = [];

        foreach ($uploads as $upload) {
            $timings = is_array($upload->processing_timings) ? $upload->processing_timings : [];
            $correlation = is_string($timings['correlation_id'] ?? null)
                ? (string) $timings['correlation_id']
                : '';
            $verdictEnum = $upload->usability_verdict;
            $verdict = $verdictEnum instanceof PhotoUsabilityVerdict
                ? $verdictEnum->value
                : '';
            $assessment = is_array($upload->content_assessment)
                ? json_encode($upload->content_assessment, JSON_THROW_ON_ERROR)
                : '';

            $parts[] = $upload->id.'|'.$correlation.'|'.$verdict.'|'.hash('xxh3', $assessment);
        }

        return hash('xxh3', implode(';', $parts));
    }

    public function recordNetworkUploadTiming(int $uploadId, int $ms): void
    {
        if ($ms < 0 || $uploadId <= 0) {
            return;
        }

        $upload = IntakeUpload::query()
            ->where('intake_id', $this->intake()->id)
            ->find($uploadId);

        if (! $upload instanceof IntakeUpload) {
            return;
        }

        app(AiTraceRecorder::class)->recordNetworkUploadMs($upload, $ms);
    }

    private function rememberStoredUpload(IntakeUpload $upload): void
    {
        $this->dispatch('ai-upload-stored', uploadId: $upload->id);
    }

    private function correlationIdForUpload(IntakeUpload $upload): string
    {
        return app(AiTraceRequestIdResolver::class)->resolveCorrelationIdForUpload($upload);
    }

    private function latestUploadCorrelationId(string $questionKey, ?string $instanceKey): ?string
    {
        if ($questionKey === 'fusebox_photo') {
            $upload = IntakeUpload::query()
                ->where('intake_id', $this->intake()->id)
                ->whereIn('question_key', ['fusebox_photo', 'fusebox_photo_extra'])
                ->whereNull('section_instance_key')
                ->latest('id')
                ->first();

            return $upload instanceof IntakeUpload ? $this->correlationIdForUpload($upload) : null;
        }

        $query = IntakeUpload::query()
            ->where('intake_id', $this->intake()->id)
            ->where('question_key', $questionKey)
            ->latest('id');

        if ($instanceKey === null) {
            $query->whereNull('section_instance_key');
        } else {
            $query->where('section_instance_key', $instanceKey);
        }

        $upload = $query->first();

        return $upload instanceof IntakeUpload
            ? $this->correlationIdForUpload($upload)
            : null;
    }

    /**
     * @param  list<array<string, mixed>>  $steps
     */
    private function countDoneSteps(array $steps): int
    {
        $done = 0;

        foreach ($steps as $index => $step) {
            if ($this->stepCountsAsDone($step, $index)) {
                $done++;
            }
        }

        return $done;
    }

    /**
     * Customer-facing bar % follows the same step list as "Vraag X van Y" (BL-123):
     * done steps / total visible steps. Passed/skipped steps and answered steps
     * (including "Weet ik niet") count as done. 100% only after afronden.
     * High-water keeps the bar from dropping when the list grows mid-session.
     * BL-164: never raise high-water into the “bijna klaar”-zone while required
     * steps (e.g. room photos) are still open — a stale stepIndex spike must not lock ~97%.
     *
     * @param  list<array<string, mixed>>  $steps
     */
    private function resolveStepProgressPercent(array $steps): int
    {
        if ($this->completed) {
            return 100;
        }

        // M2: bij schilders volgt de balk de huidige stap, ook na Vorige.
        // Latere, al beantwoorde stappen en de high-water tellen dan niet mee.
        if (! $this->isAircoTemplate()) {
            return $this->schildersProgressForCurrentStep($steps);
        }

        $raw = $this->computeRawStepProgressPercent($steps);
        $raw = min($raw, $this->progressCapWithOpenRequired($steps));
        if ($raw > $this->progressHighWater) {
            $this->progressHighWater = $raw;
        }

        return $this->progressHighWater;
    }

    /**
     * Cap progress while required steps remain unanswered so a spurious high
     * stepIndex cannot lock the high-water near 100% (BL-164). Mid-wizard
     * stepIndex progress stays untouched; only the “bijna klaar” zone (≥90%)
     * is blocked while required work (e.g. room photos) is still open.
     *
     * @param  list<array<string, mixed>>  $steps
     */
    private function progressCapWithOpenRequired(array $steps): int
    {
        foreach ($steps as $step) {
            if (! ($step['is_required'] ?? false)) {
                continue;
            }
            $kind = $step['kind'] ?? 'question';
            if ($kind === 'known_summary' || $kind === 'closing_wishes') {
                continue;
            }
            if ($this->stepHasPersistedAnswer($step)) {
                continue;
            }

            // Hard ceiling under ~90% while any required step lacks an answer.
            return 89;
        }

        return 99;
    }

    /**
     * Stabiele “Vraag X van Y”: ordinals alleen bij tonen, aaneengesloten (geen gaten als
     * een tussenstap wegvalt); totaal volgt de live lijst (mag stabiel omlaag).
     * “van N” pas als ruimtes/known-summary bekend zijn.
     *
     * @param  list<array<string, mixed>>  $steps
     * @param  array<string, mixed>|null  $step
     * @return array{number: int, total: int, total_ready: bool}
     */
    private function resolveStableStepDisplay(array $steps, ?array $step, int $displayIndex): array
    {
        $liveTotal = count($steps);
        $this->markStepCounterReadyIfPossible($steps);
        $this->pruneStepDisplayOrdinals($steps);

        if ($this->completed) {
            $total = max(1, $liveTotal, $this->stepOrdinalSeq);

            return [
                'number' => $total,
                'total' => $total,
                'total_ready' => true,
            ];
        }

        $number = max(1, $displayIndex + 1);
        if (is_array($step)) {
            $key = (string) ($step['key'] ?? '');
            if ($key !== '') {
                if (! isset($this->stepDisplayOrdinals[$key])) {
                    // Opeenvolgend na prune: geen max(displayIndex+1) — dat sprong over
                    // weggevallen tussenstappen (25 → 27 terwijl 26 nooit zichtbaar was).
                    $candidate = $this->stepOrdinalSeq + 1;
                    $this->stepDisplayOrdinals[$key] = $candidate;
                    $this->stepOrdinalSeq = $candidate;
                }
                $number = $this->stepDisplayOrdinals[$key];
            }
        }

        // Totaal mag mee omlaag als de live lijst krimpt (niet star high-water).
        $this->stepTotalHighWater = max($liveTotal, $this->stepOrdinalSeq, $number);

        return [
            'number' => max(1, $number),
            'total' => max(1, $this->stepTotalHighWater),
            'total_ready' => $this->stepCounterTotalReady,
        ];
    }

    /**
     * Gooi ordinals weg voor stappen die niet meer in de live lijst staan, zodat het
     * volgende nummer het gat kan hergebruiken (25 → 26 i.p.v. 25 → 27).
     *
     * @param  list<array<string, mixed>>  $steps
     */
    private function pruneStepDisplayOrdinals(array $steps): void
    {
        if ($this->stepDisplayOrdinals === []) {
            $this->stepOrdinalSeq = 0;

            return;
        }

        $liveKeys = [];
        foreach ($steps as $candidate) {
            $key = $candidate['key'] ?? null;
            if (is_string($key) && $key !== '') {
                $liveKeys[$key] = true;
            }
        }

        $this->stepDisplayOrdinals = array_intersect_key($this->stepDisplayOrdinals, $liveKeys);
        $this->stepOrdinalSeq = $this->stepDisplayOrdinals === []
            ? 0
            : (int) max($this->stepDisplayOrdinals);
    }

    /**
     * @param  list<array<string, mixed>>  $steps
     */
    private function markStepCounterReadyIfPossible(array $steps): void
    {
        if ($this->stepCounterTotalReady) {
            return;
        }

        foreach ($steps as $candidate) {
            if (($candidate['kind'] ?? '') === 'known_summary') {
                $this->stepCounterTotalReady = true;

                return;
            }

            $instance = $candidate['section_instance_key'] ?? null;
            if (($candidate['section_key'] ?? '') === 'rooms'
                && is_string($instance)
                && (str_starts_with($instance, 'room-') || $instance === SharedRoomAnswers::SCOPE_INSTANCE)) {
                $this->stepCounterTotalReady = true;

                return;
            }
        }
    }

    /**
     * Voortgang van een schildersopname op basis van de huidige stap.
     * Stappen vóór de huidige tellen mee; de huidige stap alleen als die al een antwoord heeft.
     * Stappen ná de huidige tellen niet mee, zodat Vorige de balk terugzet.
     *
     * @param  list<array<string, mixed>>  $steps
     */
    private function schildersProgressForCurrentStep(array $steps): int
    {
        $total = count($steps);
        if ($total === 0) {
            return 0;
        }

        // E21: percentage volgt alleen de stappositie, zodat dezelfde stap
        // vóór invullen, na invullen en na Vorige hetzelfde percentage toont.
        $position = max(0, min($this->stepIndex, $total));

        // URC-2: een al geaccepteerde toestemmingsstap valt uit de lijst (zie
        // IntakeStepBuilder), waardoor dezelfde stap via Wijzigen een hoger % kreeg.
        // Tel die stap virtueel mee op zijn vaste plek vóór de waarheidsverklaring.
        if ($this->isSchildersTemplate() && $this->acceptedConsentStepIsHidden($steps)) {
            $anchor = null;
            foreach ($steps as $index => $candidate) {
                if (($candidate['question_key'] ?? null) === 'truth_confirmation') {
                    $anchor = $index;
                    break;
                }
            }
            $anchor ??= $total;
            $total++;
            if ($this->stepIndex >= $anchor) {
                $position++;
            }
        }

        return max(0, min(99, (int) round(($position / $total) * 100)));
    }

    /**
     * @param  list<array<string, mixed>>  $steps
     */
    private function acceptedConsentStepIsHidden(array $steps): bool
    {
        foreach ($steps as $candidate) {
            if (($candidate['question_key'] ?? null) === 'privacy_consent') {
                return false;
            }
        }

        $answer = $this->intake()->answers->first(
            static fn ($row): bool => $row->question_key === 'privacy_consent'
                && $row->section_instance_key === null,
        );

        return is_array($answer?->value) && ($answer->value['bool'] ?? false) === true;
    }

    /**
     * @param  list<array<string, mixed>>  $steps
     */
    private function computeRawStepProgressPercent(array $steps): int
    {
        $total = count($steps);

        if ($total === 0) {
            return 0;
        }

        $done = $this->countDoneSteps($steps);
        $percent = (int) round(($done / $total) * 100);

        // 100% is reserved for a completed customer part (afronden).
        return max(0, min(99, $percent));
    }

    /**
     * @param  array<string, mixed>  $step
     */
    private function stepCountsAsDone(array $step, int $index): bool
    {
        // Already left this step (answered or optional skip via Volgende).
        if ($index < $this->stepIndex) {
            return true;
        }

        if (($step['kind'] ?? 'question') === 'known_summary') {
            return false;
        }

        return $this->stepHasPersistedAnswer($step);
    }

    /**
     * @param  array<string, mixed>  $step
     */
    private function stepHasPersistedAnswer(array $step): bool
    {
        $questionKey = (string) ($step['question_key'] ?? '');
        if ($questionKey === '' || $questionKey === '_known_summary') {
            return false;
        }

        $question = app(IntakeStepBuilder::class)->questionForStep(
            $this->version(),
            (string) ($step['section_key'] ?? ''),
            $questionKey,
        );

        if (! $question instanceof IntakeQuestion) {
            return false;
        }

        $instanceKey = $step['section_instance_key'] ?? null;
        $instanceKey = is_string($instanceKey) ? $instanceKey : null;
        $composite = VisibilityResolver::compositeKey($questionKey, $instanceKey);
        $intake = $this->intake();
        $intake->loadMissing(['answers', 'uploads']);

        if ($question->type === QuestionType::Photo) {
            // Foto telt pas mee na opgeslagen + geaccepteerde/goedgekeurde beoordeling.
            return PhotoContentSatisfaction::isSatisfied($intake, $questionKey, $instanceKey);
        }

        $answer = $intake->answers->first(
            static function ($row) use ($questionKey, $instanceKey): bool {
                if ($row->question_key !== $questionKey) {
                    return false;
                }

                return $instanceKey === null
                    ? $row->section_instance_key === null
                    : $row->section_instance_key === $instanceKey;
            },
        );

        $value = is_array($answer?->value) ? $answer->value : null;

        // Also accept an unsaved-but-hydrated form value for the active step.
        if ($value === null && isset($this->form[$composite]) && is_array($this->form[$composite])) {
            $value = $this->form[$composite];
        }

        return app(AnswerValueReader::class)->isFilled($value, $question->type);
    }

    private function temporaryUploadLooksLikePhoto(TemporaryUploadedFile $file): bool
    {
        $mime = strtolower((string) $file->getMimeType());
        if (str_starts_with($mime, 'image/')) {
            return true;
        }

        $extension = strtolower((string) $file->getClientOriginalExtension());

        return in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'heic', 'heif'], true);
    }

    private function persistFollowUpStepIndex(): void
    {
        if (! $this->followUpMode || $this->followUpRoundId <= 0) {
            return;
        }

        $round = $this->followUpRound();
        $item = $round->items->get($this->followUpStepIndex);
        if (! $item instanceof IntakeFollowUpItem) {
            return;
        }

        session([
            $this->followUpStepSessionKey($round->id) => $item->id,
        ]);
    }

    private function restoreFollowUpStepIndex(IntakeFollowUpRound $round): void
    {
        $savedItemId = session($this->followUpStepSessionKey($round->id));
        if (! is_numeric($savedItemId)) {
            return;
        }

        $index = $round->items->values()->search(
            static fn (IntakeFollowUpItem $item): bool => $item->id === (int) $savedItemId,
        );

        if ($index === false) {
            return;
        }

        $this->followUpStepIndex = (int) $index;
    }

    private function followUpStepSessionKey(int $roundId): string
    {
        return 'follow_up_active_item.'.$roundId;
    }
}
