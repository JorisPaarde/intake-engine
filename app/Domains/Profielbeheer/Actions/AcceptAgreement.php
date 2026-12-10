<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Actions;

use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use Illuminate\Support\Carbon;

final class AcceptAgreement
{
    public function __construct(
        private readonly AcceptProfielbeheerAgreement $acceptProfielbeheerAgreement,
    ) {}

    public function handle(ProfielbeheerCase $case, ?Carbon $at = null): ProfielbeheerCase
    {
        return $this->acceptProfielbeheerAgreement->handle($case, $at);
    }
}
