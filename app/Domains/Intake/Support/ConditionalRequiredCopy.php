<?php

declare(strict_types=1);

namespace App\Domains\Intake\Support;

use App\Domains\Intake\Models\IntakeQuestion;

/**
 * Specifieke melding en helptekst voor een vraag die pas verplicht wordt door een eerdere keuze
 * (M1: close-up bij “matig”/“slecht”). Template-meta:
 *   required_message          “Je koos ‘{choice}’. Voeg ook een close-up van de schade toe.”
 *   required_message_source   vraagsleutel waarvan het antwoord de keuze bepaalt
 *   required_message_choices  waarde → woord in de zin (bijv. moderate → matig)
 *   required_help_text        helptekst zodra de vraag echt verplicht is
 */
final class ConditionalRequiredCopy
{
    /**
     * @param  array<string, mixed>|null  $sourceAnswer  antwoordpayload van de bronvraag (`value`)
     */
    public static function message(IntakeQuestion $question, ?array $sourceAnswer): ?string
    {
        $template = $question->meta['required_message'] ?? null;
        $choices = $question->meta['required_message_choices'] ?? null;
        $chosen = is_array($sourceAnswer) ? ($sourceAnswer['value'] ?? null) : null;

        if (! is_string($template) || $template === '' || ! is_array($choices) || ! is_string($chosen)) {
            return null;
        }

        $label = $choices[$chosen] ?? null;

        return is_string($label) && $label !== ''
            ? str_replace('{choice}', $label, $template)
            : null;
    }

    public static function sourceKey(IntakeQuestion $question): ?string
    {
        $source = $question->meta['required_message_source'] ?? null;

        return is_string($source) && $source !== '' ? $source : null;
    }

    public static function helpText(IntakeQuestion $question): ?string
    {
        $help = $question->meta['required_help_text'] ?? null;

        return is_string($help) && trim($help) !== '' ? trim($help) : null;
    }
}
