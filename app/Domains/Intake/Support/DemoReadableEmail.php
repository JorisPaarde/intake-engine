<?php

declare(strict_types=1);

namespace App\Domains\Intake\Support;

use App\Domains\Intake\Models\Intake;

/**
 * Toont in de schildersdemo een leesbaar e-mailadres.
 * Het opgeslagen adres blijft @demo.invalid, zodat er geen mail uit kan.
 */
final class DemoReadableEmail
{
    public const DISPLAY = 'familie.jansen@example.com';

    public static function applies(Intake $intake): bool
    {
        if (! $intake->is_demo) {
            return false;
        }

        return SurveyTemplates::isSchilders($intake->templateKey());
    }

    public static function display(Intake $intake, ?string $email): string
    {
        $email = trim((string) $email);
        if ($email === '' || ! self::applies($intake)) {
            return $email;
        }

        if (str_ends_with(strtolower($email), '@demo.invalid')) {
            return self::DISPLAY;
        }

        return $email;
    }
}
