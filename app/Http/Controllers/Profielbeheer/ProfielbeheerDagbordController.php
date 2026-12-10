<?php

declare(strict_types=1);

namespace App\Http\Controllers\Profielbeheer;

use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Support\CaseTasks;
use App\Domains\Profielbeheer\Support\HelpPanel;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * Bearer-only Dagbord feed: open callbacks + open tasks.
 */
final class ProfielbeheerDagbordController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $cases = ProfielbeheerCase::query()
            ->with('intake')
            ->where(function ($q): void {
                $q->whereNotNull('callback_requested_at')
                    ->orWhereNotNull('tasks');
            })
            ->orderByDesc('updated_at')
            ->limit(200)
            ->get();

        $callbacks = [];
        $tasks = [];
        foreach ($cases as $case) {
            $line = HelpPanel::callbackLine($case);
            if ($line !== null) {
                $callbacks[] = $line;
            }
            foreach (CaseTasks::open($case) as $task) {
                $tasks[] = CaseTasks::dagbordRow($case, $task);
            }
        }

        return response()->json([
            'open_callbacks' => $callbacks,
            'open_tasks' => $tasks,
        ]);
    }
}
