<?php

declare(strict_types=1);

namespace App\Http\Controllers\Profielbeheer;

use App\Domains\Profielbeheer\Actions\ResolveProfielbeheerCaseByCode;
use App\Domains\Profielbeheer\Services\StatusPresenter;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

final class ProfielbeheerStatusController extends Controller
{
    public function __invoke(
        string $code,
        ResolveProfielbeheerCaseByCode $resolveByCode,
        StatusPresenter $statusPresenter,
    ): JsonResponse {
        $case = $resolveByCode->handle($code);
        if ($case === null) {
            return response()->json(['message' => 'Onbekende code.'], 404);
        }

        return response()->json($statusPresenter->present($case));
    }
}
