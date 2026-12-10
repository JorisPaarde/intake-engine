<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Actions;

use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

final class RequestCallback
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function handle(ProfielbeheerCase $case, array $payload, ?Carbon $at = null): ProfielbeheerCase
    {
        $case->callback_requested_at = $at ?? now();
        $case->callback_payload = $payload;
        $case->save();

        if ((bool) config('profielbeheer.notify_manager', false)) {
            Log::info('Profielbeheer callback requested.', [
                'case_code' => $case->code,
                'company_name' => $case->company_name,
                'payload' => $payload,
            ]);
        }

        return $case->fresh();
    }
}
