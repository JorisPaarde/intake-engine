<?php

declare(strict_types=1);

namespace App\Domains\Intake\Support;

use App\Domains\Intake\Models\IntakeQuestion;

/**
 * Serverzijdige formaatcontrole voor korte tekstvragen met `meta.format` (H6).
 * Nu alleen `email`: een geldig adres met een punt in het domein, zodat “test-geen-email”
 * of “jan@localhost” nooit als bereikbaar contact door de afronding komt.
 */
final class AnswerFormatValidator
{
    public const EMAIL_INVALID_MESSAGE = 'Vul een geldig e-mailadres in.';

    public const REQUIRED_MESSAGE = 'Vul dit in.';

    public static function formatOf(IntakeQuestion $question): ?string
    {
        $format = $question->meta['format'] ?? null;

        return is_string($format) && $format !== '' ? $format : null;
    }

    public static function isValidEmail(string $value): bool
    {
        $email = trim($value);

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }

        $domain = substr($email, (int) strrpos($email, '@') + 1);

        return str_contains($domain, '.')
            && ! str_starts_with($domain, '.')
            && ! str_ends_with($domain, '.');
    }

    /**
     * Foutmelding voor een ingevulde waarde, of null als het formaat klopt (of niet gecontroleerd wordt).
     * Een lege waarde is geen formaatfout; dat vangt de verplicht-controle op.
     *
     * @param  array<string, mixed>|null  $value
     */
    public static function errorFor(IntakeQuestion $question, ?array $value): ?string
    {
        $text = is_array($value) ? ($value['text'] ?? null) : null;

        if (! is_string($text) || trim($text) === '') {
            return null;
        }

        return match (self::formatOf($question)) {
            'email' => self::isValidEmail($text) ? null : self::EMAIL_INVALID_MESSAGE,
            default => null,
        };
    }
}
