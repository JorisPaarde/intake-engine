<?php

declare(strict_types=1);

namespace App\Domains\Intake\Support;

use App\Domains\Intake\Models\Intake;
use App\Enums\IntakeStatus;

/**
 * Wanneer mag de schilder een klanttaak (extra foto, aanvulling) aanmaken?
 *
 * Een klanttaak maakt een nieuwe klantlink (`CreateCustomerContributionRequest` vervangt het
 * toegangstoken en zet de opname op “aanvulling gevraagd”). Als de klant dan nog bezig is met de
 * hoofdopname, geeft de oude link een 410 en kan de klant de opname niet meer afmaken (BL-186, M4).
 *
 * Daarom: bij niet-airco (schilders) kan een klanttaak pas als de hoofdopname niet meer via een
 * actieve klantlink loopt (verstuurd/afgerond, of de schilder doet de opname zelf). Airco blijft
 * ongewijzigd.
 */
final class CustomerTaskAvailability
{
    public const MAIN_SURVEY_OPEN_MESSAGE = 'De klant is nog niet klaar met de opname. Wacht tot de opname is verstuurd; dan kun je een extra foto vragen.';

    /**
     * Nederlandse uitleg waarom nu geen klanttaak kan worden aangemaakt, of null als het mag.
     */
    public static function blockedReason(Intake $intake): ?string
    {
        if ($intake->isAircoSurvey()) {
            return null;
        }

        if (! in_array($intake->status, [IntakeStatus::Sent, IntakeStatus::InProgress], true)) {
            return null;
        }

        return $intake->isTokenValid() ? self::MAIN_SURVEY_OPEN_MESSAGE : null;
    }
}
