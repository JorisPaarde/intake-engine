<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Actions;

use App\Domains\Profielbeheer\Enums\AccessType;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

final class RecordProfielbeheerAccess
{
    public function handle(ProfielbeheerCase $case, AccessType $type, bool $received, ?Carbon $at = null): ProfielbeheerCase
    {
        $case->setAccessReceived($type, $received, $at);
        $case->save();

        return $case->fresh() ?? $case;
    }

    public function parseReceived(string $raw): bool
    {
        $value = strtolower(trim($raw));

        return match ($value) {
            '1', 'true', 'yes', 'ja', 'y', 'binnen' => true,
            '0', 'false', 'no', 'nee', 'n', 'nog-niet' => false,
            default => throw new InvalidArgumentException("Onbekende received-waarde: {$raw}"),
        };
    }
}
