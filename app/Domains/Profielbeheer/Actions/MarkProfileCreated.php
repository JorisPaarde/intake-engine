<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Actions;

use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Support\CaseTasks;
use App\Mail\ProfielbeheerProfileReady;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

/**
 * Dagbord: Joris marks the Google profile as created (idempotent).
 * Sends the follow-up «profiel staat klaar» mail once.
 */
final class MarkProfileCreated
{
    /**
     * @return array{case: ProfielbeheerCase, already_done: bool, mail_sent: bool}
     */
    public function handle(ProfielbeheerCase $case, ?Carbon $at = null): array
    {
        $result = CaseTasks::markProfileCreated($case, $at);
        $case = $result['case'];
        $already = (bool) $result['already_done'];

        $mailSent = false;
        if (! $already && $case->profile_presence === ProfilePresence::GeenProfiel) {
            $case->loadMissing('intake');
            $to = (string) ($case->intake->customer_email ?? '');
            if ($to !== '') {
                Mail::to($to)->send(new ProfielbeheerProfileReady($case));
                $mailSent = true;
            }
            $status = is_array($case->access_status) ? $case->access_status : [];
            if (! isset($status['profile_ready_mail_sent_at'])) {
                $status['profile_ready_mail_sent_at'] = ($at ?? now())->toIso8601String();
                $case->access_status = $status;
                $case->save();
                $case = $case->fresh() ?? $case;
            }
        }

        return [
            'case' => $case,
            'already_done' => $already,
            'mail_sent' => $mailSent,
        ];
    }
}
