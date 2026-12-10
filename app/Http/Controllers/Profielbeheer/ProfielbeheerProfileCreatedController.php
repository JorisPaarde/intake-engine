<?php

declare(strict_types=1);

namespace App\Http\Controllers\Profielbeheer;

use App\Domains\Profielbeheer\Actions\MarkProfileCreated;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Support\CaseTasks;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Bearer POST: mark create_profile task done (idempotent).
 */
final class ProfielbeheerProfileCreatedController extends Controller
{
    public function __invoke(string $code, MarkProfileCreated $markProfileCreated): JsonResponse
    {
        $case = ProfielbeheerCase::query()->where('code', $code)->with('intake')->first();
        if ($case === null) {
            throw new NotFoundHttpException('Onbekende code.');
        }

        $result = $markProfileCreated->handle($case);

        return response()->json([
            'code' => $result['case']->code,
            'already_done' => $result['already_done'],
            'mail_sent' => $result['mail_sent'],
            'profile_created_at' => $result['case']->access_status['profile_created_at'] ?? null,
            'open_tasks' => CaseTasks::open($result['case']),
        ]);
    }
}
