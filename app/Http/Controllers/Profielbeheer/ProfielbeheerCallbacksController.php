<?php

declare(strict_types=1);

namespace App\Http\Controllers\Profielbeheer;

use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Support\HelpPanel;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * Bearer-only list of open call-back requests for the Dagbord.
 */
final class ProfielbeheerCallbacksController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $rows = ProfielbeheerCase::query()
            ->with('intake')
            ->whereNotNull('callback_requested_at')
            ->orderByDesc('callback_requested_at')
            ->limit(100)
            ->get()
            ->map(static fn (ProfielbeheerCase $case): ?array => HelpPanel::callbackLine($case))
            ->filter()
            ->values()
            ->all();

        return response()->json([
            'open_callbacks' => $rows,
        ]);
    }
}
