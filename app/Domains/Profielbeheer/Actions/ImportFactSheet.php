<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Actions;

use App\Domains\Intake\Actions\CreateIntake;
use App\Domains\Profielbeheer\Enums\AcceptedVia;
use App\Domains\Profielbeheer\Enums\CaseStatus;
use App\Domains\Profielbeheer\Enums\EntryChannel;
use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Domains\Profielbeheer\Enums\VerificationStatus;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

/**
 * Importeert een schilders-feitenblad (brief/QR-keten) of werkt hem idempotent bij.
 */
final class ImportFactSheet
{
    public function __construct(
        private readonly CreateIntake $createIntake,
        private readonly ApplyProfielbeheerProfilePresence $applyProfilePresence,
    ) {}

    /**
     * @param  array<string, mixed>  $sheet
     * @param  array{
     *   entry?: string,
     *   aanvraag_naam?: string|null,
     *   aanvraag_telefoon?: string|null,
     *   aanvraag_keuze?: string|null,
     *   aanvraag_at?: string|null,
     *   trial_months?: int|null,
     *   fresh?: bool
     * }  $options
     * @return array{case: ProfielbeheerCase, created: bool, url: string|null}
     */
    public function handle(array $sheet, array $options = [], ?User $creator = null): array
    {
        $entry = EntryChannel::from((string) ($options['entry'] ?? EntryChannel::Brief->value));
        $slug = $this->stringValue($sheet['slug'] ?? null);
        $placeId = $this->nestedString($sheet, ['maps', 'place_id']);
        if ($slug === null && $placeId === null) {
            throw new InvalidArgumentException('Feitenblad mist slug én maps.place_id.');
        }

        $fresh = (bool) ($options['fresh'] ?? false);
        if ($fresh && $slug !== null) {
            // Nieuwe case in eerste staat; bestaande cases blijven onaangeroerd.
            $slug = $slug.'-fresh-'.now()->format('YmdHis').'-'.Str::lower(Str::random(4));
        }

        $creator ??= $this->resolveCreator();
        $keuze = $this->normalizeKeuze($options['aanvraag_keuze'] ?? null);
        $aanvraagAt = $this->parseAt($options['aanvraag_at'] ?? null);

        return DB::transaction(function () use ($sheet, $options, $entry, $slug, $placeId, $creator, $keuze, $aanvraagAt, $fresh): array {
            $existing = $fresh ? null : $this->findExisting($placeId, $slug);
            $created = $existing === null;

            $companyName = $this->nestedString($sheet, ['naam', 'waarde']) ?? 'Onbekend bedrijf';
            $address = $this->nestedString($sheet, ['adres', 'waarde']);
            $city = $this->nestedString($sheet, ['plaats', 'waarde']);
            $phone = $this->nestedString($sheet, ['telefoon', 'nummer']);
            $website = $this->nestedString($sheet, ['website', 'url']);
            $claimed = $this->nestedBool($sheet, ['geclaimd', 'waarde']);
            $presence = $this->presenceFromSheet($placeId, $claimed);
            $category = $this->nestedString($sheet, ['hoofdcategorie', 'waarde']);
            $hoursPresent = $this->nestedBool($sheet, ['openingstijden_aanwezig', 'waarde']);

            $aanvraagName = trim((string) ($options['aanvraag_naam'] ?? ''));
            $aanvraagName = $aanvraagName !== '' ? $aanvraagName : null;
            $aanvraagPhone = trim((string) ($options['aanvraag_telefoon'] ?? ''));
            $aanvraagPhone = $aanvraagPhone !== '' ? $aanvraagPhone : null;

            $prefill = [
                'company_name' => $companyName,
                'address' => $address,
                'phone' => $aanvraagPhone ?? $phone,
                'website' => $website,
                'services' => $category,
                'brands' => null,
                'work_area' => $city,
                'opening_hours' => $hoursPresent === true ? 'Aanwezig op Google' : null,
                'reviews_count' => $this->nestedInt($sheet, ['reviews', 'waarde']),
                'photos_count' => $this->nestedInt($sheet, ['fotos', 'waarde']),
                'main_category' => $category,
                '_from_fact_sheet' => true,
                '_website_confirmed' => $website !== null && $website !== '',
            ];
            if ($website === null || $website === '') {
                $prefill['_website_confirmed'] = true;
            }

            $trialMonths = array_key_exists('trial_months', $options) && $options['trial_months'] !== null
                ? max(0, (int) $options['trial_months'])
                : ($entry === EntryChannel::Mail ? 2 : 0);

            $caseStatus = CaseStatus::Intake;
            $acceptedAt = null;
            $acceptedVia = null;
            if ($keuze === 'terugbellen') {
                $caseStatus = CaseStatus::Terugbellen;
            } elseif ($keuze === 'kennismaken' || $keuze === 'profiel-eerst') {
                $caseStatus = CaseStatus::Active;
                $acceptedAt = $aanvraagAt ?? now();
                $acceptedVia = AcceptedVia::Aanvraag;
            }

            $aanvraag = [
                'naam' => $aanvraagName,
                'telefoon' => $aanvraagPhone,
                'keuze' => $keuze,
                'at' => ($aanvraagAt ?? now())->toIso8601String(),
            ];

            if ($existing !== null) {
                $case = $existing;
                $case->company_name = $companyName;
                $case->website_url = $website;
                $case->place_id = $placeId;
                $case->slug = $slug ?? $case->slug;
                $case->entry = $entry;
                $case->trial_months = $trialMonths;
                $case->fact_sheet = $sheet;
                $case->aanvraag = $aanvraag;
                $case->confirmed_fields = array_merge(
                    is_array($case->confirmed_fields) ? $case->confirmed_fields : [],
                    $prefill,
                );
                if ($keuze !== null) {
                    $case->case_status = $caseStatus;
                    if ($acceptedAt !== null) {
                        $case->accepted_at = $acceptedAt;
                        $case->accepted_via = $acceptedVia;
                    }
                    if ($keuze === 'terugbellen') {
                        $case->accepted_at = null;
                        $case->accepted_via = null;
                        $case->terms_confirmed_at = null;
                    }
                }
                $case->save();
                $this->applyProfilePresence->handle($case, $presence, $claimed);
            } else {
                $importEmail = 'profielbeheer+'.Str::slug((string) ($slug ?: $placeId ?: 'case')).'@jpwebcreation.nl';
                $intake = $this->createIntake->handle($creator, [
                    'customer_name' => $aanvraagName ?? $companyName,
                    'customer_email' => $importEmail,
                    'customer_phone' => $aanvraagPhone ?? $phone,
                    'address_line' => $address ?? $city ?? 'Onbekend',
                    'address_postal_code' => $this->guessPostalCode($address) ?? '0000AA',
                    'address_house_number' => $this->guessHouseNumber($address) ?? 1,
                    'address_city' => $city ?? 'Onbekend',
                    'template_key' => (string) config('profielbeheer.template_key', 'profielbeheer'),
                    'internal_note' => 'Profielbeheer import '.$slug,
                    'activity_actor_type' => 'system',
                    'activity_properties' => [
                        'profielbeheer_entry' => $entry->value,
                        'profielbeheer_slug' => $slug,
                    ],
                ]);

                $case = ProfielbeheerCase::query()->create([
                    'intake_id' => $intake->id,
                    'code' => ProfielbeheerCase::generateCode(),
                    'slug' => $slug,
                    'company_name' => $companyName,
                    'website_url' => $website,
                    'place_id' => $placeId,
                    'entry' => $entry,
                    'case_status' => $caseStatus,
                    'profile_presence' => $presence,
                    'is_claimed' => $claimed,
                    'verification_status' => VerificationStatus::Unknown,
                    'access_route' => null,
                    'trial_months' => $trialMonths,
                    'accepted_at' => $acceptedAt,
                    'accepted_via' => $acceptedVia,
                    'aanvraag' => $aanvraag,
                    'fact_sheet' => $sheet,
                    'confirmed_fields' => $prefill,
                    'extraction_sources' => [
                        'reference_date' => null,
                        'site' => $slug,
                        'fields' => [],
                        'fact_sheet_internal' => true,
                    ],
                ]);
                $this->applyProfilePresence->handle($case, $presence, $claimed);
            }

            $case = $case->fresh(['intake']) ?? $case;
            $url = $case->case_status === CaseStatus::Terugbellen
                ? null
                : $case->profielbeheerUrl();

            return [
                'case' => $case,
                'created' => $created,
                'url' => $url,
            ];
        });
    }

