<?php

declare(strict_types=1);

namespace App\Domains\Intake\Services;

use App\Domains\AI\Support\PhotoContentAssessment;
use App\Domains\AI\Support\PhotoSubject;
use App\Domains\Intake\Actions\ApplyFollowUpTextContribution;
use App\Domains\Intake\Models\AircoConnection;
use App\Domains\Intake\Models\AircoInstallationOption;
use App\Domains\Intake\Models\AircoPlacementOption;
use App\Domains\Intake\Models\AircoRoom;
use App\Domains\Intake\Models\ContributionTask;
use App\Domains\Intake\Models\DossierDecisionArea;
use App\Domains\Intake\Models\Intake;
use App\Domains\Intake\Support\AttentionProposalVisibility;
use App\Domains\Intake\Support\PhotoContentSatisfaction;
use App\Domains\Intake\Support\RoomDimensions;
use App\Domains\Intake\Support\RoomHeightRequirement;
use App\Domains\Intake\Support\SurveyTemplates;
use App\Enums\AircoConnectionStatus;
use App\Enums\AircoConnectionType;
use App\Enums\AircoOptionFeasibility;
use App\Enums\AircoOptionStatus;
use App\Enums\AircoPlacementType;
use App\Enums\DecisionAreaStatus;
use App\Enums\DossierNextAction;
use App\Enums\FollowUpItemType;
use Illuminate\Support\Collection;

final class DecisionReadinessService
{
    public function __construct(
        private readonly RoomHeightRequirement $heightRequirement,
        private readonly AircoUnitCouplingValidator $couplingValidator,
        private readonly ApplyFollowUpTextContribution $followUpTextContribution,
    ) {}

    /** @var array<string, string> */
    private const LABELS = [
        'request' => 'Aanvraag en gewenste ruimtes',
        'capacity' => 'Benodigd vermogen',
        'placement' => 'Binnen- en buitenunit',
        'refrigerant' => 'Koelleiding(en)',
        'condensate' => 'Condensafvoer',
        'power' => 'Stroomtoevoer',
        'cost_risks' => 'Risico’s voor de prijs',
        'quote' => 'Besluit over de offerte',
    ];

    public static function areaLabel(string $key): string
    {
        return self::LABELS[$key] ?? $key;
    }

    public static function hasArea(string $key): bool
    {
        return array_key_exists($key, self::LABELS);
    }

    /**
     * Plain-Dutch phrase for AI confidence (BL-071). Never expose raw floats or keys.
     */
    public static function confidencePhrase(mixed $confidence): string
    {
        if (! is_numeric($confidence)) {
            return 'zekerheid onbekend — controleer dit even';
        }

        $value = (float) $confidence;
        // Accept both 0–1 and 0–100 scales.
        if ($value > 1.0) {
            $value = $value / 100;
        }

        return match (true) {
            $value < 0.5 => 'nog onzeker — vraag een betere foto of controleer ter plekke',
            $value < 0.8 => 'redelijk zeker, maar controleer dit even',
            default => 'lijkt te kloppen',
        };
    }

    /** @return Collection<int, DossierDecisionArea> */
    public function recalculate(Intake $intake): Collection
    {
        $intake->loadMissing([
            'aircoRooms',
            'aircoPlacements',
            'aircoInstallationOptions.placements',
            'aircoInstallationOptions.connections',
            'uploads',
            'answers',
            'review',
            'templateVersion.template',
        ]);

        // Airco-beslisgebieden horen alleen bij airco-opnames (BL-186).
        $templateKey = (string) ($intake->templateVersion->template->key ?? '');
        if ($templateKey !== '' && ! SurveyTemplates::isAirco($templateKey)) {
            DossierDecisionArea::query()->where('intake_id', $intake->id)->delete();

            return collect();
        }

        $selected = $intake->aircoInstallationOptions->first(
            static fn (AircoInstallationOption $option): bool => $option->status === AircoOptionStatus::Selected,
        );
        $candidate = $selected ?? $intake->aircoInstallationOptions->first();
        $areas = [];
        $areas['request'] = $this->requestArea($intake);
        $areas['capacity'] = $this->capacityArea($intake);
        $areas['placement'] = $this->placementArea($intake, $candidate, $selected);

        foreach (AircoConnectionType::cases() as $type) {
            $areas[$type->value] = $this->connectionArea($intake, $candidate, $type);
        }

        $areas['cost_risks'] = $this->costArea($candidate);
        $areas['quote'] = $this->quoteArea($areas);

        foreach ($areas as $key => $area) {
            DossierDecisionArea::query()->updateOrCreate(
                [
                    'intake_id' => $intake->id,
                    'key' => $key,
                ],
                [
                    'company_id' => $intake->company_id,
                    'label' => self::LABELS[$key],
                    'status' => $area['status'],
                    'next_action' => $area['next_action'] ?? null,
                    'blocker' => $area['blocker'] ?? null,
                    'blocking_subject_id' => $area['blocking_subject_id'] ?? null,
                    'cost_risks' => $area['cost_risks'] ?? null,
                    'evidence_summary' => $area['evidence_summary'] ?? null,
                    'assessed_at' => now(),
                ],
            );
        }

        return $intake->decisionAreas()->orderBy('id')->get();
    }

