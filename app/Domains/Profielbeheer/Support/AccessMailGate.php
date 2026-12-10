<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Support;

use App\Domains\Profielbeheer\Enums\AccessType;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;

/**
 * Access reminder/day-0 mails are skipped when the access step is already done.
 * Never hard-code a client; check case data only.
 */
final class AccessMailGate
{
    public static function shouldSend(ProfielbeheerCase $case): bool
    {
        return ! self::accessStepDone($case);
    }

    public static function accessStepDone(ProfielbeheerCase $case): bool
    {
        $status = is_array($case->access_status) ? $case->access_status : [];
        if (($status['manager_confirmed'] ?? false) === true) {
            return true;
        }
        $gbp = $status[AccessType::GoogleBusinessProfile->value] ?? null;
        if (is_array($gbp) && ($gbp['received'] ?? false) === true) {
            return true;
        }
        $fields = is_array($case->confirmed_fields) ? $case->confirmed_fields : [];
        if (($fields['_manager_confirmed'] ?? false) === true) {
            return true;
        }

        return false;
    }
}
