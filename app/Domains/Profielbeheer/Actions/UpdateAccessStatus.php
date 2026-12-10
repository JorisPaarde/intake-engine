<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Actions;

use App\Domains\Profielbeheer\Enums\AccessType;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use Illuminate\Support\Carbon;

final class UpdateAccessStatus
{
    public function __construct(
        private readonly RecordProfielbeheerAccess $recordAccess,
    ) {}

    public function handle(ProfielbeheerCase $case, AccessType|string $type, bool|string $received, ?Carbon $at = null): ProfielbeheerCase
    {
        $accessType = is_string($type) ? AccessType::from($type) : $type;
        $isReceived = is_string($received)
            ? $this->recordAccess->parseReceived($received)
            : $received;

        $case = $this->recordAccess->handle($case, $accessType, $isReceived, $at);

        if ($accessType === AccessType::SearchConsole) {
            $case->has_search_console = $isReceived;
        }
        if ($accessType === AccessType::Analytics) {
            $case->has_analytics = $isReceived;
        }

        $case->save();

        return $case->fresh() ?? $case;
    }
}
