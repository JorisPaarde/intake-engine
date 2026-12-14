<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Actions;

use App\Domains\Intake\Actions\CreateIntake;
use App\Domains\Profielbeheer\Contracts\BusinessProfileLookupInterface;
use App\Domains\Profielbeheer\Enums\CaseStatus;
use App\Domains\Profielbeheer\Enums\EntryChannel;
use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Domains\Profielbeheer\Enums\VerificationStatus;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Publieke website-start: minimale gegevens → case + Places-lookup (soft-fail → onbekend).
 */
final class CreateProfielbeheerWebsiteCase
{
    public function __construct(
        private readonly CreateIntake $createIntake,
        private readonly BusinessProfileLookupInterface $businessProfileLookup,
        private readonly ApplyProfielbeheerProfilePresence $applyProfilePresence,
    ) {}

    /**
     * @param  array{
     *   company_name: string,
     *   place_or_address: string,
     *   contact_name: string,
     *   email: string,
     *   phone: string,
     *   branche?: string|null
     * }  $data
     */
    public function handle(array $data, ?User $creator = null): ProfielbeheerCase
    {
        $creator ??= $this->resolveCreator();
        $companyName = trim($data['company_name']);
        $placeOrAddress = trim($data['place_or_address']);
        $contactName = trim($data['contact_name']);
        $email = trim($data['email']);
        $phone = trim($data['phone']);
        $branche = isset($data['branche']) ? trim((string) $data['branche']) : '';
        $branche = $branche !== '' ? Str::lower($branche) : null;

        $address = $this->resolveAddress($placeOrAddress);

        return DB::transaction(function () use (
            $creator,
            $companyName,
            $placeOrAddress,
            $contactName,
            $email,
            $phone,
            $branche,
            $address,
        ): ProfielbeheerCase {
            $intake = $this->createIntake->handle($creator, [
                'customer_name' => $contactName,
                'customer_email' => $email,
                'customer_phone' => $phone,
                'address_line' => $address['address_line'],
                'address_postal_code' => $address['address_postal_code'],
                'address_house_number' => $address['address_house_number'],
                'address_city' => $address['address_city'],
                'template_key' => (string) config('profielbeheer.template_key', 'profielbeheer'),
                'internal_note' => 'Profielbeheer website-start',
                'activity_actor_type' => 'system',
                'activity_properties' => [
                    'profielbeheer_entry' => EntryChannel::Website->value,
                    'profielbeheer_branche' => $branche,
                ],
            ]);

            $slugBase = Str::slug($companyName.'-'.($address['address_city'] ?: 'nl'));
            $slug = ($slugBase !== '' ? $slugBase : 'website').'-'.now()->format('YmdHis').'-'.Str::lower(Str::random(4));

            $case = ProfielbeheerCase::query()->create([
                'intake_id' => $intake->id,
                'code' => ProfielbeheerCase::generateCode(),
                'slug' => $slug,
                'company_name' => $companyName,
                'website_url' => null,
                'kvk_number' => null,
                'place_id' => null,
                'entry' => EntryChannel::Website,
                'case_status' => CaseStatus::Intake,
                'profile_presence' => ProfilePresence::Onbekend,
                'is_claimed' => null,
                'verification_status' => VerificationStatus::Unknown,
                'access_route' => null,
                'trial_months' => 0,
                'aanvraag' => [
                    'naam' => $contactName,
                    'telefoon' => $phone,
                    'email' => $email,
                    'plaats_of_adres' => $placeOrAddress,
                    'branche' => $branche,
                    'keuze' => 'website-start',
                    'at' => now()->toIso8601String(),
                ],
                'confirmed_fields' => [
                    'company_name' => $companyName,
                    'address' => $placeOrAddress,
                    'phone' => $phone,
                    'work_area' => $address['address_city'],
                    '_from_website_start' => true,
                    '_branche' => $branche,
                ],
            ]);

            $this->applyLookup($case, $address);

            return $case->fresh(['intake']) ?? $case;
        });
    }

