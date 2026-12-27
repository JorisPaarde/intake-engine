<?php

declare(strict_types=1);

namespace App\Domains\Intake\Support;

/**
 * Opnametemplates die via “Nieuwe opname” / demo / IntakeWizard lopen.
 * Profielbeheer is een apart productpad en hoort niet in deze lijst.
 */
final class SurveyTemplates
{
    public const AIRCO = 'airco';

    public const SCHILDERS = 'schilders';

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        $configured = config('intake.survey_template_keys');

        if (is_array($configured) && $configured !== []) {
            $keys = [];
            foreach ($configured as $key) {
                if (is_string($key) && $key !== '') {
                    $keys[] = $key;
                }
            }

            if ($keys !== []) {
                return array_values(array_unique($keys));
            }
        }

        return [self::AIRCO, self::SCHILDERS];
    }

    public static function isSurvey(string $templateKey): bool
    {
        return in_array($templateKey, self::keys(), true);
    }

    public static function isAirco(string $templateKey): bool
    {
        return $templateKey === self::AIRCO;
    }

    public static function isSchilders(string $templateKey): bool
    {
        return $templateKey === self::SCHILDERS;
    }

    /**
     * Klantgerichte rolnaam voor bedankteksten e.d. (“je schilder” / “je installateur”).
     */
    public static function customerPartnerNoun(string $templateKey): string
    {
        return self::isSchilders($templateKey) ? 'schilder' : 'installateur';
    }

    /**
     * Naam waarmee de klant de ontvanger noemt: de bedrijfsnaam, anders “je schilder” / “je installateur”.
     */
    public static function customerPartnerName(?string $companyName, string $templateKey): string
    {
        $name = trim((string) $companyName);

        return $name !== '' ? $name : 'je '.self::customerPartnerNoun($templateKey);
    }

    /**
     * Klanttekst voor een niet-airco opname: de gedeelde fototeksten spreken van “installateur”,
     * een schildersklant leest “schilder” (K3). Airco-teksten blijven ongewijzigd.
     */
    public static function customerWording(string $text, string $templateKey): string
    {
        if ($templateKey === '' || self::isAirco($templateKey)) {
            return $text;
        }

        return str_replace(
            ['installateurs', 'Installateurs', 'installateur', 'Installateur'],
            ['schilders', 'Schilders', 'schilder', 'Schilder'],
            $text,
        );
    }

    /**
     * Korte samenvatting: “Schildersaanvraag …” / “Airco-aanvraag …”.
     */
    public static function requestSummaryNoun(string $templateKey): string
    {
        return self::isSchilders($templateKey) ? 'Schildersaanvraag' : 'Airco-aanvraag';
    }

    /**
     * Rolnaam van de gebruiker aan installateurszijde: “installateur” (airco) of “schilder” (alle
     * andere survey-templates). Een onbekende/lege sleutel valt terug op airco.
     */
    public static function installerRoleNoun(string $templateKey): string
    {
        return ($templateKey === '' || self::isAirco($templateKey)) ? 'installateur' : 'schilder';
    }

    public static function defaultKey(): string
    {
        $default = config('intake.default_survey_template_key', self::AIRCO);

        return is_string($default) && self::isSurvey($default)
            ? $default
            : self::AIRCO;
    }
}