    private function findExisting(?string $placeId, ?string $slug): ?ProfielbeheerCase
    {
        if ($placeId !== null && $placeId !== '') {
            $byPlace = ProfielbeheerCase::query()->where('place_id', $placeId)->first();
            if ($byPlace !== null) {
                return $byPlace;
            }
        }
        if ($slug !== null && $slug !== '') {
            return ProfielbeheerCase::query()->where('slug', $slug)->first();
        }

        return null;
    }

    private function presenceFromSheet(?string $placeId, ?bool $claimed): ProfilePresence
    {
        if ($placeId === null || $placeId === '') {
            return ProfilePresence::GeenProfiel;
        }
        if ($claimed === false) {
            return ProfilePresence::NietGeclaimd;
        }

        return ProfilePresence::HeeftProfiel;
    }

    private function normalizeKeuze(mixed $raw): ?string
    {
        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }
        $value = strtolower(trim($raw));

        return match ($value) {
            'kennismaken', 'profiel-eerst', 'terugbellen' => $value,
            default => throw new InvalidArgumentException("Onbekende aanvraag-keuze: {$raw}"),
        };
    }

    private function parseAt(mixed $raw): ?Carbon
    {
        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }

        return Carbon::parse($raw);
    }

    /**
     * @param  array<string, mixed>  $sheet
     * @param  list<string>  $path
     */
    private function nestedString(array $sheet, array $path): ?string
    {
        $node = $sheet;
        foreach ($path as $key) {
            if (! is_array($node) || ! array_key_exists($key, $node)) {
                return null;
            }
            $node = $node[$key];
        }
        if ($node === null) {
            return null;
        }
        if (! is_string($node) && ! is_numeric($node)) {
            return null;
        }
        $value = trim((string) $node);

        return $value === '' ? null : $value;
    }

    /**
     * @param  array<string, mixed>  $sheet
     * @param  list<string>  $path
     */
    private function nestedBool(array $sheet, array $path): ?bool
    {
        $node = $sheet;
        foreach ($path as $key) {
            if (! is_array($node) || ! array_key_exists($key, $node)) {
                return null;
            }
            $node = $node[$key];
        }
        if (! is_bool($node)) {
            return null;
        }

        return $node;
    }

    /**
     * @param  array<string, mixed>  $sheet
     * @param  list<string>  $path
     */
    private function nestedInt(array $sheet, array $path): ?int
    {
        $node = $sheet;
        foreach ($path as $key) {
            if (! is_array($node) || ! array_key_exists($key, $node)) {
                return null;
            }
            $node = $node[$key];
        }
        if (! is_int($node) && ! is_float($node) && ! (is_string($node) && is_numeric($node))) {
            return null;
        }

        return (int) $node;
    }

    private function stringValue(mixed $raw): ?string
    {
        if (! is_string($raw)) {
            return null;
        }
        $value = trim($raw);

        return $value === '' ? null : $value;
    }

    private function guessPostalCode(?string $address): ?string
    {
        if ($address === null) {
            return null;
        }
        if (preg_match('/\b([1-9][0-9]{3})\s*([A-Za-z]{2})\b/', $address, $m) === 1) {
            return strtoupper($m[1].$m[2]);
        }

        return null;
    }

    private function guessHouseNumber(?string $address): ?int
    {
        if ($address === null) {
            return null;
        }
        if (preg_match('/\b(\d{1,4})\b/', $address, $m) === 1) {
            return (int) $m[1];
        }

        return null;
    }

    private function resolveCreator(): User
    {
        $email = (string) config('profielbeheer.pilot_creator_email', '');
        $user = $email !== ''
            ? User::query()->where('email', $email)->first()
            : null;
        if ($user === null) {
            throw new RuntimeException(
                'Geen import-aanmaker gevonden. Zet PROFIELBEHEER_PILOT_CREATOR_EMAIL.'
            );
        }

        return $user;
    }
}
