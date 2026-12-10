<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Enums;

enum CaseStatus: string
{
    case Intake = 'intake';
    case Terugbellen = 'terugbellen';
    case Active = 'active';

    public function label(): string
    {
        return match ($this) {
            self::Intake => 'Intake',
            self::Terugbellen => 'Terugbellen',
            self::Active => 'Actief',
        };
    }

    public function hasFormLink(): bool
    {
        return $this !== self::Terugbellen;
    }
}
