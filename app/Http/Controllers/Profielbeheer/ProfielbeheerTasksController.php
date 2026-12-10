<?php

declare(strict_types=1);

namespace App\Http\Controllers\Profielbeheer;

use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Support\CaseTasks;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * Bearer-only list of open Dagbord tasks (e.g. create_profile).
 */
final class ProfielbeheerTasksController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $rows = [];
        $cases = ProfielbeheerCase::query()
            ->with('intake')
            ->whereNotNull('tasks')
            ->orderByDesc('updated_at')
            ->limit(200)
            ->get();

        foreach ($cases as $case) {
            foreach (CaseTasks::open($case) as $task) {
                $rows[] = CaseTasks::dagbordRow($case, $task);
            }
        }

        return response()->json([
            'open_tasks' => $rows,
        ]);
    }
}
