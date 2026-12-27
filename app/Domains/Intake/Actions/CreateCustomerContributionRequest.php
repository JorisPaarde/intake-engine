<?php

declare(strict_types=1);

namespace App\Domains\Intake\Actions;

use App\Domains\AI\Support\PhotoSubject;
use App\Domains\Intake\Models\ContributionTask;
use App\Domains\Intake\Models\DossierSubject;
use App\Domains\Intake\Models\Intake;
use App\Domains\Intake\Models\IntakeActivityEvent;
use App\Domains\Intake\Models\IntakeFollowUpRound;
use App\Domains\Intake\Services\DossierManager;
use App\Domains\Intake\Services\InstallerSurveyProgress;
use App\Domains\Intake\Services\IntakeAccessTokenGenerator;
use App\Domains\Intake\Support\AnsweredContributionEvidence;
use App\Domains\Intake\Support\ContributionSubjectLinker;
use App\Domains\Intake\Support\CustomerFacingTaskText;
use App\Domains\Intake\Support\CustomerTaskAvailability;
use App\Enums\ContributionAudience;
use App\Enums\ContributionMode;
use App\Enums\ContributionTaskStatus;
use App\Enums\FollowUpItemType;
use App\Enums\FollowUpRoundStatus;
use App\Enums\IntakeStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CreateCustomerContributionRequest
{
    public function __construct(
        private readonly DossierManager $dossierManager,
        private readonly InstallerSurveyProgress $surveyProgress,
        private readonly IntakeAccessTokenGenerator $tokenGenerator,
        private readonly RecordReplacedAccessToken $recordReplacedAccessToken,
        private readonly ContributionSubjectLinker $subjectLinker,
    ) {}

    /**
     * @param  list<array{
     *     type: mixed,
     *     prompt: mixed,
     *     decision_area_key?: mixed,
     *     dossier_subject_id?: mixed,
     *     photo_task_subtype?: mixed,
     *     proposal_id?: int,
     *     meta?: mixed
     * }>  $items
     */
    public function handle(Intake $intake, User $requester, array $items): IntakeFollowUpRound
    {
        if ($items === []) {
            throw ValidationException::withMessages([
                'contribution_items' => 'Voeg minimaal één concrete klantopdracht toe.',
            ]);
        }

        $maxItems = (int) config('intake.follow_up.max_items_per_round', 5);

        if (count($items) > $maxItems) {
            throw ValidationException::withMessages([
                'contribution_items' => "Voeg maximaal {$maxItems} klanttaken per ronde toe.",
            ]);
        }

        $allowedDecisionAreas = [
            'request',
            'capacity',
            'placement',
            'refrigerant',
            'condensate',
            'power',
            'cost_risks',
            'quote',
        ];

        foreach ($items as $item) {
            if (($item['photo_task_subtype'] ?? null) === 'auto') {
                unset($item['photo_task_subtype']);
            }
            $subtype = $item['photo_task_subtype']
                ?? (is_array($item['meta'] ?? null) ? ($item['meta']['photo_task_subtype'] ?? null) : null);
            if (is_string($subtype) && $subtype !== ''
                && in_array($subtype, PhotoSubject::PHOTO_TASK_SUBTYPES, true)
                && ! in_array($subtype, PhotoSubject::photoTaskSubtypesForDecisionArea($item['decision_area_key'] ?? null), true)) {
                throw ValidationException::withMessages([
                    'contribution_items' => 'Dit fototype past niet bij het gekozen onderdeel.',
                ]);
            }
            if (trim((string) $item['prompt']) === ''
                || mb_strlen((string) $item['prompt']) > 500
                || (array_key_exists('dossier_subject_id', $item)
                    && $item['dossier_subject_id'] !== null
                    && ! is_numeric($item['dossier_subject_id']))
                || (isset($item['decision_area_key'])
                    && ! in_array($item['decision_area_key'], $allowedDecisionAreas, true))
                || (array_key_exists('meta', $item)
                    && $item['meta'] !== null
                    && ! is_array($item['meta']))
                || ($subtype !== null
                    && (! is_string($subtype) || ! in_array($subtype, PhotoSubject::PHOTO_TASK_SUBTYPES, true)))) {
                throw ValidationException::withMessages([
                    'contribution_items' => 'Iedere klantopdracht moet concreet, kort en aan een geldig beslisgebied gekoppeld zijn.',
                ]);
            }
        }

        $items = array_map(static function (array $item): array {
            $item['prompt'] = CustomerFacingTaskText::ensureCustomerFacing(trim((string) $item['prompt']));
            $item['meta'] = self::normalizePhotoTaskMeta($item);

            return $item;
        }, $items);

        $items = array_values(array_filter(
            $items,
            static fn (array $item): bool => $item['prompt'] !== '',
        ));

        if ($items === []) {
            throw ValidationException::withMessages([
                'contribution_items' => 'Schrijf een begrijpelijke opdracht voor de klant (geen interne installateurstekst).',
            ]);
        }

        if (count($items) > $maxItems) {
            throw ValidationException::withMessages([
                'contribution_items' => "Voeg maximaal {$maxItems} klanttaken per ronde toe.",
            ]);
        }

        $round = DB::transaction(function () use ($intake, $requester, $items): IntakeFollowUpRound {
            $intake = Intake::query()->whereKey($intake->id)->lockForUpdate()->firstOrFail();

            if ($requester->company_id !== $intake->company_id
                || $intake->status === IntakeStatus::Cancelled) {
                throw ValidationException::withMessages([
                    'intake' => 'Deze opname kan geen klantopdracht ontvangen.',
                ]);
            }

            // Schilders: nooit een nieuwe klantlink uitgeven terwijl de klant de hoofdopname nog doet.
            $blockedReason = CustomerTaskAvailability::blockedReason($intake);
            if ($blockedReason !== null) {
                throw ValidationException::withMessages([
                    'contribution_items' => $blockedReason,
                ]);
            }

            if ($intake->followUpRounds()->where('status', FollowUpRoundStatus::Open)->exists()) {
                throw ValidationException::withMessages([
                    'contribution_items' => 'Rond eerst de openstaande klantopdracht af.',
                ]);
            }

            $aligned = [];
            foreach ($items as $index => $item) {
                $aligned[] = $this->subjectLinker->alignItem(
                    $intake,
                    $item,
                    'contribution_items.'.$index.'.dossier_subject_id',
                );
            }
            $items = $aligned;

            foreach ($items as $index => $item) {
                $warning = app(AnsweredContributionEvidence::class)->warning($intake, $item);
                if ($warning !== null && ! in_array($item['repeat_confirmed'] ?? false, [true, 1, '1'], true)) {
                    throw ValidationException::withMessages([
                        'contribution_items.'.$index.'.repeat_confirmed' => $warning.' Bevestig dat je dit opnieuw wilt vragen.',
                    ]);
                }
            }

            $subjectIds = collect($items)
                ->pluck('dossier_subject_id')
                ->filter(static fn (mixed $id): bool => is_numeric($id))
                ->map(static fn (mixed $id): int => (int) $id)
                ->unique()
                ->values();

            if ($subjectIds->isNotEmpty()
                && DossierSubject::query()
                    ->where('intake_id', $intake->id)
                    ->whereIn('id', $subjectIds)
                    ->count() !== $subjectIds->count()) {
                throw ValidationException::withMessages([
                    'contribution_items' => 'Een klantopdracht verwijst naar een onderdeel buiten deze opname.',
                ]);
            }

            $this->surveyProgress->markStarted($intake);
            $roundNumber = ((int) $intake->followUpRounds()->max('round_number')) + 1;
            $maxRounds = (int) config('intake.follow_up.max_rounds', 3);

            if ($roundNumber > $maxRounds) {
                throw ValidationException::withMessages([
                    'contribution_items' => "Maximaal {$maxRounds} klantrondes toegestaan. Kies nu gericht contact of een locatiebezoek.",
                ]);
            }

            $returnStatus = $intake->status;
            $round = IntakeFollowUpRound::query()->create([
                'intake_id' => $intake->id,
                'requested_by' => $requester->id,
                'round_number' => $roundNumber,
                'purpose' => 'contribution',
                'status' => FollowUpRoundStatus::Open,
                'return_status' => $returnStatus,
                'sent_at' => now(),
            ]);

            foreach ($items as $item) {
                $type = $item['type'] instanceof FollowUpItemType
                    ? $item['type']
                    : FollowUpItemType::from((string) $item['type']);
                $followUpItem = $round->items()->create([
                    'type' => $type,
                    'prompt' => trim((string) $item['prompt']),
                ]);

                ContributionTask::query()->create([
                    'intake_id' => $intake->id,
                    'company_id' => $intake->company_id,
                    'dossier_subject_id' => $item['dossier_subject_id'] ?? null,
                    'intake_follow_up_item_id' => $followUpItem->id,
                    'audience' => ContributionAudience::Customer,
                    'type' => $type,
                    'prompt' => trim((string) $item['prompt']),
                    'decision_area_key' => $item['decision_area_key'] ?? null,
                    'status' => ContributionTaskStatus::Open,
                    'requested_by' => $requester->id,
                    'meta' => array_merge($item['meta'], ['round_number' => $roundNumber]),
                ]);
            }

            foreach ($items as $item) {
                if (isset($item['proposal_id'])) {
                    ContributionTask::query()->where('intake_id', $intake->id)
                        ->where('meta->source_type', 'ai')
                        ->where('status', ContributionTaskStatus::Proposed)
                        ->whereKey($item['proposal_id'])->update(['status' => ContributionTaskStatus::Cancelled]);
                }
            }

            $this->recordReplacedAccessToken->handle($intake, $intake->access_token);

            $intake->update([
                'status' => IntakeStatus::AwaitingCustomer,
                'workflow_mode' => $this->workflowModeAfterContributionRequest($intake),
                'access_token' => $this->tokenGenerator->generate(),
                'customer_access_enabled' => true,
                'token_revoked_at' => null,
                'token_expires_at' => $intake->is_demo
                    ? now()->addHours(max(1, (int) config('intake.demo.ttl_hours', 2)))
                    : now()->addDays((int) config('intake.token_ttl_days', 60)),
            ]);

            IntakeActivityEvent::query()->create([
                'intake_id' => $intake->id,
                'actor_type' => 'user',
                'actor_id' => $requester->id,
                'event' => 'customer_contribution_requested',
                'properties' => [
                    'round_number' => $roundNumber,
                    'item_count' => count($items),
                    'decision_areas' => collect($items)
                        ->pluck('decision_area_key')
                        ->filter()
                        ->unique()
                        ->values()
                        ->all(),
                ],
                'created_at' => now(),
            ]);

            return $round->load('items');
        }, 3);

        $this->dossierManager->initialize($intake->fresh() ?? $intake);

        return $round;
    }

    /**
     * Airco wordt bij een klanttaak altijd “Samen met de klant”. Bij schilders (niet-airco) blijft
     * een opname die de klant zelf doet “Klant laten opnemen”; alleen “Zelf de opname doen” wordt hybride.
     */
    private function workflowModeAfterContributionRequest(Intake $intake): ContributionMode
    {
        if (! $intake->isAircoSurvey() && $intake->workflow_mode === ContributionMode::Customer) {
            return ContributionMode::Customer;
        }

        return ContributionMode::Hybrid;
    }

    /**
     * Keep non-photo meta (e.g. requested_field) but never trust browser subject lists.
     * Subtype → expected/accepted subjects is mapped only on the server.
     * Drop subtype when decision_area_key no longer matches (installer changed “onderdeel”).
     *
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private static function normalizePhotoTaskMeta(array $item): array
    {
        if (($item['photo_task_subtype'] ?? null) === 'auto') {
            unset($item['photo_task_subtype']);
        }
        $meta = is_array($item['meta'] ?? null) ? $item['meta'] : [];
        unset($meta['accepted_photo_subjects'], $meta['expected_photo_subject']);

        if (($item['type'] ?? null) === FollowUpItemType::Photo->value
            && array_key_exists('photo_task_subtype', $item)
            && ($item['photo_task_subtype'] === null || $item['photo_task_subtype'] === '')) {
            unset($meta['photo_task_subtype']);
            $meta['photo_subject_check'] = 'none';

            return $meta;
        }

        $subtype = $item['photo_task_subtype'] ?? ($meta['photo_task_subtype'] ?? null);
        if (! is_string($subtype) || $subtype === '') {
            unset($meta['photo_task_subtype']);

            return $meta;
        }

        $area = is_string($item['decision_area_key'] ?? null)
            ? $item['decision_area_key']
            : null;
        if (! in_array($subtype, PhotoSubject::photoTaskSubtypesForDecisionArea($area), true)) {
            unset($meta['photo_task_subtype']);

            return $meta;
        }

        $mapped = PhotoSubject::photoTaskMetaForSubtype($subtype);
        if ($mapped === null) {
            unset($meta['photo_task_subtype']);

            return $meta;
        }

        unset($meta['photo_subject_check']);

        return array_merge($meta, $mapped);
    }
}
