<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Enums;

enum AcceptedVia: string
{
    case Formulier = 'formulier';
    case Aanvraag = 'aanvraag';

    public function label(): string
    {
        return match ($this) {
            self::Formulier => 'Via formulier',
            self::Aanvraag => 'Via QR-aanvraag',
        };
    }
}
