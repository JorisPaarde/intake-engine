<?php

declare(strict_types=1);

namespace App\Enums;

use App\Domains\Intake\Support\SurveyTemplates;

enum InstallationSiteVisitReason: string
{
    case PowerUncertain = 'power_uncertain';
    case CondensateUncertain = 'condensate_uncertain';
    case RouteUncertain = 'route_uncertain';
    case AccessUncertain = 'access_uncertain';
    case ConstructionUncertain = 'construction_uncertain';
    case CustomerPreference = 'customer_preference';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::PowerUncertain => 'Stroomvoorziening onduidelijk',
            self::CondensateUncertain => 'Condensafvoer onduidelijk',
            self::RouteUncertain => 'Leidingroute niet zichtbaar',
            self::AccessUncertain => 'Bereikbaarheid onduidelijk',
            self::ConstructionUncertain => 'Muur of constructie onduidelijk',
            self::CustomerPreference => 'Voorkeur of verzoek van de klant',
            self::Other => 'Andere reden',
        };
    }

    /**
     * Redenen die bij dit template passen. Airco (en een onbekende sleutel) houdt alle redenen;
     * schilders krijgen alleen de redenen die niets met koel-, condens- of stroomroutes te maken hebben.
     *
     * @return list<self>
     */
    public static function forTemplate(string $templateKey): array
    {
        if ($templateKey === '' || SurveyTemplates::isAirco($templateKey)) {
            return self::cases();
        }

        return [
            self::AccessUncertain,
            self::ConstructionUncertain,
            self::CustomerPreference,
            self::Other,
        ];
    }

    /**
     * Label in de taal van het template (airco = `label()`).
     */
    public function labelFor(string $templateKey): string
    {
        if ($templateKey === '' || SurveyTemplates::isAirco($templateKey)) {
            return $this->label();
        }

        return match ($this) {
            self::ConstructionUncertain => 'Ondergrond of constructie onduidelijk',
            default => $this->label(),
        };
    }
}
