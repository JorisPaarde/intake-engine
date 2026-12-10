<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Enums;

enum AccessType: string
{
    case GoogleBusinessProfile = 'gbp';
    case Photos = 'photos';
    case SearchConsole = 'search_console';
    case Analytics = 'analytics';

    public function label(): string
    {
        return match ($this) {
            self::GoogleBusinessProfile => 'Google Bedrijfsprofiel',
            self::Photos => 'Foto’s van je werk',
            self::SearchConsole => 'Search Console',
            self::Analytics => 'Google Analytics',
        };
    }

    public function customerStatusLabel(bool $received): string
    {
        return $received ? 'Binnen' : 'Nog niet binnen';
    }
}