    /**
     * One set of rules for overview, "Voorstel goedkeuren" button and CompleteInstallerSurvey.
     * Unresolved connection uncertainties and uncovered requested rooms block bulk approval;
     * a site visit as outcome remains possible separately.
     *
     * @return array{
     *     allowed: bool,
     *     blockers: list<string>,
     *     uncovered_room_names: list<string>,
     *     unresolved_uncertainties: list<array{connection_id: int, label: string, uncertainties: list<string>}>,
     *     site_visit_possible: bool,
     *     quote_status: string|null
     * }
     */
    public function bulkApprovalAssessment(Intake $intake): array
    {
        // Niet-airco (bijv. schilders): geen systeemkeuze of routes, dus ook niets om goed te keuren
        // en geen airco-blockers — de offerteroute loopt via de beoordeling (BL-186).
        if (! $intake->isAircoSurvey()) {
            return [
                'allowed' => false,
                'blockers' => [],
                'uncovered_room_names' => [],
                'unresolved_uncertainties' => [],
                'site_visit_possible' => false,
                'quote_status' => null,
            ];
        }

        $intake->loadMissing([
            'aircoRooms',
            'aircoInstallationOptions.placements',
            'aircoInstallationOptions.connections',
            'decisionAreas',
            'uploads',
        ]);

        $selected = $intake->aircoInstallationOptions->first(
            static fn (AircoInstallationOption $option): bool => $option->status === AircoOptionStatus::Selected,
        );
        // Real synthesis leaves options as Candidate; still assess that proposal so
        // blockers (uncertainty, coverage) are visible before the installer selects.
        $proposal = $selected ?? $this->primaryApprovalCandidate($intake);

        $quote = $intake->decisionAreas->firstWhere('key', 'quote')
            ?? $this->recalculate($intake)->firstWhere('key', 'quote');

        $blockers = [];
        $uncoveredNames = [];
        $unresolved = [];
        $siteVisitPossible = ($quote?->next_action === DossierNextAction::PlanSiteVisit)
            || ($quote?->status === DecisionAreaStatus::Blocked);

        if ($selected === null) {
            // No usable option at all (e.g. synthesis rejected option_proposals) → clear Dutch
            // blocker so bulk-approval UI stays visible next to loose Accept/Dismiss actions.
            $blockers[] = $proposal === null
                ? 'Nog geen bruikbaar installatievoorstel: kies of vernieuw eerst een systeemkeuze'
                : 'Selecteer eerst één installatievoorstel om integraal goed te keuren.';
        }

        if ($quote !== null && in_array(
            $quote->status,
            [DecisionAreaStatus::Blocked, DecisionAreaStatus::Unknown],
            true,
        )) {
            $blockers[] = $quote->blocker
                ?? 'Los eerst de beslissende open punten op voordat je het voorstel integraal goedkeurt.';
            $siteVisitPossible = $siteVisitPossible
                || ($quote->next_action === DossierNextAction::PlanSiteVisit);
        }

        if ($proposal instanceof AircoInstallationOption) {
            foreach ($this->couplingValidator->roomCoverageProblems($intake, $proposal) as $problem) {
                $blockers[] = $problem;
            }
            $uncoveredNames = $this->couplingValidator
                ->uncoveredRequestedRooms($intake, $proposal)
                ->map(static fn (AircoRoom $room): string => $room->name)
                ->all();

            foreach ($proposal->newInstallationConnections() as $connection) {
                $uncertainties = array_values(array_filter(
                    array_map(
                        static fn (string $item): string => trim($item),
                        is_array($connection->uncertainties) ? $connection->uncertainties : [],
                    ),
                    static fn (string $item): bool => $item !== '',
                ));

                if ($uncertainties === []) {
                    continue;
                }

                if ($connection->status === AircoConnectionStatus::Approved) {
                    // Individual route approval = explicit acceptance of remaining uncertainty.
                    continue;
                }

                $unresolved[] = [
                    'connection_id' => $connection->id,
                    'label' => $connection->label,
                    'uncertainties' => $uncertainties,
                ];
                $blockers[] = 'Accepteer of los eerst de onzekerheid op bij “'.$connection->label.'”: '.$uncertainties[0];
            }

            foreach ($this->couplingValidator->optionProblems($proposal, requireComplete: true) as $problem) {
                $blockers[] = $problem;
            }
        }

        $blockers = array_values(array_unique($blockers));

        return [
            'allowed' => $selected !== null && $blockers === [],
            'blockers' => $blockers,
            'uncovered_room_names' => $uncoveredNames,
            'unresolved_uncertainties' => $unresolved,
            'site_visit_possible' => $siteVisitPossible,
            'quote_status' => $quote?->status?->value,
        ];
    }

