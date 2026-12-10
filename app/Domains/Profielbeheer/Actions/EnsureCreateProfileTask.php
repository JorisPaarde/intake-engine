<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Actions;

use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Support\CaseTasks;

final class EnsureCreateProfileTask
{
    public function handle(ProfielbeheerCase $case): ProfielbeheerCase
    {
        return CaseTasks::ensureCreateProfileTask($case);
    }
}
