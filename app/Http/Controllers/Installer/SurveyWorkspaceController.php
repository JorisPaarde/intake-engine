<?php

declare(strict_types=1);

namespace App\Http\Controllers\Installer;

use App\Domains\AI\Actions\SuggestInstallerPhotoObservations;
use App\Domains\AI\Actions\SynthesizePipeRoute;
use App\Domains\AI\Jobs\DeriveIntentFromRequestJob;
use App\Domains\AI\Jobs\SynthesizeSurveyDossierJob;
use App\Domains\AI\Support\PhotoSubject;
use App\Domains\Intake\Actions\AddPipeRoutePhoto;
use App\Domains\Intake\Actions\ApprovePipeRoute;
use App\Domains\Intake\Actions\CompleteInstallerSurvey;
use App\Domains\Intake\Actions\ConfirmInstallerObservation;
use App\Domains\Intake\Actions\CreateCustomerContributionRequest;
use App\Domains\Intake\Actions\DecideAircoConnection;
use App\Domains\Intake\Actions\RecordInstallationOutcome;
use App\Domains\Intake\Actions\SaveInstallerObservation;
use App\Domains\Intake\Actions\SendCustomerFollowUpRequest;
use App\Domains\Intake\Actions\StartPipeRouteSession;
use App\Domains\Intake\Actions\StoreInstallerDossierUpload;
use App\Domains\Intake\Models\AircoConnection;
use App\Domains\Intake\Models\AircoInstallationOption;
use App\Domains\Intake\Models\AircoPlacementOption;
use App\Domains\Intake\Models\AircoRoom;
use App\Domains\Intake\Models\ContributionTask;
use App\Domains\Intake\Models\DossierRecord;
use App\Domains\Intake\Models\DossierSubject;
use App\Domains\Intake\Models\InstallationOutcome;
use App\Domains\Intake\Models\Intake;
use App\Domains\Intake\Models\PipeRouteSession;
use App\Domains\Intake\Services\AircoSurveyService;
use App\Domains\Intake\Services\DecisionReadinessService;
use App\Domains\Intake\Services\DossierManager;
use App\Domains\Intake\Services\DossierOverviewBuilder;
use App\Domains\Intake\Services\ExternalFactPresenter;
use App\Domains\Intake\Services\InstallationOptionPreferenceService;
use App\Domains\Intake\Services\InstallerPhotoGalleryBuilder;
use App\Domains\Intake\Services\RefreshStoredIntakeReport;
use App\Domains\Intake\Support\ConnectionRouteDecisionPresenter;
use App\Domains\Intake\Support\ContributionSubjectLinker;
use App\Domains\Intake\Support\CustomerFacingTaskText;
use App\Domains\Intake\Support\CustomerTaskAvailability;
use App\Domains\Intake\Support\PhotoUploadLimits;
use App\Enums\AircoConfigurationType;
use App\Enums\AircoConnectionStatus;
use App\Enums\AircoConnectionType;
use App\Enums\AircoOptionStatus;
use App\Enums\AircoPlacementType;
use App\Enums\ContributionTaskStatus;
use App\Enums\CustomerLinkMailResult;
use App\Enums\DossierRecordStatus;
use App\Enums\FollowUpItemType;
use App\Enums\InstallationProposalDelta;
use App\Enums\InstallationSiteVisitReason;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class SurveyWorkspaceController extends Controller
{
    public function show(
        Request $request,
        Intake $intake,
        DossierManager $dossierManager,
        DossierOverviewBuilder $overviewBuilder,
        ExternalFactPresenter $externalFactPresenter,
        InstallerPhotoGalleryBuilder $photoGalleryBuilder,
        InstallationOptionPreferenceService $preferenceService,
    ): View {
        $this->authorize('view', $intake);
        $dossierManager->initialize($intake);
        $intake->load([
            'company',
            'dossierSubjects.records.evidenceLinks',
            'dossierSubjects.evidenceLinks',
            'aircoRooms.placements',
            'aircoPlacements.room',
            'aircoInstallationOptions.placements.room',
            'aircoInstallationOptions.connections.fromPlacement',
            'aircoInstallationOptions.connections.toPlacement',
            'aircoInstallationOptions.connections.routeSession.segments.upload',
            'contributionTasks.followUpItem.uploads',
            'contributionTasks.subject',
            'followUpRounds.items.uploads',
            'answers',
            'uploads',
            'outcome',
        ]);

        $demoScenarioLoaded = $intake->is_demo
            && $intake->activityEvents()
                ->where('event', 'demo_scenario_loaded')
                ->exists();

        $customerTaskDrafts = $this->sessionCustomerTaskDrafts($request);
        $customerTaskDraft = $customerTaskDrafts[0] ?? null;

        return view('installer.intakes.workspace', [
            'intake' => $intake,
            'dossier' => $overviewBuilder->build($intake),
            'externalData' => $externalFactPresenter->present($intake),
            'photoGroups' => $photoGalleryBuilder->handle($intake),
            'placementTypes' => AircoPlacementType::cases(),
            'configurationTypes' => AircoConfigurationType::cases(),
            'connectionTypes' => AircoConnectionType::cases(),
            'connectionStatuses' => AircoConnectionStatus::cases(),
            'followUpTypes' => $this->manualFollowUpTypes(),
            'siteVisitReasons' => InstallationSiteVisitReason::forTemplate($intake->templateKey()),
            'proposalDeltas' => InstallationProposalDelta::cases(),
            'demoScenarioLoaded' => $demoScenarioLoaded,
            'customerTaskDraft' => $customerTaskDraft,
            'customerTaskDrafts' => $customerTaskDrafts,
            'preferenceState' => $preferenceService->workspaceState($intake),
        ]);
    }

    public function prepareContribution(
        Request $request,
        Intake $intake,
        ContributionSubjectLinker $subjectLinker,
    ): RedirectResponse {
        $this->authorize('update', $intake);

        // Schilders: geen klanttaak zolang de klant de hoofdopname nog doet (BL-186, M4).
        $blockedReason = CustomerTaskAvailability::blockedReason($intake);
        if ($blockedReason !== null) {
            return redirect()
                ->to(route('intakes.workspace', $intake).'#demo-customer-task')
                ->withErrors(['contribution_items' => $blockedReason]);
        }

        $data = $request->validate([
            'type' => ['required', Rule::enum(FollowUpItemType::class)],
            'prompt' => ['required', 'string', 'max:500'],
            'decision_area_key' => [
                'nullable',
                'in:request,capacity,placement,refrigerant,condensate,power,cost_risks,quote',
            ],
            'dossier_subject_id' => ['nullable', 'integer'],
            'photo_task_subtype' => ['nullable', 'string', Rule::in(['auto', ...PhotoSubject::PHOTO_TASK_SUBTYPES])],
        ], [
            'type.required' => 'Kies een type opdracht (tekst, foto of document).',
            'prompt.required' => 'Schrijf wat de klant moet doen.',
            'prompt.max' => 'Houd de opdracht kort (maximaal 500 tekens).',
            'decision_area_key.in' => 'Kies een geldig onderdeel van de opname.',
            'photo_task_subtype.in' => 'Ongeldig fototype voor de klanttaak.',
        ], [
            'type' => 'type opdracht',
            'prompt' => 'opdrachttekst',
        ]);

        $resolvedSubjectId = $subjectLinker->resolve(
            $intake,
            $data['dossier_subject_id'] ?? null,
            $data['decision_area_key'] ?? null,
        );

        $draft = [
            'type' => $data['type'] instanceof FollowUpItemType
                ? $data['type']->value
                : (string) $data['type'],
            'prompt' => CustomerFacingTaskText::ensureCustomerFacing(trim((string) $data['prompt'])),
            'decision_area_key' => $data['decision_area_key'] ?? null,
            'dossier_subject_id' => $resolvedSubjectId,
        ];
        if (isset($data['photo_task_subtype']) && is_string($data['photo_task_subtype']) && $data['photo_task_subtype'] !== '') {
            $draft['photo_task_subtype'] = $data['photo_task_subtype'];
        }

        if ($draft['prompt'] === '') {
            return redirect()
                ->to(route('intakes.workspace', $intake).'#demo-customer-task')
                ->withErrors([
                    'contribution_items' => 'Schrijf een begrijpelijke opdracht voor de klant (geen interne installateurstekst).',
                ]);
        }

        $maxItems = (int) config('intake.follow_up.max_items_per_round', 5);
        $drafts = $this->sessionCustomerTaskDrafts($request);
        $fingerprint = $this->customerTaskDraftFingerprint($draft);
        $replaced = false;

        foreach ($drafts as $index => $existing) {
            if ($this->customerTaskDraftFingerprint($existing) === $fingerprint) {
                $drafts[$index] = $draft;
                $replaced = true;
                break;
            }
        }

        if (! $replaced) {
            if (count($drafts) >= $maxItems) {
                return redirect()
                    ->to(route('intakes.workspace', $intake).'#demo-customer-task')
                    ->withErrors([
                        'contribution_items' => "Je conceptlijst heeft al {$maxItems} taken. Verstuur of pas ze aan vóór je er meer toevoegt.",
                    ])
                    ->with('customer_task_drafts', $drafts);
            }

            $drafts[] = $draft;
        }

        $request->session()->put('customer_task_drafts', $drafts);
        $request->session()->forget('customer_task_draft');

        $count = count($drafts);
        $status = $replaced
            ? 'Concepttaak bijgewerkt. Controleer de klanttekst en verstuur daarna de ronde.'
            : ($count === 1
                ? 'Concepttaak toegevoegd. Controleer de klanttekst. Voeg desgewenst meer taken toe en verstuur daarna één ronde.'
                : "Concepttaak toegevoegd ({$count} in deze ronde). Controleer de klantteksten en verstuur daarna.");

        return redirect()
            ->to(route('intakes.workspace', $intake).'#demo-customer-task')
            ->with('status', $status);
    }

    /** @return list<FollowUpItemType> */
    private function manualFollowUpTypes(): array
    {
        $types = [];
        foreach (FollowUpItemType::cases() as $type) {
            if ($type === FollowUpItemType::Choice) {
                continue;
            }
            $types[] = $type;
        }

        return $types;
    }

    public function storeRoom(
        Request $request,
        Intake $intake,
        AircoSurveyService $aircoSurvey,
    ): RedirectResponse {
        $this->authorize('update', $intake);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'use_type' => ['nullable', 'in:bedroom,living_room,office,attic,other'],
            'length_m' => ['nullable', 'numeric', 'between:0.5,100'],
            'width_m' => ['nullable', 'numeric', 'between:0.5,100'],
            'height_m' => ['nullable', 'numeric', 'between:1.5,10'],
            'area_m2' => ['nullable', 'numeric', 'between:1,500'],
        ]);
        $aircoSurvey->createRoom($intake, $this->user($request), $data);

        return $this->back($intake, 'Ruimte toegevoegd.');
    }

    public function updateRoom(
        Request $request,
        Intake $intake,
        AircoRoom $room,
        AircoSurveyService $aircoSurvey,
    ): RedirectResponse {
        $this->authorize('update', $intake);
        abort_unless($room->intake_id === $intake->id, 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'use_type' => ['nullable', 'in:bedroom,living_room,office,attic,other'],
            'length_m' => ['nullable', 'numeric', 'between:0.5,100'],
            'width_m' => ['nullable', 'numeric', 'between:0.5,100'],
            'height_m' => ['nullable', 'numeric', 'between:1.5,10'],
            'area_m2' => ['nullable', 'numeric', 'between:1,500'],
        ]);
        $aircoSurvey->updateRoom($intake, $this->user($request), $room, $data);

        return $this->back($intake, 'Ruimte bijgewerkt.', 'room-'.$room->id);
    }

    public function confirmRoomScope(
        Request $request,
        Intake $intake,
        AircoRoom $room,
        AircoSurveyService $aircoSurvey,
    ): RedirectResponse {
        $this->authorize('update', $intake);
        abort_unless($room->intake_id === $intake->id, 404);
        $aircoSurvey->confirmRoomExistingInstallation($intake, $this->user($request), $room);

        return $this->back($intake, 'Bestaande installatie blijft: ruimte telt niet mee als ontbrekend.', 'room-'.$room->id);
    }

    public function clearRoomScope(
        Request $request,
        Intake $intake,
        AircoRoom $room,
        AircoSurveyService $aircoSurvey,
    ): RedirectResponse {
        $this->authorize('update', $intake);
        abort_unless($room->intake_id === $intake->id, 404);
        $aircoSurvey->clearRoomScopeConfirmation($intake, $this->user($request), $room);

        return $this->back($intake, 'Bevestiging ongedaan gemaakt.', 'room-'.$room->id);
    }

    public function syncRoomUnitCoupling(
        Request $request,
        Intake $intake,
        AircoRoom $room,
        AircoSurveyService $aircoSurvey,
    ): RedirectResponse {
        $this->authorize('update', $intake);
        abort_unless($room->intake_id === $intake->id, 404);
        $data = $request->validate([
            'indoor_label' => ['required', 'string', 'max:160'],
            'outdoor_placement_id' => [
                'nullable',
                'integer',
                Rule::exists('airco_placement_options', 'id')
                    ->where('intake_id', $intake->id)
                    ->where('type', AircoPlacementType::OutdoorUnit->value),
            ],
            'outdoor_label' => ['nullable', 'string', 'max:160'],
            'configuration_type' => ['required', Rule::enum(AircoConfigurationType::class)],
            'installation_option_id' => [
                'nullable',
                'integer',
                Rule::exists('airco_installation_options', 'id')->where('intake_id', $intake->id),
            ],
        ]);
        $aircoSurvey->syncRoomUnitCoupling($intake, $this->user($request), $room, $data);

        return $this->back($intake, 'Binnen- en buitenunit gekoppeld.');
    }

    public function storePlacement(
        Request $request,
        Intake $intake,
        AircoSurveyService $aircoSurvey,
    ): RedirectResponse {
        $this->authorize('update', $intake);
        $data = $request->validate([
            'airco_room_id' => [
                Rule::requiredIf(fn (): bool => (string) $request->input('type') === AircoPlacementType::IndoorUnit->value),
                'nullable',
                'integer',
                Rule::exists('airco_rooms', 'id')->where('intake_id', $intake->id),
            ],
            'type' => ['required', Rule::enum(AircoPlacementType::class)],
            'label' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:1500'],
            'status' => ['nullable', Rule::enum(AircoOptionStatus::class)],
        ]);
        $placement = $aircoSurvey->createPlacement($intake, $this->user($request), $data);

        return $this->back($intake, $placement->type->label().' toegevoegd.', 'placement-'.$placement->id);
    }

    public function updatePlacement(
        Request $request,
        Intake $intake,
        AircoPlacementOption $placement,
        AircoSurveyService $aircoSurvey,
    ): RedirectResponse {
        $this->authorize('update', $intake);
        abort_unless($placement->intake_id === $intake->id, 404);
        $data = $request->validate([
            'airco_room_id' => [
                Rule::requiredIf(fn (): bool => (string) $request->input('type') === AircoPlacementType::IndoorUnit->value),
                'nullable',
                'integer',
                Rule::exists('airco_rooms', 'id')->where('intake_id', $intake->id),
            ],
            'type' => ['required', Rule::enum(AircoPlacementType::class)],
            'label' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:1500'],
        ]);
        $placement = $aircoSurvey->updatePlacement($intake, $this->user($request), $placement, $data);

        return $this->back($intake, $placement->type->label().' bijgewerkt.', 'placement-'.$placement->id);
    }

    public function storeInstallationOption(
        Request $request,
        Intake $intake,
        AircoSurveyService $aircoSurvey,
    ): RedirectResponse {
        $this->authorize('update', $intake);
        $data = $request->validate([
            'label' => ['required', 'string', 'max:160'],
            'configuration_type' => ['required', Rule::enum(AircoConfigurationType::class)],
            'summary' => ['nullable', 'string', 'max:2000'],
            'cost_impact' => ['nullable', 'in:low,medium,high,unknown'],
            'placement_ids' => ['required', 'array', 'min:2'],
            'placement_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('airco_placement_options', 'id')->where('intake_id', $intake->id),
            ],
        ]);
        $aircoSurvey->createInstallationOption($intake, $this->user($request), $data);

        SynthesizeSurveyDossierJob::dispatchDebounced(($intake->fresh() ?? $intake)->id);

        return $this->back($intake, 'Keuze toegevoegd.');
    }

    public function selectInstallationOption(
        Request $request,
        Intake $intake,
        AircoInstallationOption $option,
        AircoSurveyService $aircoSurvey,
    ): RedirectResponse {
        $this->authorize('update', $intake);
        abort_unless($option->intake_id === $intake->id, 404);
        $aircoSurvey->selectInstallationOption($intake, $this->user($request), $option);

        return $this->back($intake, 'Keuze geselecteerd.');
    }

    public function markInstallationOptionFeasible(
        Request $request,
        Intake $intake,
        AircoInstallationOption $option,
        AircoSurveyService $aircoSurvey,
    ): RedirectResponse {
        $this->authorize('update', $intake);
        abort_unless($option->intake_id === $intake->id, 404);
        $aircoSurvey->markInstallationOptionFeasible($intake, $this->user($request), $option);

        return $this->back($intake, 'Keuze gemarkeerd als haalbaar.');
    }

    public function markInstallationOptionInfeasible(
        Request $request,
        Intake $intake,
        AircoInstallationOption $option,
        AircoSurveyService $aircoSurvey,
    ): RedirectResponse {
        $this->authorize('update', $intake);
        abort_unless($option->intake_id === $intake->id, 404);
        $data = $request->validate([
            'infeasibility_reason' => ['required', 'string', 'max:1000'],
        ], [
            'infeasibility_reason.required' => 'Schrijf kort waarom deze keuze niet haalbaar is.',
        ]);
        $aircoSurvey->markInstallationOptionInfeasible(
            $intake,
            $this->user($request),
            $option,
            $data['infeasibility_reason'],
        );

        return $this->back($intake, 'Keuze gemarkeerd als niet haalbaar.');
    }

    public function requestInstallationPreference(
        Request $request,
        Intake $intake,
        InstallationOptionPreferenceService $preferenceService,
    ): RedirectResponse {
        $this->authorize('update', $intake);
        $result = $preferenceService->requestPreference($intake, $this->user($request));

        return $this->back($intake, $this->contributionMailMessage($result['mail']));
    }

    public function updateConfigurationType(
        Request $request,
        Intake $intake,
        AircoInstallationOption $option,
        AircoSurveyService $aircoSurvey,
    ): RedirectResponse {
        $this->authorize('update', $intake);
        abort_unless($option->intake_id === $intake->id, 404);
        $data = $request->validate([
            'configuration_type' => ['required', Rule::enum(AircoConfigurationType::class)],
        ]);
        $aircoSurvey->updateConfigurationType(
            $intake,
            $this->user($request),
            $option,
            $data['configuration_type'],
        );

        return $this->back($intake, 'Configuratie bijgewerkt.');
    }

    public function storeConnection(
        Request $request,
        Intake $intake,
        AircoInstallationOption $option,
        AircoSurveyService $aircoSurvey,
    ): RedirectResponse {
        $this->authorize('update', $intake);
        $data = $request->validate([
            'type' => ['required', Rule::enum(AircoConnectionType::class)],
            'label' => ['required', 'string', 'max:180'],
            'from_placement_id' => [
                'nullable',
                'integer',
                Rule::exists('airco_placement_options', 'id')->where('intake_id', $intake->id),
            ],
            'to_placement_id' => [
                'nullable',
                'integer',
                Rule::exists('airco_placement_options', 'id')->where('intake_id', $intake->id),
            ],
            'status' => ['required', Rule::enum(AircoConnectionStatus::class)],
            'length_class' => ['nullable', 'in:short,medium,long,unknown'],
            'segments_text' => ['nullable', 'string', 'max:4000'],
            'obstacles_text' => ['nullable', 'string', 'max:3000'],
            'uncertainties_text' => ['nullable', 'string', 'max:3000'],
            'cost_impact' => ['nullable', 'in:low,medium,high,unknown'],
            'confidence' => ['nullable', 'numeric', 'between:0,1'],
        ]);
        $data['segments'] = $this->lines($data['segments_text'] ?? null);
        $data['obstacles'] = $this->lines($data['obstacles_text'] ?? null);
        $data['uncertainties'] = $this->lines($data['uncertainties_text'] ?? null);
        $aircoSurvey->createConnection($intake, $this->user($request), $option, $data);

        return $this->back($intake, 'Technische verbinding toegevoegd.');
    }

    public function storeNote(
        Request $request,
        Intake $intake,
        DossierSubject $subject,
        SaveInstallerObservation $saveObservation,
        RefreshStoredIntakeReport $refreshStoredIntakeReport,
    ): RedirectResponse {
        $this->authorize('update', $intake);
        $this->guardWorkspaceSubject($intake, $subject);
        $data = $request->validate([
            'text' => ['required', 'string', 'max:3000'],
        ]);
        $saveObservation->handle(
            $intake,
            $this->user($request),
            $subject,
            'installer_note.'.Str::lower(Str::ulid()->toBase32()),
            $data['text'],
            'installer_note',
        );

        $fresh = $intake->fresh() ?? $intake;
        DeriveIntentFromRequestJob::dispatch(
            $fresh->id,
            allowExternal: true,
        );
        $refreshStoredIntakeReport->handle($fresh);

        return $this->back($intake, 'Notitie toegevoegd.');
    }

    public function confirmObservation(
        Request $request,
        Intake $intake,
        DossierRecord $record,
        ConfirmInstallerObservation $confirmObservation,
    ): RedirectResponse {
        $this->authorize('update', $intake);
        abort_unless($record->intake_id === $intake->id, 404);
        $data = $request->validate([
            'text' => ['sometimes', 'required', 'string', 'max:3000'],
        ]);
        $adjustedText = array_key_exists('text', $data) ? $data['text'] : null;
        $confirmObservation->handle(
            $intake,
            $this->user($request),
            $record,
            $adjustedText,
        );

        DeriveIntentFromRequestJob::dispatch(
            ($intake->fresh() ?? $intake)->id,
            allowExternal: true,
        );

        return $this->back(
            $intake,
            $adjustedText === null
                ? 'Notitie bevestigd.'
                : 'Notitie aangepast en bevestigd.',
        );
    }

    public function storeEvidence(
        Request $request,
        Intake $intake,
        DossierSubject $subject,
        StoreInstallerDossierUpload $storeUpload,
        StartPipeRouteSession $startRoute,
        AddPipeRoutePhoto $addRoutePhoto,
        SuggestInstallerPhotoObservations $suggestPhotoObservations,
    ): RedirectResponse {
        $this->authorize('update', $intake);
        $this->guardWorkspaceSubject($intake, $subject);

        $maxFiles = max(1, (int) config('intake.uploads.max_files_per_question', 5));

        $data = $request->validate(
            ['route_segment_label' => ['nullable', 'string', 'max:160']],
            [],
            ['route_segment_label' => 'omschrijving'],
        );

        $photos = $this->normalizeInstallerPhotoUploads($request);

        if ($photos === []) {
            throw ValidationException::withMessages([
                'photo' => 'Kies minstens één foto.',
            ]);
        }

        if (count($photos) > $maxFiles) {
            throw ValidationException::withMessages([
                'photo' => 'Je kunt maximaal '.$maxFiles.' foto\'s tegelijk uploaden.',
            ]);
        }

        foreach ($photos as $photo) {
            if (! $photo->isValid()) {
                $uploadError = $photo->getError();
                if (in_array($uploadError, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                    throw ValidationException::withMessages([
                        'photo' => PhotoUploadLimits::tooLargeMessage(),
                    ]);
                }

                throw ValidationException::withMessages([
                    'photo' => 'Kies een geldige foto.',
                ]);
            }

            if (! str_starts_with((string) $photo->getMimeType(), 'image/')
                && ! in_array(strtolower((string) $photo->getClientOriginalExtension()), ['heic', 'heif', 'jpg', 'jpeg', 'png', 'webp'], true)) {
                throw ValidationException::withMessages([
                    'photo' => $photo->getClientOriginalName().' is geen foto en is niet meegenomen.',
                ]);
            }

            PhotoUploadLimits::assertUploadedFileAcceptable($photo);
        }

        $connection = $subject->type === 'airco_connection'
            ? AircoConnection::query()
                ->where('intake_id', $intake->id)
                ->where('dossier_subject_id', $subject->id)
                ->firstOrFail()
            : null;

        $stored = 0;
        $hasSuggestion = false;
        $session = null;
        /** @var list<array{name: string, reason: string|null}> $failures */
        $failures = [];
        $total = count($photos);
        $suggestRan = false;

        foreach ($photos as $photo) {
            $photoName = $photo->getClientOriginalName() ?: 'foto';

            try {
                $upload = $storeUpload->handle(
                    $intake,
                    $this->user($request),
                    $subject,
                    $photo,
                );
                $stored++;

                if ($connection instanceof AircoConnection) {
                    $session ??= $startRoute->handle($intake, $connection);
                    $addRoutePhoto->handle($session, $upload, $data['route_segment_label'] ?? null);
                } elseif (! $suggestRan) {
                    // Narrowest multi-upload option: sync AI only for the first stored
                    // photo in this request (max 5 files). Later photos skip the call.
                    $suggestRan = true;
                    $run = $suggestPhotoObservations->handle($intake, $subject, $upload);
                    if ($run !== null) {
                        $hasSuggestion = DossierRecord::query()
                            ->where('intake_id', $intake->id)
                            ->where('source_type', 'ai')
                            ->where('source_id', $run->id)
                            ->where('status', DossierRecordStatus::Proposed)
                            ->exists();
                    }
                }
            } catch (ValidationException $exception) {
                $reason = $exception->errors()['photo'][0] ?? null;
                $failures[] = [
                    'name' => $photoName,
                    'reason' => is_string($reason) && $reason !== '' ? $reason : null,
                ];
                report($exception);
            } catch (\Throwable $exception) {
                $failures[] = [
                    'name' => $photoName,
                    'reason' => null,
                ];
                report($exception);
            }
        }

        if ($stored === 0) {
            $first = $failures[0] ?? ['name' => 'foto', 'reason' => null];
            $message = $first['reason']
                ?? ($first['name'].' kon niet worden opgeslagen. Probeer het opnieuw.');

            throw ValidationException::withMessages([
                'photo' => $message,
            ]);
        }

        if ($connection instanceof AircoConnection) {
            $message = $stored === 1
                ? 'Foto toegevoegd aan de leidingroute.'
                : $stored.' foto\'s toegevoegd aan de leidingroute.';
        } elseif ($hasSuggestion) {
            $message = $stored === 1
                ? 'Foto opgeslagen. Controleer wat de AI voorstelt.'
                : $stored.' foto\'s opgeslagen. Controleer wat de AI voorstelt.';
        } else {
            $message = $stored === 1
                ? 'Foto opgeslagen bij '.$subject->label.'.'
                : $stored.' foto\'s opgeslagen bij '.$subject->label.'.';
        }

        if ($failures !== []) {
            $parts = [];
            foreach ($failures as $failure) {
                $parts[] = $failure['reason'] !== null
                    ? $failure['name'].': '.$failure['reason']
                    : $failure['name'].' lukte niet. Probeer het opnieuw.';
            }
            $message = $stored.' van '.$total.' foto\'s opgeslagen. '.implode(' ', $parts);
        }

        return $this->back($intake, $message);
    }

    /**
     * Accept both legacy single `photo` and multi `photo[]` uploads.
     *
     * @return list<UploadedFile>
     */
    private function normalizeInstallerPhotoUploads(Request $request): array
    {
        $raw = $request->file('photo');

        if ($raw instanceof UploadedFile) {
            return [$raw];
        }

        if (! is_array($raw) || $raw === []) {
            return [];
        }

        return array_values($raw);
    }

    public function requestContribution(
        Request $request,
        Intake $intake,
        CreateCustomerContributionRequest $createRequest,
        SendCustomerFollowUpRequest $sendRequest,
    ): RedirectResponse {
        $this->authorize('update', $intake);
        $rawItems = $request->input('contribution_items', []);
        $items = is_array($rawItems)
            ? array_values(array_filter($rawItems, static fn (mixed $item): bool => is_array($item) && filled($item['prompt'] ?? null)))
            : [];
        $maxItems = (int) config('intake.follow_up.max_items_per_round', 5);
        $validator = Validator::make(
            ['contribution_items' => $items],
            [
                'contribution_items' => ['required', 'array', 'min:1', 'max:'.$maxItems],
                'contribution_items.*.type' => ['required', Rule::enum(FollowUpItemType::class)],
                'contribution_items.*.repeat_confirmed' => ['sometimes', 'boolean'],
                'contribution_items.*.proposal_id' => ['nullable', 'integer'],
                'contribution_items.*.prompt' => ['required', 'string', 'max:500'],
                'contribution_items.*.decision_area_key' => [
                    'nullable',
                    'in:request,capacity,placement,refrigerant,condensate,power,cost_risks,quote',
                ],
                'contribution_items.*.dossier_subject_id' => ['nullable', 'integer'],
                'contribution_items.*.photo_task_subtype' => [
                    'nullable',
                    'string',
                    Rule::in(['auto', ...PhotoSubject::PHOTO_TASK_SUBTYPES]),
                ],
            ],
            [
                'contribution_items.required' => 'Vul minstens één klantopdracht in. Schrijf wat de klant moet doen.',
                'contribution_items.min' => 'Vul minstens één klantopdracht in. Schrijf wat de klant moet doen.',
                'contribution_items.max' => "Voeg maximaal {$maxItems} klantopdrachten per keer toe.",
                'contribution_items.*.type.required' => 'Kies bij elke opdracht een type (tekst, foto of document).',
                'contribution_items.*.prompt.required' => 'Schrijf bij elke opdracht wat de klant moet doen.',
                'contribution_items.*.prompt.max' => 'Houd elke opdracht kort (maximaal 500 tekens).',
                'contribution_items.*.decision_area_key.in' => 'Kies een geldig onderdeel van de opname, of laat Algemene opname staan.',
                'contribution_items.*.photo_task_subtype.in' => 'Ongeldig fototype voor de klanttaak.',
            ],
            [
                'contribution_items' => 'klantopdrachten',
                'contribution_items.*.type' => 'type opdracht',
                'contribution_items.*.prompt' => 'opdrachttekst',
            ],
        );
        $validated = $validator->validate();
        $this->validatePhotoDraftSubtypes($validated['contribution_items']);
        $items = array_map(static function (array $item): array {
            $item['prompt'] = CustomerFacingTaskText::ensureCustomerFacing(trim((string) $item['prompt']));
            if (isset($item['photo_task_subtype']) && is_string($item['photo_task_subtype']) && $item['photo_task_subtype'] !== '') {
                $item['photo_task_subtype'] = $item['photo_task_subtype'];
            } elseif (array_key_exists('photo_task_subtype', $item)) {
                $item['photo_task_subtype'] = null;
            }

            return $item;
        }, $validated['contribution_items']);
        $items = array_values(array_filter(
            $items,
            static fn (array $item): bool => $item['prompt'] !== '',
        ));

        if ($items === []) {
            throw ValidationException::withMessages([
                'contribution_items' => 'Schrijf een begrijpelijke opdracht voor de klant (geen interne installateurstekst).',
            ]);
        }

        $user = $this->user($request);
        $round = $createRequest->handle($intake, $user, $items);
        $mailResult = $sendRequest->handle($intake->fresh() ?? $intake, $round, $user);
        $request->session()->forget(['customer_task_drafts', 'customer_task_draft']);

        return $this->back($intake, $this->contributionMailMessage($mailResult));
    }

    public function requestQuickContribution(
        Request $request,
        Intake $intake,
        CreateCustomerContributionRequest $createRequest,
        SendCustomerFollowUpRequest $sendRequest,
    ): RedirectResponse {
        $this->authorize('update', $intake);
        $data = $request->validate([
            'type' => ['required', Rule::enum(FollowUpItemType::class)],
            'prompt' => ['required', 'string', 'max:500'],
            'decision_area_key' => [
                'nullable',
                'in:request,capacity,placement,refrigerant,condensate,power,cost_risks,quote',
            ],
            'dossier_subject_id' => ['nullable', 'integer'],
            'photo_task_subtype' => ['nullable', 'string', Rule::in(['auto', ...PhotoSubject::PHOTO_TASK_SUBTYPES])],
        ], [
            'type.required' => 'Kies een type opdracht (tekst, foto of document).',
            'prompt.required' => 'Schrijf wat de klant moet doen.',
            'prompt.max' => 'Houd de opdracht kort (maximaal 500 tekens).',
            'decision_area_key.in' => 'Kies een geldig onderdeel van de opname.',
            'photo_task_subtype.in' => 'Ongeldig fototype voor de klanttaak.',
        ], [
            'type' => 'type opdracht',
            'prompt' => 'opdrachttekst',
        ]);
        $prompt = CustomerFacingTaskText::ensureCustomerFacing(trim((string) $data['prompt']));

        if ($prompt === '') {
            throw ValidationException::withMessages([
                'prompt' => 'Schrijf een begrijpelijke opdracht voor de klant (geen interne installateurstekst).',
            ]);
        }

        $quickItem = [
            'type' => $data['type'],
            'prompt' => $prompt,
            'decision_area_key' => $data['decision_area_key'] ?? null,
            'dossier_subject_id' => $data['dossier_subject_id'] ?? null,
            // "Vraag betere foto" is itself the installer's explicit request to ask again.
            'repeat_confirmed' => true,
        ];
        if (isset($data['photo_task_subtype']) && is_string($data['photo_task_subtype']) && $data['photo_task_subtype'] !== '') {
            $quickItem['photo_task_subtype'] = $data['photo_task_subtype'];
        }

        $user = $this->user($request);
        $round = $createRequest->handle($intake, $user, [$quickItem]);
        $mailResult = $sendRequest->handle($intake->fresh() ?? $intake, $round, $user);
        $request->session()->forget(['customer_task_drafts', 'customer_task_draft']);

        return $this->back($intake, $this->contributionMailMessage($mailResult));
    }

    public function synthesizeRoute(
        Intake $intake,
        PipeRouteSession $session,
        SynthesizePipeRoute $synthesize,
        DecisionReadinessService $readiness,
    ): RedirectResponse {
        $this->authorize('update', $intake);
        abort_unless($session->intake_id === $intake->id, 404);

        $synthesize->handle($session);
        $readiness->recalculate($intake);

        return $this->back($intake, 'Routesegmenten samengevat.');
    }

    public function approveRoute(
        Request $request,
        Intake $intake,
        PipeRouteSession $session,
        ApprovePipeRoute $approve,
        DecisionReadinessService $readiness,
    ): RedirectResponse {
        $this->authorize('update', $intake);
        abort_unless($session->intake_id === $intake->id, 404);
        $approve->handle($session, $this->user($request), true);
        $readiness->recalculate($intake);

        $fragment = $session->airco_connection_id !== null
            ? 'connection-'.$session->airco_connection_id
            : null;

        return $this->back($intake, 'Route en gekoppelde verbinding goedgekeurd.', $fragment);
    }

    public function definePowerRoute(
        Request $request,
        Intake $intake,
        AircoConnection $connection,
        DecisionReadinessService $readiness,
        RefreshStoredIntakeReport $refreshReport,
    ): RedirectResponse {
        $this->authorize('update', $intake);
        abort_unless($connection->intake_id === $intake->id, 404);
        $data = $request->validate([
            'segments_text' => ['required', 'string', 'max:4000'],
        ]);
        $segments = $this->lines($data['segments_text']);
        if ($segments === []) {
            throw ValidationException::withMessages(['segments_text' => 'Beschrijf de stroomroute.']);
        }
        $userId = $this->user($request)->id;
        DB::transaction(function () use ($intake, $connection, $segments, $userId): void {
            Intake::query()->whereKey($intake->id)->lockForUpdate()->firstOrFail();
            $locked = AircoConnection::query()->whereKey($connection->id)->lockForUpdate()->firstOrFail();

            if (! app(ConnectionRouteDecisionPresenter::class)->present($locked)['can_define']) {
                throw ValidationException::withMessages(['segments_text' => 'Deze route is intussen gewijzigd. Beoordeel de huidige route.']);
            }

            $locked->update([
                'segments' => $segments,
                // N71: de onzekerheden hoorden bij het ontbrekende voorstel; de installateursroute vervangt dat.
                'uncertainties' => [],
                'status' => AircoConnectionStatus::Proposed,
                'source_type' => 'installer',
                'source_id' => $userId,
            ]);
        });
        $readiness->recalculate($intake);
        $refreshReport->handle($intake->fresh() ?? $intake);

        return $this->back($intake, 'Stroomroute vastgelegd. Beoordeel de route en keur deze goed.', 'connection-'.$connection->id);
    }

    public function decideConnection(
        Request $request,
        Intake $intake,
        int $connection,
        DecideAircoConnection $decide,
        DecisionReadinessService $readiness,
    ): RedirectResponse {
        $this->authorize('update', $intake);

        $data = $request->validate([
            'decision' => ['required', 'in:approve,site_visit'],
        ], [
            'decision.required' => 'Kies goedkeuren of alleen te zien op locatie.',
            'decision.in' => 'Kies goedkeuren of alleen te zien op locatie.',
        ]);

        // Resolve by id (or successor after AI rebuild) — never 404 on a stale connection.
        $resolved = $decide->handle($intake, $connection, $this->user($request), $data['decision']);
        $readiness->recalculate($intake);

        return $this->back(
            $intake,
            $data['decision'] === 'approve'
                ? 'Route goedgekeurd.'
                : 'Route gemarkeerd als alleen te zien op locatie.',
            'connection-'.$resolved->id,
        );
    }

    public function sendProposedTask(
        Request $request,
        Intake $intake,
        ContributionTask $task,
    ): RedirectResponse {
        $this->authorize('update', $intake);
        abort_unless($task->intake_id === $intake->id, 404);

        abort_unless(($task->meta['source_type'] ?? null) === 'ai', 404);
        if ($request->has('contribution_items')) {
            $data = $request->validate([
                'contribution_items' => ['array', 'max:'.config('intake.follow_up.max_items_per_round', 5)],
                'contribution_items.*' => ['array'],
                'contribution_items.*.type' => ['required', Rule::enum(FollowUpItemType::class)],
                'contribution_items.*.prompt' => ['nullable', 'string', 'max:500'],
                'contribution_items.*.decision_area_key' => ['nullable', 'in:request,capacity,placement,refrigerant,condensate,power,cost_risks,quote'],
                'contribution_items.*.dossier_subject_id' => ['nullable', 'integer'],
                'contribution_items.*.photo_task_subtype' => ['nullable', Rule::in(['auto', ...PhotoSubject::PHOTO_TASK_SUBTYPES])],
                'contribution_items.*.proposal_id' => ['nullable', 'integer'],
            ]);
            $this->validatePhotoDraftSubtypes($data['contribution_items']);
            $request->session()->put('customer_task_drafts', $data['contribution_items']);
            $request->session()->forget('customer_task_draft');
        }

        // Checked after saving the posted concepts so installer edits survive a stale proposal.
        if ($task->status !== ContributionTaskStatus::Proposed) {
            return redirect()
                ->route('intakes.workspace', $intake)
                ->with('status', 'Dit AI-voorstel is intussen bijgewerkt. Controleer de nieuwe taak.');
        }

        // Keep proposal identity separate from installer-controlled concepts, even
        // when their area, subject and photo subtype are identical.
        $drafts = $this->sessionCustomerTaskDrafts($request);
        foreach ($drafts as $draft) {
            if (($draft['proposal_id'] ?? null) === $task->id) {
                return $this->back($intake, 'Dit voorstel staat al in de conceptlijst.', 'demo-customer-task');
            }
        }
        if (count($drafts) >= (int) config('intake.follow_up.max_items_per_round', 5)) {
            return redirect()->to(route('intakes.workspace', $intake).'#demo-customer-task')
                ->withErrors(['contribution_items' => 'De conceptlijst is vol. Controleer eerst de bestaande taken.']);
        }

        $drafts[] = [
            'proposal_id' => $task->id,
            'type' => $task->type->value,
            'prompt' => CustomerFacingTaskText::ensureCustomerFacing((string) $task->prompt),
            'decision_area_key' => $task->decision_area_key,
            'dossier_subject_id' => app(ContributionSubjectLinker::class)->resolve(
                $intake, $task->dossier_subject_id, $task->decision_area_key,
            ),
            'photo_task_subtype' => $task->meta['photo_task_subtype'] ?? 'auto',
        ];
        $request->session()->put('customer_task_drafts', $drafts);
        $request->session()->forget('customer_task_draft');

        return $this->back($intake, 'AI-voorstel toegevoegd. Controleer de conceptlijst en verstuur daarna de ronde.', 'demo-customer-task');
    }

    /** @param array<int, array<string, mixed>> $items */
    private function validatePhotoDraftSubtypes(array $items): void
    {
        foreach ($items as $index => $item) {
            $subtype = $item['photo_task_subtype'] ?? null;
            if (is_string($subtype) && $subtype !== '' && $subtype !== 'auto'
                && ! in_array($subtype, PhotoSubject::photoTaskSubtypesForDecisionArea($item['decision_area_key'] ?? null), true)) {
                throw ValidationException::withMessages([
                    "contribution_items.{$index}.photo_task_subtype" => 'Dit fototype past niet bij het gekozen onderdeel.',
                ]);
            }
        }
    }

    private function contributionMailMessage(CustomerLinkMailResult $mailResult): string
    {
        return match ($mailResult) {
            CustomerLinkMailResult::Sent => 'Klanttaak aangemaakt en gemaild.',
            CustomerLinkMailResult::SkippedDemo => 'Klantweergave geactiveerd. In de demo verstuur ik geen e-mail.',
            CustomerLinkMailResult::SkippedLogMailer => 'Klanttaak aangemaakt. Mail is lokaal uit. Deel de link zelf.',
            CustomerLinkMailResult::Failed => 'Klanttaak aangemaakt, maar mailen mislukte. Deel de link zelf.',
            default => 'Klanttaak aangemaakt.',
        };
    }

    public function complete(
        Request $request,
        Intake $intake,
        CompleteInstallerSurvey $complete,
    ): RedirectResponse {
        $this->authorize('update', $intake);
        $complete->handle($intake, $this->user($request));

        return $this->back($intake, 'Je opnamebijdrage is afgerond; het beslisdossier is opnieuw beoordeeld.');
    }

    public function recordOutcome(
        Request $request,
        Intake $intake,
        RecordInstallationOutcome $recordOutcome,
    ): RedirectResponse {
        $this->authorize('update', $intake);
        $data = $request->validate([
            'result' => ['required', 'in:remote_quote,estimate,site_visit,rejected,installed'],
            'active_installer_minutes' => ['nullable', 'integer', 'between:0,10000'],
            'customer_minutes' => ['nullable', 'integer', 'between:0,10000'],
            'site_visit_occurred' => ['sometimes', 'boolean'],
            'site_visit_reasons' => ['nullable', 'array', 'max:3'],
            'site_visit_reasons.*' => [
                'required',
                'distinct',
                Rule::enum(InstallationSiteVisitReason::class)
                    ->only(InstallationSiteVisitReason::forTemplate($intake->templateKey())),
            ],
            'quote_type' => ['nullable', 'in:remote,estimate,after_site_visit'],
            'installation_surprise' => ['nullable', 'in:none,minor,major'],
            'surprise_notes' => ['nullable', 'string', 'max:3000'],
            'selected_installation_option_id' => [
                'nullable',
                'integer',
                Rule::exists('airco_installation_options', 'id')->where('intake_id', $intake->id),
            ],
            'proposal_assessed' => ['sometimes', 'boolean'],
            'proposal_delta_codes' => ['nullable', 'array', 'max:7'],
            'proposal_delta_codes.*' => ['required', 'distinct', Rule::enum(InstallationProposalDelta::class)],
            'installed_at' => ['nullable', 'date'],
        ]);
        $data['site_visit_occurred'] = $request->boolean('site_visit_occurred');
        $data['proposal_assessed'] = $request->boolean('proposal_assessed');
        $isAircoSurvey = $intake->isAircoSurvey();
        if (! $isAircoSurvey) {
            // Schilders hebben geen installatievoorstel om mee te vergelijken.
            $data['proposal_assessed'] = false;
            $data['proposal_delta_codes'] = [];
            $data['selected_installation_option_id'] = null;
        }
        $outcome = $recordOutcome->handle($intake, $this->user($request), $data);

        return $this->back($intake, $this->outcomeStatusMessage($outcome, $isAircoSurvey));
    }

    private function outcomeStatusMessage(InstallationOutcome $outcome, bool $isAircoSurvey = true): string
    {
        $hasInstallerMinutes = $outcome->active_installer_minutes !== null;
        $hasCustomerMinutes = $outcome->customer_minutes !== null;
        $hasMinutes = $hasInstallerMinutes || $hasCustomerMinutes;

        $resultLabel = match ($outcome->result) {
            'remote_quote' => 'op afstand geoffreerd',
            'estimate' => 'prijsindicatie',
            'site_visit' => 'locatiebezoek nodig',
            'installed' => $isAircoSurvey ? 'geplaatst' : 'uitgevoerd',
            'rejected' => 'afgewezen',
            default => 'uitkomst',
        };

        if ($outcome->result === 'site_visit' && ! $outcome->site_visit_occurred) {
            $base = 'Uitkomst opgeslagen: locatiebezoek nodig (nog niet gemarkeerd als uitgevoerd).';
        } elseif ($outcome->site_visit_occurred) {
            $base = 'Uitkomst opgeslagen: locatiebezoek uitgevoerd ('.$resultLabel.').';
        } else {
            $base = 'Uitkomst opgeslagen: '.$resultLabel.'.';
        }

        if ($hasMinutes) {
            return $base.' De tijd- en ritbesparing telt nu mee in Resultaten.';
        }

        return $base.' Minuten kun je later invullen; zonder tijden telt de besparing nog niet mee in Resultaten.';
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function guardWorkspaceSubject(Intake $intake, DossierSubject $subject): void
    {
        $belongsToObject = match ($subject->type) {
            'airco_room' => AircoRoom::query()
                ->where('intake_id', $intake->id)
                ->where('dossier_subject_id', $subject->id)
                ->exists(),
            'airco_placement' => AircoPlacementOption::query()
                ->where('intake_id', $intake->id)
                ->where('dossier_subject_id', $subject->id)
                ->exists(),
            'airco_connection' => AircoConnection::query()
                ->where('intake_id', $intake->id)
                ->where('dossier_subject_id', $subject->id)
                ->exists(),
            // Root "Technische opname" subject: the workspace renders photo/note
            // tools for it under "Woninggegevens" (N57).
            'survey' => $subject->key === 'survey' && $subject->parent_id === null,
            default => false,
        };

        abort_unless(
            $belongsToObject
            && $subject->intake_id === $intake->id
            && $subject->company_id === $intake->company_id,
            404,
        );
    }

    /** @return list<string> */
    private function lines(mixed $value): array
    {
        if (! is_string($value)) {
            return [];
        }

        return collect(preg_split('/\R+/', $value) ?: [])
            ->map(static fn (string $line): string => trim($line))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  string|null  $fragment  Anchor of the edited block, so the installer lands back on it
     *                                 instead of at the top of the page (UX-pakket #15). With a fragment
     *                                 the status message is shown inside that block (BL-147, UX #15.4/#15.6).
     */
    private function back(Intake $intake, string $status, ?string $fragment = null): RedirectResponse
    {
        $redirect = redirect()->route('intakes.workspace', $intake);

        if ($fragment === null) {
            return $redirect->with('status', $status);
        }

        return $redirect
            ->with('block_status', ['target' => $fragment, 'message' => $status])
            ->withFragment($fragment);
    }

    /**
     * @return list<array{
     *     type: string,
     *     prompt: string,
     *     decision_area_key: string|null,
     *     dossier_subject_id: int|null,
     *     photo_task_subtype?: string,
     *     proposal_id?: int
     * }>
     */
    private function sessionCustomerTaskDrafts(Request $request): array
    {
        $raw = $request->session()->get('customer_task_drafts');

        if (! is_array($raw) || $raw === []) {
            $legacy = $request->session()->get('customer_task_draft');
            if (is_array($legacy)
                && is_string($legacy['type'] ?? null)
                && is_string($legacy['prompt'] ?? null)
                && trim((string) $legacy['prompt']) !== '') {
                $raw = [$legacy];
            } else {
                return [];
            }
        }

        $maxItems = (int) config('intake.follow_up.max_items_per_round', 5);
        $drafts = [];

        foreach ($raw as $item) {
            if (! is_array($item)
                || ! is_string($item['type'] ?? null)
                || ! is_string($item['prompt'] ?? null)) {
                continue;
            }

            $prompt = CustomerFacingTaskText::ensureCustomerFacing(trim((string) $item['prompt']));

            if ($prompt === '') {
                continue;
            }

            $draft = [
                'type' => (string) $item['type'],
                'prompt' => $prompt,
                'decision_area_key' => isset($item['decision_area_key']) && is_string($item['decision_area_key'])
                    ? $item['decision_area_key']
                    : null,
                'dossier_subject_id' => isset($item['dossier_subject_id']) && is_numeric($item['dossier_subject_id'])
                    ? (int) $item['dossier_subject_id']
                    : null,
            ];
            $subtype = $item['photo_task_subtype'] ?? null;
            if (is_string($subtype)
                && $subtype !== ''
                && in_array($subtype, ['auto', ...PhotoSubject::PHOTO_TASK_SUBTYPES], true)) {
                $draft['photo_task_subtype'] = $subtype;
            }
            if (array_key_exists('photo_task_subtype', $item) && ($subtype === null || $subtype === '')) {
                $draft['photo_task_subtype'] = null;
            }
            if (is_numeric($item['proposal_id'] ?? null)) {
                $draft['proposal_id'] = (int) $item['proposal_id'];
            }
            $drafts[] = $draft;

            if (count($drafts) >= $maxItems) {
                break;
            }
        }

        return $drafts;
    }

    /**
     * @param  array{
     *     type?: mixed,
     *     prompt?: mixed,
     *     decision_area_key?: mixed,
     *     dossier_subject_id?: mixed,
     *     photo_task_subtype?: mixed,
     *     proposal_id?: int
     * }  $draft
     */
    private function customerTaskDraftFingerprint(array $draft): string
    {
        return implode('|', [
            (string) ($draft['type'] ?? ''),
            (string) ($draft['decision_area_key'] ?? ''),
            (string) ($draft['dossier_subject_id'] ?? ''),
            (string) ($draft['photo_task_subtype'] ?? ''),
        ]);
    }
}