    /**
     * Prefer AI candidate options (post-synthesis), then any non-rejected option by rank.
     */
    private function primaryApprovalCandidate(Intake $intake): ?AircoInstallationOption
    {
        return $intake->aircoInstallationOptions
            ->filter(
                static fn (AircoInstallationOption $option): bool => $option->status !== AircoOptionStatus::Rejected,
            )
            ->sortBy(static function (AircoInstallationOption $option): string {
                return sprintf(
                    '%d-%010d-%010d',
                    $option->source_type === 'ai' ? 0 : 1,
                    $option->rank ?? PHP_INT_MAX,
                    $option->id,
                );
            })
            ->first();
    }

    public function canBulkApprove(Intake $intake): bool
    {
        return $this->bulkApprovalAssessment($intake)['allowed'];
    }

    /**
     * True when the installer still has open AI proposals to review — attention
     * points, placement candidates, and/or installation options. Used to keep
     * bulk-approval UI + blockers visible even when synthesis dropped options.
     */
    public function hasOpenAiProposals(Intake $intake): bool
    {
        // Niet-airco kent geen plaatsings- of systeemvoorstellen om goed te keuren.
        if (! $intake->isAircoSurvey()) {
            return false;
        }

        $intake->loadMissing([
            'attentionPoints',
            'aircoPlacements',
            'aircoInstallationOptions',
        ]);

        if (AttentionProposalVisibility::visibleProposed($intake->attentionPoints)->isNotEmpty()) {
            return true;
        }

        if ($intake->aircoPlacements->contains(
            static fn (AircoPlacementOption $placement): bool => $placement->source_type === 'ai'
                && $placement->status !== AircoOptionStatus::Rejected,
        )) {
            return true;
        }

        return $intake->aircoInstallationOptions->contains(
            static fn (AircoInstallationOption $option): bool => $option->source_type === 'ai'
                && $option->status !== AircoOptionStatus::Rejected,
        );
    }

    /** @return array<string, mixed> */
    private function requestArea(Intake $intake): array
    {
        if ($intake->aircoRooms->isEmpty()) {
            return [
                'status' => DecisionAreaStatus::Blocked,
                'next_action' => DossierNextAction::RequestContribution,
                'blocker' => 'Voeg minstens één gewenste ruimte toe.',
            ];
        }

        return [
            'status' => DecisionAreaStatus::Ready,
            'evidence_summary' => ['rooms' => $intake->aircoRooms->count()],
        ];
    }

