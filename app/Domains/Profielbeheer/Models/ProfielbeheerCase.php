<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Models;

use App\Domains\Intake\Models\Intake;
use App\Domains\Profielbeheer\Enums\AcceptedVia;
use App\Domains\Profielbeheer\Enums\AccessType;
use App\Domains\Profielbeheer\Enums\CaseStatus;
use App\Domains\Profielbeheer\Enums\EntryChannel;
use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Domains\Profielbeheer\Enums\VerificationStatus;
use Database\Factories\ProfielbeheerCaseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $intake_id
 * @property string $code
 * @property string|null $slug
 * @property string $company_name
 * @property string|null $website_url
 * @property string|null $kvk_number
 * @property string|null $place_id
 * @property string|null $gbp_location_id
 * @property array<string, mixed>|null $gbp_performance_cache
 * @property Carbon|null $gbp_performance_fetched_at
 * @property EntryChannel $entry
 * @property CaseStatus $case_status
 * @property ProfilePresence $profile_presence
 * @property bool|null $is_claimed
 * @property VerificationStatus $verification_status
 * @property string|null $access_route
 * @property int|null $trial_months
 * @property Carbon|null $accepted_at
 * @property AcceptedVia|null $accepted_via
 * @property Carbon|null $terms_confirmed_at
 * @property Carbon|null $agency_create_consent_at
 * @property string|null $agency_create_consent_text
 * @property array<string, mixed>|null $aanvraag
 * @property array<string, mixed>|null $fact_sheet
 * @property array<string, mixed>|null $confirmed_fields
 * @property array<string, mixed>|null $access_status
 * @property array<int, mixed>|null $website_pages
 * @property array<string, mixed>|null $extraction_sources
 * @property array<string, mixed>|null $profile_lookup_raw
 * @property bool|null $has_search_console
 * @property bool|null $has_analytics
 * @property Carbon|null $callback_requested_at
 * @property array<string, mixed>|null $callback_payload
 * @property array<int, mixed>|null $tasks
 */
class ProfielbeheerCase extends Model
{
    /** @use HasFactory<ProfielbeheerCaseFactory> */
    use HasFactory;

    protected $table = 'profielbeheer_cases';

    protected static function newFactory(): ProfielbeheerCaseFactory
    {
        return ProfielbeheerCaseFactory::new();
    }

    protected $fillable = [
        'intake_id',
        'code',
        'slug',
        'company_name',
        'website_url',
        'kvk_number',
        'place_id',
        'gbp_location_id',
        'gbp_performance_cache',
        'gbp_performance_fetched_at',
        'entry',
        'case_status',
        'profile_presence',
        'is_claimed',
        'verification_status',
        'access_route',
        'trial_months',
        'accepted_at',
        'accepted_via',
        'terms_confirmed_at',
        'agency_create_consent_at',
        'agency_create_consent_text',
        'aanvraag',
        'fact_sheet',
        'confirmed_fields',
        'access_status',
        'website_pages',
        'extraction_sources',
        'profile_lookup_raw',
        'has_search_console',
        'has_analytics',
        'callback_requested_at',
        'callback_payload',
        'tasks',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'entry' => EntryChannel::class,
            'case_status' => CaseStatus::class,
            'profile_presence' => ProfilePresence::class,
            'verification_status' => VerificationStatus::class,
            'accepted_via' => AcceptedVia::class,
            'is_claimed' => 'boolean',
            'trial_months' => 'integer',
            'accepted_at' => 'datetime',
            'terms_confirmed_at' => 'datetime',
            'agency_create_consent_at' => 'datetime',
            'aanvraag' => 'array',
            'fact_sheet' => 'array',
            'confirmed_fields' => 'array',
            'access_status' => 'array',
            'website_pages' => 'array',
            'extraction_sources' => 'array',
            'profile_lookup_raw' => 'array',
            'gbp_performance_cache' => 'array',
            'gbp_performance_fetched_at' => 'datetime',
            'has_search_console' => 'boolean',
            'has_analytics' => 'boolean',
            'callback_requested_at' => 'datetime',
            'callback_payload' => 'array',
            'tasks' => 'array',
        ];
    }

    /** @return BelongsTo<Intake, $this> */
    public function intake(): BelongsTo
    {
        return $this->belongsTo(Intake::class);
    }

    public static function generateCode(): string
    {
        do {
            $code = Str::lower(Str::random(20));
        } while (self::query()->where('code', $code)->exists());

        return $code;
    }

    public function customerUrl(): string
    {
        return $this->intake->customerUrl();
    }

    public function profielbeheerUrl(): string
    {
        return url('/profielbeheer/'.$this->code);
    }

    public function statusJsonUrl(): string
    {
        return url('/profielbeheer/'.$this->code.'/status.json');
    }

    public function accessStepUrl(): string
    {
        return $this->profielbeheerUrl().'?stap=toegang';
    }

    public function formIsAvailable(): bool
    {
        return $this->case_status->hasFormLink();
    }

    public function needsTermsOnlyConfirmation(): bool
    {
        return $this->accepted_at !== null
            && $this->accepted_via === AcceptedVia::Aanvraag
            && $this->terms_confirmed_at === null;
    }

    /**
     * @return array<string, array{received: bool, received_at: string|null, label: string, type_label: string}>
     */
    public function accessStatusMap(): array
    {
        $stored = is_array($this->access_status) ? $this->access_status : [];
        $map = [];

        foreach (AccessType::cases() as $type) {
            $row = is_array($stored[$type->value] ?? null) ? $stored[$type->value] : [];
            $received = (bool) ($row['received'] ?? false);
            $map[$type->value] = [
                'received' => $received,
                'received_at' => is_string($row['received_at'] ?? null) ? $row['received_at'] : null,
                'label' => $type->customerStatusLabel($received),
                'type_label' => $type->label(),
            ];
        }

        return $map;
    }

    public function setAccessReceived(AccessType $type, bool $received, ?Carbon $at = null): void
    {
        $status = is_array($this->access_status) ? $this->access_status : [];
        $status[$type->value] = [
            'received' => $received,
            'received_at' => $received ? ($at ?? now())->toIso8601String() : null,
        ];
        $this->access_status = $status;
    }

    public function defaultAccessRoute(): string
    {
        return match ($this->profile_presence) {
            ProfilePresence::HeeftProfiel => (string) config('profielbeheer.default_access_route', 'invite_manager'),
            ProfilePresence::NietGeclaimd => 'claim_then_manager',
            ProfilePresence::GeenProfiel => 'agency_create_client_owner',
            ProfilePresence::Onbekend => 'unknown',
        };
    }

    /**
     * Null of ontbrekend betekent 0 (geen proefperiode).
     */
    public function trialMonths(): int
    {
        $months = $this->trial_months;

        return max(0, (int) ($months ?? 0));
    }

    public function hasTrial(): bool
    {
        return $this->trialMonths() > 0;
    }

    /**
     * Startdatum eerste factuur: direct bij akkoord, of na de gratis maanden.
     */
    public function firstInvoiceAt(?Carbon $from = null): ?Carbon
    {
        $start = $from ?? $this->accepted_at;
        if ($start === null) {
            return null;
        }

        $months = $this->trialMonths();
        if ($months === 0) {
            return $start->copy();
        }

        return $start->copy()->addMonthsNoOverflow($months);
    }
}
