<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Support;

use App\Domains\Profielbeheer\Enums\AccessType;
use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;

/**
 * Access day-0 / reminder mails.
 * - onbekend: geen access-mail tot de route bekend is
 * - geen_profiel: day-0 wel; day-2/5 pas ná profile-created, zolang uitnodiging niet geaccepteerd
 * - overige routes: day-0/2/5 tot access step done
 * Never hard-code a client; check case data only.
 */
final class AccessMailGate
{
    public static function shouldSend(ProfielbeheerCase $case): bool
    {
        if ($case->profile_presence === ProfilePresence::Onbekend) {
            return false;
        }

        return ! self::accessStepDone($case);
    }

    public static function shouldSendDay0(ProfielbeheerCase $case): bool
    {
        if (! self::shouldSend($case)) {
            return false;
        }

        // geen_profiel: day-0 pas ná toestemming om het profiel aan te maken.
        if ($case->profile_presence === ProfilePresence::GeenProfiel) {
            return $case->agency_create_consent_at !== null;
        }

        return true;
    }

    /**
     * Day 2 / day 5 reminders.
     */
    public static function shouldSendReminder(ProfielbeheerCase $case): bool
    {
        if (! self::shouldSend($case)) {
            return false;
        }

        if ($case->profile_presence === ProfilePresence::GeenProfiel) {
            // Geen reminders terwijl Joris het profiel nog aanmaakt.
            return CaseTasks::isProfileCreated($case);
        }

        return true;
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

    /**
     * Relative path under resources/profielbeheer/mail-templates, or null when no mail.
     *
     * @param  'day0'|'day2'|'day5'  $day
     */
    public static function templateRelativePath(ProfielbeheerCase $case, string $day = 'day0'): ?string
    {
        if ($day === 'day0') {
            if (! self::shouldSendDay0($case)) {
                return null;
            }
        } elseif (! self::shouldSendReminder($case)) {
            return null;
        }

        $folder = match ($day) {
            'day2', 'day5' => 'reminders',
            default => 'mail',
        };
        $suffix = match ($day) {
            'day2' => '-dag2',
            'day5' => '-dag5',
            default => '',
        };

        return match ($case->profile_presence) {
            ProfilePresence::HeeftProfiel => $folder.'/toegang-heeft-profiel'.$suffix.'.txt',
            ProfilePresence::NietGeclaimd => $folder.'/toegang-niet-geclaimd'.$suffix.'.txt',
            ProfilePresence::GeenProfiel => $folder.'/toegang-geen-profiel'.$suffix.'.txt',
            ProfilePresence::Onbekend => null,
        };
    }
}
