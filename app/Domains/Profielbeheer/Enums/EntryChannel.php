<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Enums;

enum EntryChannel: string
{
    case Brief = 'brief';
    case Mail = 'mail';
    case Website = 'website';

    public function label(): string
    {
        return match ($this) {
            self::Brief => 'Brief / QR-aanvraag',
            self::Mail => 'Persoonlijke mail',
            self::Website => 'Website (jpwebcreation.nl)',
        };
    }
}
