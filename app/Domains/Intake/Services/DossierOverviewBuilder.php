<?php

declare(strict_types=1);

namespace App\Domains\Intake\Services;

use App\Domains\Intake\Models\AircoConnection;
use App\Domains\Intake\Models\AircoInstallationOption;
use App\Domains\Intake\Models\AircoRoom;
use App\Domains\Intake\Models\DossierDecisionArea;
use App\Domains\Intake\Models\Intake;
use App\Domains\Intake\Support\RoomDimensions;
use App\Domains\Intake\Support\SurveyTemplates;
use App\Enums\AircoConnectionType;
use App\Enums\DecisionAreaStatus;
use Illuminate\Support\Collection;

final class DossierOverviewBuilder
{
    public function __construct(
        private readonly DecisionReadinessService $decisionReadiness,
    ) {}

    /**
     * @return array{
     *     areas: Collection<int, DossierDecisionArea>,
     *     blockers: Collection<int, DossierDecisionArea>,
     *     quote: DossierDecisionArea|null,
     *     ready_count: int,
     *     filled_count: int,
     *     open_count: int,
     *     total_count: int,
     *     is_airco_dossier: bool
     * }
     */
    public function build(Intake $intake): array
    {
        $intake->loadMissing([
            'aircoRooms',
            'aircoPlacements',
            'aircoInstallationOptions.connections',
            'answers',
            'uploads',
            'templateVersion.template',
        ]);

        $templateKey = (string) ($intake->templateVersion->template->key ?? '');
        $isAircoDossier = $templateKey === '' || SurveyTemplates::isAirco($templateKey);

        if (! $isAircoDossier) {
            $this->decisionReadiness->recalculate($intake);
            $hasAnswers = $intake->answers->isNotEmpty();
            $hasPhotos = $intake->uploads->isNotEmpty();

            return [
                'areas' => collect(),
                'blockers' => collect(),
                'quote' => null,
                'ready_count' => ($hasAnswers && $hasPhotos) ? 1 : 0,
                'filled_count' => ($hasAnswers ? 1 : 0) + ($hasPhotos ? 1 : 0),
                'open_count' => 0,
                'total_count' => 2,
                'is_airco_dossier' => false,
            ];
        }

        $areas = $this->decisionReadiness->recalculate($intake);
        $quote = $areas->firstWhere('key', 'quote');

        $blockers = $areas->filter(
            static fn (DossierDecisionArea $area): bool => in_array(
                $area->status,
                [DecisionAreaStatus::Blocked, DecisionAreaStatus::Review],
                true,
            ),
        )->values();

        return [
            'areas' => $areas,
            'blockers' => $blockers,
            'quote' => $quote instanceof DossierDecisionArea ? $quote : null,
            'ready_count' => $areas->where('status', DecisionAreaStatus::Ready)->count(),
            'filled_count' => $areas->filter(
                fn (DossierDecisionArea $area): bool => $this->areaHasContent($intake, $area),
            )->count(),
            'open_count' => $blockers->count(),
            'total_count' => $areas->count(),
            'is_airco_dossier' => true,
        ];
    }

    /**
     * Honest “met inhoud” progress: Ready/Review, or Blocked areas that already have
     * concrete dossier content (rooms, maten, plekken, routes). Photos alone do not
     * invent an opstelling — missing opstelling stays visible via next-step copy.
     */
    private function areaHasContent(Intake $intake, DossierDecisionArea $area): bool
    {
        if (in_array($area->status, [DecisionAreaStatus::Ready, DecisionAreaStatus::Review], true)) {
            return true;
        }

        return match ($area->key) {
            'request' => $intake->aircoRooms->isNotEmpty(),
            'capacity' => $intake->aircoRooms->contains(
                static function (AircoRoom $room): bool {
                    $dimensions = RoomDimensions::from(is_array($room->dimensions) ? $room->dimensions : null);

                    return $room->use_type !== null || $dimensions->hasAnyMeasure();
                },
            ),
            'placement' => $intake->aircoPlacements->isNotEmpty()
                || $intake->aircoInstallationOptions->isNotEmpty(),
            'refrigerant' => $this->hasConnectionOfType($intake, AircoConnectionType::Refrigerant),
            'condensate' => $this->hasConnectionOfType($intake, AircoConnectionType::Condensate),
            'power' => $this->hasConnectionOfType($intake, AircoConnectionType::Power),
            'cost_risks' => $intake->aircoInstallationOptions->isNotEmpty(),
            'quote' => false,
            default => false,
        };
    }

    private function hasConnectionOfType(Intake $intake, AircoConnectionType $type): bool
    {
        return $intake->aircoInstallationOptions->contains(
            static fn (AircoInstallationOption $option): bool => $option->newInstallationConnections()->contains(
                static fn (AircoConnection $connection): bool => $connection->type === $type,
            ),
        );
    }
}
