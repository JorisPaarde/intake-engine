<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Enums;

/**
 * Of Google al een Bedrijfsprofiel toont voor deze klant.
 */
enum ProfilePresence: string
{
    case HeeftProfiel = 'heeft_profiel';
    case NietGeclaimd = 'niet_geclaimd';
    case GeenProfiel = 'geen_profiel';
    case Onbekend = 'onbekend';

    public function label(): string
    {
        return match ($this) {
            self::HeeftProfiel => 'Heeft een profiel',
            self::NietGeclaimd => 'Profiel nog niet geclaimd',
            self::GeenProfiel => 'Nog geen profiel',
            self::Onbekend => 'Nog onbekend',
        };
    }

    public function hasKnownAccessRoute(): bool
    {
        return $this !== self::Onbekend;
    }
}
