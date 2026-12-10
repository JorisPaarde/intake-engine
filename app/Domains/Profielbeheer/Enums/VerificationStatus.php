<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Enums;

enum VerificationStatus: string
{
    case NotNeeded = 'not_needed';
    case Pending = 'pending';
    case WaitingClient = 'waiting_client';
    case Verified = 'verified';
    case Unknown = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::NotNeeded => 'Niet nodig',
            self::Pending => 'Bezig',
            self::WaitingClient => 'Wacht op jou',
            self::Verified => 'Geverifieerd',
            self::Unknown => 'Nog onbekend',
        };
    }
}
