<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Support;

use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use Illuminate\Support\Carbon;

/**
 * Bearer-facing Dagbord tasks stored on the case (JSON `tasks`).
 */
final class CaseTasks
{
    public const TYPE_CREATE_PROFILE = 'create_profile';

    public const TYPE_ROUTE_UNKNOWN = 'route_unknown';

    public const LABEL_ROUTE_UNKNOWN = 'route onbekend, bel de klant';

    /**
     * @return list<array<string, mixed>>
     */
    public static function all(ProfielbeheerCase $case): array
    {
        $tasks = is_array($case->tasks) ? $case->tasks : [];

        return array_values(array_filter($tasks, static fn (mixed $row): bool => is_array($row)));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function open(ProfielbeheerCase $case): array
    {
        return array_values(array_filter(
            self::all($case),
            static fn (array $row): bool => ($row['open'] ?? true) === true,
        ));
    }

    public static function hasOpen(ProfielbeheerCase $case, string $type): bool
    {
        foreach (self::open($case) as $row) {
            if (($row['type'] ?? null) === $type) {
                return true;
            }
        }

        return false;
    }

    public static function profileCreatedAt(ProfielbeheerCase $case): ?Carbon
    {
        foreach (self::all($case) as $row) {
            if (($row['type'] ?? null) !== self::TYPE_CREATE_PROFILE) {
                continue;
            }
            $done = $row['completed_at'] ?? null;
            if (is_string($done) && $done !== '') {
                try {
                    return Carbon::parse($done);
                } catch (\Throwable) {
                    return null;
                }
            }
        }

        $status = is_array($case->access_status) ? $case->access_status : [];
        $raw = $status['profile_created_at'] ?? null;
        if (is_string($raw) && $raw !== '') {
            try {
                return Carbon::parse($raw);
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }

    public static function isProfileCreated(ProfielbeheerCase $case): bool
    {
        return self::profileCreatedAt($case) !== null;
    }

    /**
     * «Weet ik niet» on route or claim: Joris belled the customer to pick the route.
     */
    public static function ensureRouteUnknownTask(ProfielbeheerCase $case): ProfielbeheerCase
    {
        if (self::hasOpen($case, self::TYPE_ROUTE_UNKNOWN)) {
            return $case;
        }

        $tasks = self::all($case);
        $tasks[] = [
            'type' => self::TYPE_ROUTE_UNKNOWN,
            'label' => self::LABEL_ROUTE_UNKNOWN,
            'open' => true,
            'created_at' => now()->toIso8601String(),
            'completed_at' => null,
            'data' => [],
        ];
        $case->tasks = $tasks;
        $case->save();

        return $case->fresh() ?? $case;
    }

    /**
     * Create the create_profile task once after agency-create consent (geen_profiel only).
     */
    public static function ensureCreateProfileTask(ProfielbeheerCase $case): ProfielbeheerCase
    {
        if ($case->profile_presence !== ProfilePresence::GeenProfiel) {
            return $case;
        }
        if ($case->agency_create_consent_at === null) {
            return $case;
        }
        if ($case->accepted_at === null && $case->terms_confirmed_at === null) {
            return $case;
        }
        if (self::hasOpen($case, self::TYPE_CREATE_PROFILE) || self::isProfileCreated($case)) {
            return $case;
        }

        $case->loadMissing('intake');
        $fields = is_array($case->confirmed_fields) ? $case->confirmed_fields : [];
        $extract = is_array($case->extraction_sources) ? $case->extraction_sources : [];
        $prefill = is_array($extract['fields'] ?? null) ? $extract['fields'] : [];

        $data = [
            'name' => $case->company_name,
            'address' => self::addressLine($case),
            'phone' => $case->intake !== null
                ? $case->intake->customer_phone
                : (is_string($fields['phone'] ?? null) ? $fields['phone'] : null)
                    ?? (is_string($prefill['phone'] ?? null) ? $prefill['phone'] : null),
            'website' => $case->website_url
                ?? (is_string($fields['website'] ?? null) ? $fields['website'] : null),
            'category' => is_string($fields['category'] ?? null)
                ? $fields['category']
                : (is_string($prefill['category'] ?? null) ? $prefill['category'] : null),
            'opening_hours' => is_string($fields['opening_hours'] ?? null)
                ? $fields['opening_hours']
                : (is_string($prefill['opening_hours'] ?? null) ? $prefill['opening_hours'] : null),
            'services' => is_string($fields['services'] ?? null)
                ? $fields['services']
                : (is_string($prefill['services'] ?? null) ? $prefill['services'] : null),
            'agency_create_consent_at' => $case->agency_create_consent_at?->toIso8601String(),
            'agency_create_consent_text' => $case->agency_create_consent_text,
            'agency_create_consent_version' => AgencyCreateConsent::VERSION,
        ];

        $tasks = self::all($case);
        $tasks[] = [
            'type' => self::TYPE_CREATE_PROFILE,
            'label' => 'Google-profiel aanmaken voor '.$case->company_name.' en eigendom overdragen aan de klant',
            'open' => true,
            'created_at' => now()->toIso8601String(),
            'completed_at' => null,
            'data' => $data,
        ];
        $case->tasks = $tasks;
        $case->save();

        return $case->fresh() ?? $case;
    }

    /**
     * @return array{completed: bool, case: ProfielbeheerCase, already_done: bool}
     */
    public static function markProfileCreated(ProfielbeheerCase $case, ?Carbon $at = null): array
    {
        $at ??= now();
        if (self::isProfileCreated($case)) {
            return ['completed' => true, 'case' => $case, 'already_done' => true];
        }

        $tasks = self::all($case);
        $found = false;
        foreach ($tasks as $i => $row) {
            if (($row['type'] ?? null) !== self::TYPE_CREATE_PROFILE) {
                continue;
            }
            $tasks[$i]['open'] = false;
            $tasks[$i]['completed_at'] = $at->toIso8601String();
            $found = true;
        }
        if (! $found) {
            $tasks[] = [
                'type' => self::TYPE_CREATE_PROFILE,
                'label' => 'Google-profiel aanmaken voor '.$case->company_name.' en eigendom overdragen aan de klant',
                'open' => false,
                'created_at' => $at->toIso8601String(),
                'completed_at' => $at->toIso8601String(),
                'data' => [],
            ];
        }

        $case->tasks = $tasks;
        $status = is_array($case->access_status) ? $case->access_status : [];
        $status['profile_created_at'] = $at->toIso8601String();
        $case->access_status = $status;
        $case->save();

        return ['completed' => true, 'case' => $case->fresh() ?? $case, 'already_done' => false];
    }

    /**
     * @param  array<string, mixed>  $task
     * @return array<string, mixed>
     */
    public static function dagbordRow(ProfielbeheerCase $case, array $task): array
    {
        return [
            'code' => $case->code,
            'company_name' => $case->company_name,
            'type' => $task['type'] ?? null,
            'label' => $task['label'] ?? null,
            'open' => ($task['open'] ?? true) === true,
            'created_at' => $task['created_at'] ?? null,
            'completed_at' => $task['completed_at'] ?? null,
            'data' => is_array($task['data'] ?? null) ? $task['data'] : [],
            'agency_create_consent_at' => $case->agency_create_consent_at?->toIso8601String(),
            'agency_create_consent_text' => $case->agency_create_consent_text,
            'agency_create_consent_version' => $case->agency_create_consent_at !== null
                ? AgencyCreateConsent::VERSION
                : null,
            'customer_url' => $case->customerUrl(),
            'status_json_url' => $case->statusJsonUrl(),
        ];
    }

    private static function addressLine(ProfielbeheerCase $case): ?string
    {
        $intake = $case->intake;
        if ($intake === null) {
            return null;
        }
        $parts = array_filter([
            $intake->address_line,
            trim(implode(' ', array_filter([
                is_string($intake->address_postal_code) ? $intake->address_postal_code : null,
                $intake->address_city,
            ]))),
        ], static fn (?string $p): bool => is_string($p) && trim($p) !== '');

        return $parts === [] ? null : implode(', ', $parts);
    }
}