    /**
     * @param  array{address_line: string, address_postal_code: string, address_house_number: int, address_city: string}  $address
     */
    private function applyLookup(ProfielbeheerCase $case, array $address): void
    {
        try {
            $lookup = $this->businessProfileLookup->lookup(
                $case->company_name,
                $address['address_line'],
                $address['address_city'],
                $address['address_postal_code'] !== '1234AB' ? $address['address_postal_code'] : null,
            );
        } catch (Throwable $e) {
            report($e);
            $lookup = null;
        }

        if ($lookup === null) {
            $case->profile_lookup_raw = [
                'presence' => ProfilePresence::Onbekend->value,
                'provider' => 'fallback',
                'note' => 'Lookup mislukt; de klant bevestigt of er een Google-profiel is.',
            ];
            $this->applyProfilePresence->handle($case, ProfilePresence::Onbekend, null);

            return;
        }

        $case->place_id = $lookup->placeId;
        $case->profile_lookup_raw = [
            ...$lookup->toArray(),
            'formatted_address' => $lookup->formattedAddress,
            'display_name' => $lookup->displayName,
        ];
        $this->applyProfilePresence->handle($case, $lookup->presence, $lookup->isClaimed);
    }

    /**
     * @return array{address_line: string, address_postal_code: string, address_house_number: int, address_city: string}
     */
    private function resolveAddress(string $placeOrAddress): array
    {
        // CreateIntake eist NL-postcode [1-9]…; 0000AA faalt. Dummy alleen als er geen code in de tekst zit.
        $postalCode = $this->guessPostalCode($placeOrAddress) ?? '1234AB';
        $houseNumber = $this->guessHouseNumber($placeOrAddress) ?? 1;

        // Alleen plaatsnaam → city + placeholder straat; anders hele regel als adresregel.
        $looksLikeCityOnly = preg_match('/\d/', $placeOrAddress) !== 1
            && mb_strlen($placeOrAddress) <= 60;

        if ($looksLikeCityOnly) {
            return [
                'address_line' => $placeOrAddress,
                'address_postal_code' => $postalCode,
                'address_house_number' => $houseNumber,
                'address_city' => $placeOrAddress,
            ];
        }

        $city = $this->guessCity($placeOrAddress) ?? $placeOrAddress;

        return [
            'address_line' => $placeOrAddress,
            'address_postal_code' => $postalCode,
            'address_house_number' => $houseNumber,
            'address_city' => $city,
        ];
    }

    private function guessPostalCode(string $address): ?string
    {
        if (preg_match('/\b([1-9][0-9]{3})\s*([A-Za-z]{2})\b/', $address, $m) === 1) {
            return strtoupper($m[1].$m[2]);
        }

        return null;
    }

    private function guessHouseNumber(string $address): ?int
    {
        if (preg_match('/\b(\d{1,4})\b/', $address, $m) === 1) {
            return (int) $m[1];
        }

        return null;
    }

    private function guessCity(string $address): ?string
    {
        // "Straat 12, 2011 RD Haarlem" of "… Haarlem"
        if (preg_match('/\b[1-9]\d{3}\s*[A-Za-z]{2}\s+([A-Za-zÀ-öø-ÿ\'\-\s]{2,60})\s*$/u', $address, $m) === 1) {
            return trim($m[1]);
        }
        if (preg_match('/,\s*([A-Za-zÀ-öø-ÿ\'\-\s]{2,60})\s*$/u', $address, $m) === 1) {
            return trim($m[1]);
        }

        return null;
    }

    private function resolveCreator(): User
    {
        $email = (string) config('profielbeheer.pilot_creator_email', '');
        $user = $email !== ''
            ? User::query()->where('email', $email)->first()
            : null;

        // Staging: zelfde fallback als staging-profielbeheer-pilots.yml (eerste user). Productie vereist een ingestelde aanmaker.
        if ($user === null && app()->environment('staging')) {
            $user = User::query()->orderBy('id')->first();
        }

        if ($user === null) {
            throw new RuntimeException(
                'Geen website-start aanmaker gevonden. Zet PROFIELBEHEER_PILOT_CREATOR_EMAIL.'
            );
        }

        return $user;
    }
}
