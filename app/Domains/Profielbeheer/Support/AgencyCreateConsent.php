<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Support;

/**
 * Toestemming om namens de klant een Google-bedrijfsprofiel aan te maken (geen_profiel).
 */
final class AgencyCreateConsent
{
    public const TEXT = 'Ik geef JP Web Creation toestemming om mijn Google-bedrijfsprofiel aan te maken en bij te houden.';

    /** Bump when the visible consent sentence changes. */
    public const VERSION = 'agency-create-v1';

    public const ERROR = 'Zet eerst het vinkje, dan kan ik je profiel aanmaken.';

    public const BUTTON_LABEL = 'Ja, maak mijn Google-profiel aan';
}
