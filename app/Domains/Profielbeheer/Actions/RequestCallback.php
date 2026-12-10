<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Actions;

use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Mail\ProfielbeheerCallbackRequested;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

final class RequestCallback
{
    /**
     * @param  array{name?: string|null, phone?: string|null, screen?: string|null, note?: string|null}  $payload
     */
    public function handle(ProfielbeheerCase $case, array $payload, ?Carbon $at = null): ProfielbeheerCase
    {
        $at ??= now();
        $stored = [
            'name' => isset($payload['name']) ? trim((string) $payload['name']) : null,
            'phone' => isset($payload['phone']) ? trim((string) $payload['phone']) : null,
            'screen' => isset($payload['screen']) ? trim((string) $payload['screen']) : null,
            'note' => isset($payload['note']) ? trim((string) $payload['note']) : null,
            'requested_at' => $at->toIso8601String(),
            'open' => true,
        ];

        $case->callback_requested_at = $at;
        $case->callback_payload = $stored;
        $case->save();

        $to = (string) config('profielbeheer.notify_mail_to', config('profielbeheer.manager_email'));
        if ($to !== '') {
            Mail::to($to)->send(new ProfielbeheerCallbackRequested($case->fresh() ?? $case, $stored));
        }

        return $case->fresh() ?? $case;
    }
}
