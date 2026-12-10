<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Actions;

use App\Domains\Profielbeheer\Models\ProfielbeheerCase;

final class ResolveProfielbeheerCaseByCode
{
    public function handle(string $code): ?ProfielbeheerCase
    {
        $code = trim($code);
        if ($code === '') {
            return null;
        }

        return ProfielbeheerCase::query()
            ->where('code', $code)
            ->first();
    }
}
