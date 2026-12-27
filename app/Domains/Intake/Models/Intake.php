<?php

declare(strict_types=1);

namespace App\Domains\Intake\Models;

use App\Domains\AI\Models\AiRun;
use App\Domains\Intake\Services\EpOnlineService;
use App\Domains\Intake\Support\SurveyTemplates;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Enums\ContributionMode;
use App\Enums\IntakeSource;
use App\Enums\IntakeStatus;
use App\Models\Company;
use App\Models\User;
use Database\Factories\IntakeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property string $uuid
 * @property IntakeStatus $status
 * @property ContributionMode $workflow_mode
 * @property IntakeSource $source
 * @property string $access_token
 * @property bool $customer_access_enabled
 * @property Carbon|null $token_expires_at
 * @property Carbon|null $token_revoked_at
 * @property Carbon|null $started_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $reviewed_at
 * @property Carbon|null $reminder_sent_at
 * @property int|null $address_house_number
 * @property string|null $address_house_number_addition
 * @property int $progress_percent
 * @property bool $is_demo
 * @property array<string, mixed>|null $completeness_snapshot
 */
class Intake extends Model
{
    /** @use HasFactory<IntakeFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $fillable = [
        'uuid',
        'intake_template_version_id',
        'company_id',
        'created_by',
        'source',
        'status',
        'workflow_mode',
        'customer_name',
        'customer_email',
        'customer_phone',
        'address_line',
        'address_postal_code',
        'address_house_number',
        'address_house_number_addition',
        'address_city',
        'access_token',
        'customer_access_enabled',
        'token_expires_at',
        'token_revoked_at',
        'internal_note',
        'current_section_key',
        'current_question_key',
        'current_section_instance_key',
        'progress_percent',
        'is_demo',
        'started_at',
        'completed_at',
        'reviewed_at',
        'reminder_sent_at',
        'completeness_snapshot',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'status' => IntakeStatus::class,
            'workflow_mode' => ContributionMode::class,
            'source' => IntakeSource::class,
            'customer_access_enabled' => 'boolean',
            'token_expires_at' => 'datetime',
            'token_revoked_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
            'address_house_number' => 'integer',
            'progress_percent' => 'integer',
            'is_demo' => 'boolean',
            'completeness_snapshot' => 'array',
        ];
    }

    public function isAwaitingReview(): bool
    {
        return $this->status === IntakeStatus::Completed && $this->reviewed_at === null;
    }

    /**
     * Template-sleutel van deze opname (`airco`, `schilders`, …); leeg als de versie ontbreekt.
     */
    public function templateKey(): string
    {
        if (! $this->relationLoaded('templateVersion') && $this->intake_template_version_id === null) {
            return '';
        }

        $this->loadMissing('templateVersion.template');

        return (string) ($this->templateVersion?->template?->key ?? '');
    }

    /**
     * Airco is de standaard: zonder bekende template geldt het airco-gedrag.
     * Alles wat geen airco is (bijv. schilders) kent geen systeemkeuze, routes of goedkeuring.
     */
    public function isAircoSurvey(): bool
    {
        $key = $this->templateKey();

        return $key === '' || SurveyTemplates::isAirco($key);
    }

    protected static function booted(): void
    {
        static::creating(function (Intake $intake): void {
            if (! isset($intake->attributes['uuid'])) {
                $intake->uuid = (string) Str::uuid();
            }

            if (! isset($intake->attributes['source'])) {
                $intake->source = IntakeSource::Installer;
            }

            if (! isset($intake->attributes['company_id']) && isset($intake->attributes['created_by'])) {
                $companyId = User::query()
                    ->whereKey($intake->attributes['created_by'])
                    ->value('company_id');

                if ($companyId !== null) {
                    $intake->company_id = (int) $companyId;
                }
            }
        });
    }

    protected static function newFactory(): IntakeFactory
    {
        return IntakeFactory::new();
    }

