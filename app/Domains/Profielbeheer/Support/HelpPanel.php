<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Support;

use App\Domains\Profielbeheer\Enums\AccessType;
use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use Illuminate\Support\Carbon;

/**
 * Bottom «Lukt het niet?» panel: auto-open rules (once per step until dismissed).
 */
final class HelpPanel
{
    public const STUCK_SECONDS = 180;

    public const ACCESS_WAITING_HOURS = 24;

    /**
     * @return list<string>
     */
    public static function stepsSeen(ProfielbeheerCase $case): array
    {
        $fields = is_array($case->confirmed_fields) ? $case->confirmed_fields : [];
        $seen = $fields['_steps_seen'] ?? [];
        if (! is_array($seen)) {
            return [];
        }

        $out = [];
        foreach ($seen as $key => $value) {
            if (is_string($key) && $key !== '' && $value) {
                $out[] = $key;
            } elseif (is_string($value) && $value !== '') {
                $out[] = $value;
            }
        }

        return array_values(array_unique($out));
    }

    /**
     * @return list<string>
     */
    public static function helpDismissed(ProfielbeheerCase $case): array
    {
        $fields = is_array($case->confirmed_fields) ? $case->confirmed_fields : [];
        $dismissed = $fields['_help_dismissed'] ?? [];
        if (! is_array($dismissed)) {
            return [];
        }

        $out = [];
        foreach ($dismissed as $key => $value) {
            if (is_string($key) && $key !== '' && $value) {
                $out[] = $key;
            } elseif (is_string($value) && $value !== '') {
                $out[] = $value;
            }
        }

        return array_values(array_unique($out));
    }

    public static function isDismissed(ProfielbeheerCase $case, string $screen): bool
    {
        return in_array($screen, self::helpDismissed($case), true);
    }

    public static function wasSeen(ProfielbeheerCase $case, string $screen): bool
    {
        return in_array($screen, self::stepsSeen($case), true);
    }

    public static function markSeen(ProfielbeheerCase $case, string $screen): ProfielbeheerCase
    {
        $fields = is_array($case->confirmed_fields) ? $case->confirmed_fields : [];
        $seen = is_array($fields['_steps_seen'] ?? null) ? $fields['_steps_seen'] : [];
        $seen[$screen] = now()->toIso8601String();
        $fields['_steps_seen'] = $seen;
        $case->confirmed_fields = $fields;
        $case->save();

        return $case->fresh() ?? $case;
    }

    public static function markDismissed(ProfielbeheerCase $case, string $screen): ProfielbeheerCase
    {
        $fields = is_array($case->confirmed_fields) ? $case->confirmed_fields : [];
        $dismissed = is_array($fields['_help_dismissed'] ?? null) ? $fields['_help_dismissed'] : [];
        $dismissed[$screen] = now()->toIso8601String();
        $fields['_help_dismissed'] = $dismissed;
        $case->confirmed_fields = $fields;
        $case->save();

        return $case->fresh() ?? $case;
    }

    public static function stepUnfinished(ProfielbeheerCase $case, string $screen): bool
    {
        $fields = is_array($case->confirmed_fields) ? $case->confirmed_fields : [];
        $access = $case->accessStatusMap();

        return match ($screen) {
            'website' => ! (bool) ($fields['_website_confirmed'] ?? false),
            'no_website' => ! (bool) ($fields['_no_website_done'] ?? false),
            'profile_question' => $case->profile_presence === ProfilePresence::Onbekend
                && ! (bool) ($fields['_profile_presence_answered'] ?? false),
            'claim_question' => $case->is_claimed === null
                && $case->profile_presence === ProfilePresence::HeeftProfiel,
            'review' => ! (bool) ($fields['_review_complete'] ?? false),
            'agreement' => $case->terms_confirmed_at === null
                && ! ($case->accepted_at !== null && ! $case->needsTermsOnlyConfirmation()),
            'done' => ! AccessMailGate::accessStepDone($case) && ! (bool) ($access['photos']['received'] ?? false),
            'access' => ! (bool) ($access['gbp']['received'] ?? false),
            'photos' => ! (bool) ($access['photos']['received'] ?? false),
            default => true,
        };
    }

    public static function ensureAccessRequestedAt(ProfielbeheerCase $case): ProfielbeheerCase
    {
        $status = is_array($case->access_status) ? $case->access_status : [];
        $gbp = is_array($status[AccessType::GoogleBusinessProfile->value] ?? null)
            ? $status[AccessType::GoogleBusinessProfile->value]
            : [];
        if (! empty($gbp['received'])) {
            return $case;
        }
        if (is_string($gbp['requested_at'] ?? null) && $gbp['requested_at'] !== '') {
            return $case;
        }

        $gbp['received'] = (bool) ($gbp['received'] ?? false);
        $gbp['requested_at'] = now()->toIso8601String();
        $status[AccessType::GoogleBusinessProfile->value] = $gbp;
        $case->access_status = $status;
        $case->save();

        return $case->fresh() ?? $case;
    }

    public static function accessWaitingOverThreshold(ProfielbeheerCase $case, ?Carbon $now = null): bool
    {
        $access = $case->accessStatusMap();
        if ((bool) ($access['gbp']['received'] ?? false)) {
            return false;
        }

        $status = is_array($case->access_status) ? $case->access_status : [];
        $gbp = is_array($status[AccessType::GoogleBusinessProfile->value] ?? null)
            ? $status[AccessType::GoogleBusinessProfile->value]
            : [];
        $raw = $gbp['requested_at'] ?? null;
        if (! is_string($raw) || $raw === '') {
            return false;
        }

        try {
            $requested = Carbon::parse($raw);
        } catch (\Throwable) {
            return false;
        }

        $now ??= now();

        return $requested->lte($now->copy()->subHours(self::ACCESS_WAITING_HOURS));
    }

    /**
     * Whether the panel should auto-open for this screen (excluding validation / timer).
     * At most once per step until dismissed.
     */
    public static function shouldAutoOpenOnEnter(ProfielbeheerCase $case, string $screen): bool
    {
        if (self::isDismissed($case, $screen)) {
            return false;
        }

        if ($screen === 'access' && self::accessWaitingOverThreshold($case)) {
            return true;
        }

        if (self::wasSeen($case, $screen) && self::stepUnfinished($case, $screen)) {
            return true;
        }

        return false;
    }

    public static function hasOpenCallback(ProfielbeheerCase $case): bool
    {
        if ($case->callback_requested_at === null) {
            return false;
        }
        $payload = is_array($case->callback_payload) ? $case->callback_payload : [];

        return ($payload['open'] ?? true) === true;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function callbackLine(ProfielbeheerCase $case): ?array
    {
        if (! self::hasOpenCallback($case)) {
            return null;
        }

        $payload = is_array($case->callback_payload) ? $case->callback_payload : [];

        return [
            'code' => $case->code,
            'company_name' => $case->company_name,
            'name' => $payload['name'] ?? $case->intake?->customer_name,
            'phone' => $payload['phone'] ?? $case->intake?->customer_phone,
            'screen' => $payload['screen'] ?? null,
            'requested_at' => $case->callback_requested_at?->toIso8601String(),
            'label' => 'Eerst terugbellen',
            'customer_url' => $case->customerUrl(),
            'status_json_url' => $case->statusJsonUrl(),
        ];
    }
}