    /** @return array<string, mixed> */
    private function capacityArea(Intake $intake): array
    {
        if ($intake->aircoRooms->isEmpty()) {
            return [
                'status' => DecisionAreaStatus::Blocked,
                'blocker' => 'Er is nog geen gewenste ruimte.',
            ];
        }

        $conflictRoom = $intake->aircoRooms->first(
            static function (AircoRoom $room): bool {
                return RoomDimensions::from(is_array($room->dimensions) ? $room->dimensions : null)
                    ->hasFloorAreaConflict();
            },
        );

        if ($conflictRoom instanceof AircoRoom) {
            return [
                'status' => DecisionAreaStatus::Review,
                'next_action' => DossierNextAction::RequestContribution,
                'blocker' => 'Controleer lengte×breedte en m² bij '.$conflictRoom->name.': die komen niet overeen.',
                'evidence_summary' => $this->capacityEvidence($intake),
            ];
        }

        $untrustedAreaRoom = $intake->aircoRooms->first(
            static function (AircoRoom $room): bool {
                $dimensions = RoomDimensions::from(is_array($room->dimensions) ? $room->dimensions : null);

                return $dimensions->hasUntrustedAreaM2() && ! $dimensions->hasLengthAndWidth();
            },
        );

        if ($untrustedAreaRoom instanceof AircoRoom) {
            return [
                'status' => DecisionAreaStatus::Review,
                'next_action' => DossierNextAction::RequestContribution,
                'blocker' => 'Controleer het vloeroppervlak van '.$untrustedAreaRoom->name.': de bron is nog niet betrouwbaar genoeg.',
                'evidence_summary' => $this->capacityEvidence($intake),
            ];
        }

        $incompleteFloor = $intake->aircoRooms->first(
            static function (AircoRoom $room): bool {
                if ($room->use_type === null) {
                    return true;
                }

                return ! RoomDimensions::from(is_array($room->dimensions) ? $room->dimensions : null)
                    ->hasReliableFloorArea();
            },
        );

        if ($incompleteFloor instanceof AircoRoom) {
            return [
                'status' => DecisionAreaStatus::Review,
                'blocker' => 'Vul lengte en breedte of een betrouwbaar vloeroppervlak (m²) in voordat je het vermogen kiest.',
                'evidence_summary' => $this->capacityEvidence($intake),
            ];
        }

        $missingHeight = $intake->aircoRooms->first(
            fn (AircoRoom $room): bool => $this->heightRequirement->missingRequiredHeight($room),
        );

        if ($missingHeight instanceof AircoRoom) {
            if ($this->followUpTextContribution->hasPendingHeightProposal($intake, $missingHeight)) {
                return [
                    'status' => DecisionAreaStatus::Review,
                    'blocker' => 'Beoordeel de door de klant opgegeven hoogte van '.$missingHeight->name.'. Neem het hoogste punt niet blind over als gemiddelde hoogte.',
                    'evidence_summary' => $this->capacityEvidence($intake),
                ];
            }

            return [
                'status' => DecisionAreaStatus::Review,
                'next_action' => DossierNextAction::RequestContribution,
                'blocker' => 'Vul de plafondhoogte van '.$missingHeight->name.' in; die is nodig voor deze ruimte.',
                'evidence_summary' => $this->capacityEvidence($intake),
            ];
        }

        return [
            'status' => DecisionAreaStatus::Ready,
            'blocker' => null,
            'evidence_summary' => $this->capacityEvidence($intake),
        ];
    }