    /** @return BelongsTo<IntakeTemplateVersion, $this> */
    public function templateVersion(): BelongsTo
    {
        return $this->belongsTo(IntakeTemplateVersion::class, 'intake_template_version_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** @return HasMany<IntakeAnswer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(IntakeAnswer::class);
    }

    /** @return HasMany<IntakeUpload, $this> */
    public function uploads(): HasMany
    {
        return $this->hasMany(IntakeUpload::class);
    }

    /** @return HasOne<ProfielbeheerCase, $this> */
    public function profielbeheerCase(): HasOne
    {
        return $this->hasOne(ProfielbeheerCase::class);
    }

    /** @return HasMany<IntakeNote, $this> */
    public function notes(): HasMany
    {
        return $this->hasMany(IntakeNote::class);
    }

    /** @return HasMany<IntakeAttentionPoint, $this> */
    public function attentionPoints(): HasMany
    {
        return $this->hasMany(IntakeAttentionPoint::class);
    }

    /** @return HasMany<IntakeExternalFact, $this> */
    public function externalFacts(): HasMany
    {
        return $this->hasMany(IntakeExternalFact::class);
    }

    /** @return HasMany<IntakeFollowUpRound, $this> */
    public function followUpRounds(): HasMany
    {
        return $this->hasMany(IntakeFollowUpRound::class)->orderBy('round_number');
    }

    /** @return HasOne<IntakeReview, $this> */
    public function review(): HasOne
    {
        return $this->hasOne(IntakeReview::class);
    }

    /** @return HasOne<GeneratedReport, $this> */
    public function report(): HasOne
    {
        return $this->hasOne(GeneratedReport::class);
    }

    /** @return HasMany<AiRun, $this> */
    public function aiRuns(): HasMany
    {
        return $this->hasMany(AiRun::class);
    }

    /** @return HasMany<IntakeActivityEvent, $this> */
    public function activityEvents(): HasMany
    {
        return $this->hasMany(IntakeActivityEvent::class);
    }

    /** @return HasMany<PipeRouteSession, $this> */
    public function pipeRouteSessions(): HasMany
    {
        return $this->hasMany(PipeRouteSession::class)->latest('id');
    }

    /** @return HasMany<DossierSubject, $this> */
    public function dossierSubjects(): HasMany
    {
        return $this->hasMany(DossierSubject::class);
    }

    /** @return HasMany<DossierRecord, $this> */
    public function dossierRecords(): HasMany
    {
        return $this->hasMany(DossierRecord::class);
    }

    /** @return HasMany<DossierDecisionArea, $this> */
    public function decisionAreas(): HasMany
    {
        return $this->hasMany(DossierDecisionArea::class);
    }

    /** @return HasMany<ContributionTask, $this> */
    public function contributionTasks(): HasMany
    {
        return $this->hasMany(ContributionTask::class);
    }

    /** @return HasMany<AircoRoom, $this> */
    public function aircoRooms(): HasMany
    {
        return $this->hasMany(AircoRoom::class)->orderBy('sort_order');
    }

    /** @return HasMany<AircoPlacementOption, $this> */
    public function aircoPlacements(): HasMany
    {
        return $this->hasMany(AircoPlacementOption::class);
    }

    /** @return HasMany<AircoInstallationOption, $this> */
    public function aircoInstallationOptions(): HasMany
    {
        return $this->hasMany(AircoInstallationOption::class)->orderByRaw('rank is null, rank')->orderBy('id');
    }

    /** @return HasMany<AircoConnection, $this> */
    public function aircoConnections(): HasMany
    {
        return $this->hasMany(AircoConnection::class);
    }

    /** @return HasOne<InstallationOutcome, $this> */
    public function outcome(): HasOne
    {
        return $this->hasOne(InstallationOutcome::class);
    }

    public function customerUrl(): string
    {
        return url('/o/'.$this->access_token);
    }

    public function isTokenValid(): bool
    {
        if (! $this->customer_access_enabled || $this->token_revoked_at !== null) {
            return false;
        }

        if ($this->token_expires_at !== null && $this->token_expires_at->isPast()) {
            return false;
        }

        return $this->status->isCustomerAccessible();
    }

    /**
     * Dutch postcode with a space (e.g. "2011 RD"). Stored value may be "2011RD".
     */
    public function formattedPostalCode(): string
    {
        $raw = strtoupper((string) preg_replace('/\s+/', '', (string) ($this->address_postal_code ?? '')));
        if (strlen($raw) === 6 && preg_match('/^[1-9]\d{3}[A-Z]{2}$/', $raw) === 1) {
            return substr($raw, 0, 4).' '.substr($raw, 4);
        }

        return trim((string) ($this->address_postal_code ?? ''));
    }

    public function fullAddress(): string
    {
        return collect([
            $this->address_line,
            trim($this->formattedPostalCode().' '.($this->address_city ?? '')),
        ])->filter()->implode(', ');
    }

    /**
     * Housing facts above step 1 (bouwjaar · woningtype …). Address stays in the
     * header only — no duplicate street line (BL-169 review).
     */
    public function customerPropertySummaryLine(): ?string
    {
        $parts = [];

        foreach ($this->knownHousingFactLines() as $line) {
            $label = mb_strtolower(trim($line['label']));
            $value = trim($line['value']);
            if ($label === '' || $value === '') {
                continue;
            }
            $parts[] = $label.' '.$value;
        }

        if ($parts === []) {
            return null;
        }

        return implode(' · ', $parts);
    }

    /**
     * True when BAG/EP (or similar) already contributed housing attributes we can
     * show as "bekende woninggegevens" / "pandgegevens" — not merely an address_verification status.
     */
    public function hasKnownHousingFacts(): bool
    {
        return $this->externalFacts()
            ->whereIn('fact_key', [
                'building_year',
                'floor_area_m2',
                'usage_purposes',
                'energy_label',
                'energy_demand',
                'building_type_inference',
                'building_height_m',
                'roof_type',
                'floor_count',
            ])
            ->exists();
    }

    /**
     * BAG zonder woonfunctie (of expliciet bedrijfspand) → pand i.p.v. woning (BL-166).
     */
    public function isNonResidentialProperty(): bool
    {
        $this->loadMissing(['answers', 'externalFacts']);

        $typeAnswer = $this->answers->firstWhere('question_key', 'building_type');
        $typeValue = is_array($typeAnswer?->value) ? ($typeAnswer->value['value'] ?? null) : null;
        if ($typeValue === 'commercial') {
            return true;
        }

        $usageFact = $this->externalFacts->firstWhere('fact_key', 'usage_purposes');
        $values = is_array($usageFact?->value) ? ($usageFact->value['values'] ?? null) : null;
        if (! is_array($values) || $values === []) {
            return false;
        }

        $normalized = array_values(array_filter(array_map(
            static fn (mixed $purpose): string => is_string($purpose) ? mb_strtolower(trim($purpose)) : '',
            $values,
        )));

        if ($normalized === []) {
            return false;
        }

        return ! in_array('woonfunctie', $normalized, true);
    }

    /** Klantlabel: “woninggegevens” of “pandgegevens”. */
    public function knownPropertyFactsNoun(): string
    {
        return $this->isNonResidentialProperty() ? 'pandgegevens' : 'woninggegevens';
    }

    public function knownPropertyFactsIntro(): string
    {
        $noun = $this->knownPropertyFactsNoun();

        return "Met jouw hulp kunnen we sneller je airco plaatsen. We gebruiken al bekende {$noun}. Jij laat alleen zien wat we nog nodig hebben.";
    }

    /**
     * Soft notice when BAG points to a non-residential use (e.g. Grote Markt 2).
     */
    public function nonResidentialCustomerNote(): ?string
    {
        if (! $this->isNonResidentialProperty()) {
            return null;
        }

        return 'Volgens de openbare registratie is dit geen woonfunctie (bijvoorbeeld een bedrijfspand of winkel). Controleer of dat klopt; je kunt gewoon verder.';
    }

    /**
     * Short customer-facing lines for already-known housing attributes (label → value).
     *
     * @return list<array{label: string, value: string}>
     */
    public function knownHousingFactLines(): array
    {
        $this->loadMissing(['answers', 'externalFacts', 'templateVersion.sections.questions.options']);

        $lines = [];
        $nonResidential = $this->isNonResidentialProperty();

        $yearAnswer = $this->answers->firstWhere('question_key', 'build_year');
        $yearNumber = is_array($yearAnswer?->value) ? ($yearAnswer->value['number'] ?? null) : null;
        if (is_numeric($yearNumber)) {
            $lines[] = ['label' => 'Bouwjaar', 'value' => (string) (int) $yearNumber];
        }

        $typeAnswer = $this->answers->firstWhere('question_key', 'building_type');
        $typeValue = is_array($typeAnswer?->value) ? ($typeAnswer->value['value'] ?? null) : null;
        if (is_string($typeValue) && $typeValue !== '') {
            $optionLabel = $this->templateVersion?->sections
                ->flatMap(static fn ($section) => $section->questions)
                ->firstWhere('key', 'building_type')
                ?->options
                ->firstWhere('value', $typeValue)
                ?->label;

            $lines[] = [
                'label' => $nonResidential ? 'Pandtype' : 'Woningtype',
                'value' => is_string($optionLabel) && $optionLabel !== '' ? $optionLabel : $typeValue,
            ];
        }

        $energyClass = $this->knownEnergyLabelClass();
        if ($energyClass !== null) {
            $lines[] = ['label' => 'Energielabel', 'value' => $energyClass];
        }

        return $lines;
    }

    /**
     * Soft customer note when EP-Online found no label or the lookup failed.
     * Null when a label letter is already shown (or no lookup was recorded).
     */
    public function energyLabelCustomerNote(): ?string
    {
        if ($this->knownEnergyLabelClass() !== null) {
            return null;
        }

        $this->loadMissing('externalFacts');

        $statusFact = $this->externalFacts->firstWhere('fact_key', 'energy_label_status');
        $status = is_array($statusFact?->value) ? ($statusFact->value['status'] ?? null) : null;

        if (! in_array($status, ['not_found', 'unavailable'], true)) {
            return null;
        }

        return 'Geen energielabel gevonden voor dit adres. Dat is geen probleem; je kunt gewoon verder.';
    }

    /**
     * Alleen een labelletter uit een echte bron (EP-Online), nooit demo/heuristiek (BL-166).
     */
    private function knownEnergyLabelClass(): ?string
    {
        $this->loadMissing('externalFacts');

        $energyFact = $this->externalFacts->firstWhere('fact_key', 'energy_label');
        if ($energyFact === null) {
            return null;
        }

        $trustedSources = [
            EpOnlineService::sourceName(),
            'epo',
            'EP-Online',
        ];
        if (! in_array($energyFact->source, $trustedSources, true)) {
            return null;
        }

        $class = $energyFact->value['value'] ?? null;

        if (! is_string($class)) {
            return null;
        }

        $trimmed = strtoupper(trim($class));

        return $trimmed === '' ? null : $trimmed;
    }
}