    /** @return array<string, mixed> */
    private function capacityEvidence(Intake $intake): array
    {
        $completeRooms = $intake->aircoRooms->filter(
            function (AircoRoom $room): bool {
                if ($room->use_type === null) {
                    return false;
                }

                $dimensions = RoomDimensions::from(is_array($room->dimensions) ? $room->dimensions : null);

                if (! $dimensions->hasReliableFloorArea()) {
                    return false;
                }

                if ($this->heightRequirement->missingRequiredHeight($room)) {
                    return false;
                }

                return true;
            },
        )->count();

        return [
            'rooms' => $intake->aircoRooms->count(),
            'complete_rooms' => $completeRooms,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function placementArea(
        Intake $intake,
        ?AircoInstallationOption $candidate,
        ?AircoInstallationOption $selected,
    ): array {
        $hasAroundHousePhoto = $this->hasAroundHousePhoto($intake);

        if (! $hasAroundHousePhoto) {
            return [
                'status' => DecisionAreaStatus::Blocked,
                'next_action' => DossierNextAction::RequestContribution,
                'blocker' => 'Voeg foto’s rondom het huis toe (gevel, tuin of montageplek). Een luchtfoto volstaat niet.',
            ];
        }

        if ($candidate === null) {
            return [
                'status' => DecisionAreaStatus::Blocked,
                'next_action' => DossierNextAction::RequestContribution,
                'blocker' => 'Kies eerst multi-split of singles met binnenunit en buitenunit.',
            ];
        }

        if ($selected instanceof AircoInstallationOption) {
            $coverageProblems = $this->couplingValidator->roomCoverageProblems($intake, $selected);
            if ($coverageProblems !== []) {
                return [
                    'status' => DecisionAreaStatus::Review,
                    'next_action' => DossierNextAction::RequestContribution,
                    'blocker' => $coverageProblems[0],
                    'evidence_summary' => [
                        'option_id' => $selected->id,
                        'uncovered_room_ids' => $this->couplingValidator
                            ->uncoveredRequestedRooms($intake, $selected)
                            ->pluck('id')
                            ->all(),
                    ],
                ];
            }
        }

        $indoorsWithoutRoom = $candidate->newInstallationPlacements()
            ->filter(static fn (AircoPlacementOption $placement): bool => $placement->type === AircoPlacementType::IndoorUnit)
            ->filter(static fn (AircoPlacementOption $placement): bool => $placement->airco_room_id === null);
        if ($indoorsWithoutRoom->isNotEmpty()) {
            return [
                'status' => DecisionAreaStatus::Blocked,
                'next_action' => DossierNextAction::RequestContribution,
                'blocker' => 'Koppel iedere binnenunit aan precies één gewenste ruimte.',
                'evidence_summary' => [
                    'option_id' => $candidate->id,
                    'indoor_without_room_ids' => $indoorsWithoutRoom->pluck('id')->all(),
                ],
            ];
        }

        $couplingProblems = $this->couplingValidator->optionProblems($candidate, requireComplete: true);
        $cardinalityOrOwnership = array_values(array_filter(
            $couplingProblems,
            static fn (string $problem): bool => ! str_contains(mb_strtolower($problem), 'koelleiding'),
        ));
        if ($cardinalityOrOwnership !== []) {
            return [
                'status' => DecisionAreaStatus::Blocked,
                'next_action' => DossierNextAction::RequestContribution,
                'blocker' => $cardinalityOrOwnership[0],
                'evidence_summary' => [
                    'option_id' => $candidate->id,
                    'configuration' => $candidate->configuration_type->value,
                    'coupling_problems' => $cardinalityOrOwnership,
                ],
            ];
        }

        $intake->loadMissing('aircoInstallationOptions');
        $feasibleCount = $intake->aircoInstallationOptions
            ->filter(static fn (AircoInstallationOption $option): bool => $option->feasibility === AircoOptionFeasibility::Feasible)
            ->count();
        $pendingCount = $intake->aircoInstallationOptions
            ->filter(static fn (AircoInstallationOption $option): bool => $option->feasibility === AircoOptionFeasibility::Pending)
            ->count();

        if ($selected === null && $feasibleCount === 0) {
            return [
                'status' => DecisionAreaStatus::Review,
                'blocker' => $pendingCount > 0
                    ? 'Beoordeel welke keuzes technisch haalbaar zijn.'
                    : 'Markeer minstens één technisch haalbare keuze, of pas de keuzes aan.',
                'evidence_summary' => [
                    'option_id' => $candidate->id,
                    'configuration' => $candidate->configuration_type->value,
                    'feasible_count' => 0,
                    'pending_count' => $pendingCount,
                ],
            ];
        }

        return [
            'status' => $selected === null ? DecisionAreaStatus::Review : DecisionAreaStatus::Ready,
            'blocker' => $selected === null ? 'Kies multi-split of singles, of pas die keuze aan.' : null,
            'evidence_summary' => [
                'option_id' => $candidate->id,
                'configuration' => $candidate->configuration_type->value,
                'placements' => $candidate->newInstallationPlacements()->count(),
                'feasible_count' => $feasibleCount,
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function connectionArea(
        Intake $intake,
        ?AircoInstallationOption $option,
        AircoConnectionType $type,
    ): array {
        if ($type === AircoConnectionType::Power && ! $this->hasFuseboxPhoto($intake)) {
            $mismatchReason = $this->followUpWrongSubjectReason($intake, 'power', PhotoSubject::Fusebox);

            return [
                'status' => DecisionAreaStatus::Blocked,
                'next_action' => DossierNextAction::RequestContribution,
                'blocker' => $mismatchReason
                    ?? 'Voeg een duidelijke meterkastfoto toe; de groepenkast moet volledig leesbaar zijn.',
            ];
        }

        if ($option === null) {
            return [
                'status' => DecisionAreaStatus::Blocked,
                'blocker' => 'Er is nog geen keuze om deze route aan te koppelen.',
            ];
        }

        $connections = $option->newInstallationConnections()->filter(
            static fn (AircoConnection $connection): bool => $connection->type === $type,
        );

        if ($connections->isEmpty()) {
            return [
                'status' => DecisionAreaStatus::Blocked,
                'next_action' => DossierNextAction::RequestContribution,
                'blocker' => 'Leg de '.$type->label().' voor deze keuze vast.',
            ];
        }

        if ($type === AircoConnectionType::Refrigerant) {
            $couplingProblems = $this->couplingValidator->optionProblems($option, requireComplete: true);
            $linkProblems = array_values(array_filter(
                $couplingProblems,
                static fn (string $problem): bool => str_contains(mb_strtolower($problem), 'koelleiding')
                    || str_contains(mb_strtolower($problem), 'koppel')
                    || str_contains(mb_strtolower($problem), 'deelt geen buitenunit')
                    || str_contains(mb_strtolower($problem), 'zelfde buitenunit')
                    || str_contains(mb_strtolower($problem), 'één-op-één'),
            ));
            if ($linkProblems !== []) {
                return [
                    'status' => DecisionAreaStatus::Blocked,
                    'next_action' => DossierNextAction::RequestContribution,
                    'blocker' => $linkProblems[0],
                    'evidence_summary' => [
                        'connections' => $connections->count(),
                        'coupling_problems' => $linkProblems,
                    ],
                ];
            }
        }

        if (in_array($type, [AircoConnectionType::Refrigerant, AircoConnectionType::Condensate], true)) {
            $uncoveredIndoorPlacements = $option->newInstallationPlacements()
                ->filter(
                    static fn (AircoPlacementOption $placement): bool => $placement->type === AircoPlacementType::IndoorUnit,
                )
                ->reject(static fn (AircoPlacementOption $placement): bool => $connections->contains(
                    static fn (AircoConnection $connection): bool => in_array(
                        $placement->id,
                        [$connection->from_placement_id, $connection->to_placement_id],
                        true,
                    ),
                ));

            if ($uncoveredIndoorPlacements->isNotEmpty()) {
                return [
                    'status' => DecisionAreaStatus::Blocked,
                    'next_action' => DossierNextAction::RequestContribution,
                    'blocker' => 'Niet elke binnenunit heeft een eigen '.$type->label().'.',
                    'evidence_summary' => [
                        'connections' => $connections->count(),
                        'uncovered_indoor_placement_ids' => $uncoveredIndoorPlacements->pluck('id')->all(),
                    ],
                ];
            }
        }

        if ($connections->contains(
            static fn (AircoConnection $connection): bool => $connection->status === AircoConnectionStatus::NotRemotelyResolvable,
        )) {
            return [
                'status' => DecisionAreaStatus::Blocked,
                'next_action' => DossierNextAction::PlanSiteVisit,
                'blocker' => 'Minstens één route is alleen te zien op locatie.',
            ];
        }

        if ($connections->contains(
            static fn (AircoConnection $connection): bool => in_array(
                $connection->status,
                [AircoConnectionStatus::Unknown, AircoConnectionStatus::NeedsEvidence],
                true,
            ),
        )) {
            return [
                'status' => DecisionAreaStatus::Blocked,
                'next_action' => DossierNextAction::RequestContribution,
                'blocker' => 'Minstens één route mist belangrijk bewijs.',
            ];
        }

        $allApproved = $connections->every(
            static fn (AircoConnection $connection): bool => $connection->status === AircoConnectionStatus::Approved,
        );

        $openUncertainties = $connections
            ->reject(static fn (AircoConnection $connection): bool => $connection->status === AircoConnectionStatus::Approved)
            ->flatMap(static fn (AircoConnection $connection): array => is_array($connection->uncertainties)
                ? $connection->uncertainties
                : [])
            ->filter(static fn (string $item): bool => trim($item) !== '')
            ->unique()
            ->values()
            ->all();

        if ($openUncertainties !== []) {
            return [
                'status' => DecisionAreaStatus::Review,
                'blocker' => 'Er staat nog een open onzekerheid op deze route: '.$openUncertainties[0],
                'evidence_summary' => [
                    'connections' => $connections->count(),
                    'approved' => $connections->where('status', AircoConnectionStatus::Approved)->count(),
                    'open_uncertainties' => $openUncertainties,
                ],
            ];
        }

        return [
            'status' => $allApproved ? DecisionAreaStatus::Ready : DecisionAreaStatus::Review,
            'blocker' => $allApproved ? null : 'De route lijkt te kloppen. Keur hem goed, kies locatiebezoek of voeg een eigen foto toe.',
            'evidence_summary' => [
                'connections' => $connections->count(),
                'approved' => $connections->where('status', AircoConnectionStatus::Approved)->count(),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function costArea(?AircoInstallationOption $option): array
    {
        if ($option === null) {
            return [
                'status' => DecisionAreaStatus::Unknown,
                'blocker' => 'Prijsrisico’s volgen nadat er een keuze is.',
            ];
        }

        $risks = $option->newInstallationConnections()
            ->flatMap(static fn (AircoConnection $connection): array => [
                ...($connection->obstacles ?? []),
                ...($connection->uncertainties ?? []),
            ])
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($risks === []) {
            return [
                'status' => DecisionAreaStatus::Ready,
                'cost_risks' => [],
                'blocker' => null,
                'evidence_summary' => [
                    'basis' => 'Geen gemarkeerde obstakels of onzekerheden in de routes.',
                    'risk_count' => 0,
                ],
            ];
        }

        return [
            'status' => DecisionAreaStatus::Review,
            'cost_risks' => $risks,
            'blocker' => 'Neem de gemarkeerde risico’s mee in de offerte of in een voorbehoud.',
            'evidence_summary' => [
                'basis' => 'Gebaseerd op gemarkeerde route-obstakels en onzekerheden ('.count($risks).').',
                'risk_count' => count($risks),
                'risks' => $risks,
            ],
        ];
    }

    /**
     * @param  array<string, array<string, mixed>>  $areas
     * @return array<string, mixed>
     */
    private function quoteArea(array $areas): array
    {
        $technicalKeys = ['request', 'capacity', 'placement', 'refrigerant', 'condensate', 'power', 'cost_risks'];
        $technical = collect($technicalKeys)->map(static fn (string $key): array => $areas[$key]);
        $siteVisit = $technical->contains(
            static fn (array $area): bool => ($area['next_action'] ?? null) === DossierNextAction::PlanSiteVisit,
        );

        if ($siteVisit) {
            return [
                'status' => DecisionAreaStatus::Blocked,
                'next_action' => DossierNextAction::PlanSiteVisit,
                'blocker' => 'Een belangrijk onderdeel is alleen te zien op locatie.',
            ];
        }

        if ($technical->contains(
            static fn (array $area): bool => $area['status'] === DecisionAreaStatus::Blocked,
        )) {
            return [
                'status' => DecisionAreaStatus::Blocked,
                'next_action' => DossierNextAction::RequestContribution,
                'blocker' => 'Los eerst de gemarkeerde open punten op.',
            ];
        }

        if ($technical->contains(
            static fn (array $area): bool => $area['status'] === DecisionAreaStatus::Unknown,
        )) {
            return [
                'status' => DecisionAreaStatus::Review,
                'next_action' => DossierNextAction::SendEstimate,
                'blocker' => 'Een prijsindicatie kan. Controleer de techniek nog wel.',
            ];
        }

        if ($technical->contains(
            static fn (array $area): bool => $area['status'] === DecisionAreaStatus::Review,
        )) {
            return [
                'status' => DecisionAreaStatus::Review,
                'next_action' => DossierNextAction::PrepareQuote,
                'blocker' => 'Controleer het voorstel als geheel. Neem gemarkeerde prijsrisico’s mee.',
            ];
        }

        return [
            'status' => DecisionAreaStatus::Ready,
            'next_action' => DossierNextAction::PrepareQuote,
            'blocker' => null,
        ];
    }

    private function hasFuseboxPhoto(Intake $intake): bool
    {
        $fuseboxUploads = $intake->uploads->filter(
            static fn ($upload): bool => in_array(
                $upload->question_key,
                ['fusebox_photo', 'fusebox_photo_extra'],
                true,
            ),
        );

        if (PhotoContentSatisfaction::uploadsSatisfy($fuseboxUploads)) {
            return true;
        }

        // Follow-up/power contribution photos that solve content also clear the meterkast gap.
        if ($this->hasSolvingFollowUpPhoto($intake, 'power', PhotoSubject::Fusebox)) {
            return true;
        }

        foreach ($intake->aircoPlacements as $placement) {
            if ($placement->type === AircoPlacementType::PowerSource
                && $this->subjectHasUploadEvidence($intake, (int) $placement->dossier_subject_id)) {
                return true;
            }
        }

        foreach ($intake->aircoInstallationOptions as $option) {
            foreach ($option->newInstallationConnections() as $connection) {
                if ($connection->type === AircoConnectionType::Power
                    && $this->subjectHasUploadEvidence($intake, (int) $connection->dossier_subject_id)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * True when a follow-up photo for the decision area has a solving content verdict
     * (ok). Customer-accepted mismatches still leave the installer reason visible.
     * not_assessed with usable photo counts as present evidence (soft).
     */
    private function hasSolvingFollowUpPhoto(
        Intake $intake,
        string $decisionAreaKey,
        PhotoSubject $expected,
    ): bool {
        $intake->loadMissing(['contributionTasks.followUpItem.uploads', 'followUpRounds.items.uploads']);

        $tasks = $intake->contributionTasks
            ->filter(static fn (ContributionTask $task): bool => $task->decision_area_key === $decisionAreaKey);

        foreach ($tasks as $task) {
            $item = $task->followUpItem;
            if ($item === null || $item->type !== FollowUpItemType::Photo) {
                continue;
            }

            foreach ($item->uploads as $upload) {
                $assessment = $upload->contentAssessment();
                if ($assessment instanceof PhotoContentAssessment
                    && $assessment->status() === PhotoContentAssessment::STATUS_OK) {
                    return true;
                }

                // not_assessed still counts as present evidence for readiness
                // when usability is ok — installer will review; only wrong_subject blocks.
                if ($assessment instanceof PhotoContentAssessment
                    && $assessment->status() === PhotoContentAssessment::STATUS_NOT_ASSESSED
                    && $upload->usability_verdict?->isUsable()) {
                    return true;
                }
            }
        }

        foreach ($intake->followUpRounds as $round) {
            foreach ($round->items as $item) {
                if ($item->type !== FollowUpItemType::Photo) {
                    continue;
                }

                foreach ($item->uploads as $upload) {
                    $assessment = $upload->contentAssessment();
                    if (! $assessment instanceof PhotoContentAssessment) {
                        continue;
                    }

                    if ($assessment->expectedSubject() !== null
                        && $assessment->expectedSubject() !== $expected) {
                        continue;
                    }

                    if ($assessment->status() === PhotoContentAssessment::STATUS_OK) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * Reason from a follow-up photo task when the latest evidence for the area is still
     * a wrong subject. A later solving upload supersedes earlier mismatches (case 81b).
     */
    private function followUpWrongSubjectReason(
        Intake $intake,
        string $decisionAreaKey,
        PhotoSubject $expected,
    ): ?string {
        if ($this->hasSolvingFollowUpPhoto($intake, $decisionAreaKey, $expected)) {
            return null;
        }

        $intake->loadMissing(['contributionTasks.followUpItem.uploads', 'followUpRounds.items.uploads']);

        $latestMismatch = null;
        $latestRound = -1;

        $tasks = $intake->contributionTasks
            ->filter(static fn (ContributionTask $task): bool => $task->decision_area_key === $decisionAreaKey);

        foreach ($tasks as $task) {
            $item = $task->followUpItem;
            if ($item === null || $item->type !== FollowUpItemType::Photo) {
                continue;
            }

            $item->loadMissing(['round', 'uploads']);
            $roundNumber = (int) $item->round->round_number;

            foreach ($item->uploads as $upload) {
                $assessment = $upload->contentAssessment();
                if (! $assessment instanceof PhotoContentAssessment) {
                    continue;
                }

                $reason = $assessment->followUpMismatchReason($expected);
                if (is_string($reason) && $reason !== '' && $roundNumber >= $latestRound) {
                    $latestMismatch = $reason;
                    $latestRound = $roundNumber;
                }
            }
        }

        if ($latestMismatch !== null) {
            return $latestMismatch;
        }

        // Fallback: any follow-up photo upload on this intake with matching expected subject.
        foreach ($intake->followUpRounds as $round) {
            foreach ($round->items as $item) {
                if ($item->type !== FollowUpItemType::Photo) {
                    continue;
                }

                foreach ($item->uploads as $upload) {
                    $assessment = $upload->contentAssessment();
                    if (! $assessment instanceof PhotoContentAssessment) {
                        continue;
                    }

                    if ($assessment->expectedSubject() !== $expected
                        && $assessment->expectedSubject() !== null) {
                        continue;
                    }

                    $reason = $assessment->followUpMismatchReason($expected);
                    if (is_string($reason) && $reason !== '') {
                        return $reason;
                    }
                }
            }
        }

        return null;
    }

    private function hasAroundHousePhoto(Intake $intake): bool
    {
        if ($intake->uploads->contains(
            static fn ($upload): bool => in_array(
                $upload->question_key,
                ['around_house_photos', 'facade_overview_photo', 'outdoor_location_photos'],
                true,
            ),
        )) {
            return true;
        }

        // Targeted follow-up facade / around-house photos clear the same gap as meterkast
        // does for power — without treating technical unit placement as solved.
        if ($this->hasSolvingFollowUpPhoto($intake, 'placement', PhotoSubject::OutdoorLocation)) {
            return true;
        }

        foreach ($intake->aircoPlacements as $placement) {
            if ($placement->type === AircoPlacementType::OutdoorUnit
                && $this->subjectHasUploadEvidence($intake, (int) $placement->dossier_subject_id)) {
                return true;
            }
        }

        return false;
    }

    private function subjectHasUploadEvidence(Intake $intake, int $subjectId): bool
    {
        $instanceKey = 'subject-'.$subjectId;

        return $intake->uploads->contains(
            static fn ($upload): bool => $upload->question_key === 'installer_evidence'
                && $upload->section_instance_key === $instanceKey,
        );
    }
}
