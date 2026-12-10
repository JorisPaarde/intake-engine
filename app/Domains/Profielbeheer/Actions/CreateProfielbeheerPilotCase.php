<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Actions;

use App\Domains\Intake\Actions\CreateIntake;
use App\Domains\Profielbeheer\Enums\CaseStatus;
use App\Domains\Profielbeheer\Enums\EntryChannel;
use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Domains\Profielbeheer\Enums\VerificationStatus;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Support\AgencyCreateConsent;
use App\Domains\Profielbeheer\Support\CaseTasks;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

final class CreateProfielbeheerPilotCase
{
    public function __construct(
        private readonly CreateIntake $createIntake,
        private readonly IngestWebsiteFixturesForCase $ingestWebsiteFixturesForCase,
        private readonly ApplyProfielbeheerProfilePresence $applyProfilePresence,
    ) {}

    /**
     * @return array{case: ProfielbeheerCase, persona: string}
     */
    public function handle(string $persona, ?User $creator = null, ?int $trialMonths = null): array
    {
        $persona = strtolower(trim($persona));
        /** @var array<string, array<string, mixed>> $personas */
        $personas = config('profielbeheer.personas', []);
        if (! isset($personas[$persona])) {
            throw new InvalidArgumentException("Onbekende persona [{$persona}]; kies jamie, de-kwast, de-kwast-klaar, joris-e2e, onbekend-schilder, route-nee of claim-nee.");
        }

        $definition = $personas[$persona];
        $creator ??= $this->resolveCreator();
        $resolvedTrial = $trialMonths ?? (int) ($definition['trial_months'] ?? 0);
        if ($resolvedTrial < 0) {
            throw new InvalidArgumentException('trial_months mag niet negatief zijn.');
        }

        return DB::transaction(function () use ($persona, $definition, $creator, $resolvedTrial): array {
            $intake = $this->createIntake->handle($creator, [
                'customer_name' => (string) $definition['customer_name'],
                'customer_email' => (string) $definition['customer_email'],
                'customer_phone' => isset($definition['customer_phone']) ? (string) $definition['customer_phone'] : null,
                'address_line' => (string) $definition['address_line'],
                'address_postal_code' => (string) $definition['address_postal_code'],
                'address_house_number' => (int) $definition['address_house_number'],
                'address_city' => (string) $definition['address_city'],
                'template_key' => (string) config('profielbeheer.template_key', 'profielbeheer'),
                'internal_note' => 'Profielbeheer pilot '.$persona,
                'activity_actor_type' => 'system',
                'activity_properties' => ['profielbeheer_persona' => $persona],
            ]);

            $presence = ProfilePresence::from((string) $definition['profile_presence']);
            $entry = EntryChannel::tryFrom((string) ($definition['entry'] ?? 'mail')) ?? EntryChannel::Mail;
            /** @var array<string, mixed> $prefill */
            $prefill = is_array($definition['prefill'] ?? null) ? $definition['prefill'] : [];
            if (isset($definition['kvk_number']) && is_string($definition['kvk_number'])) {
                $prefill['kvk'] = $definition['kvk_number'];
            }

            /** @var array<string, mixed>|null $accessStatus */
            $accessStatus = is_array($definition['access_status'] ?? null)
                ? $definition['access_status']
                : null;

            $case = ProfielbeheerCase::query()->create([
                'intake_id' => $intake->id,
                'code' => ProfielbeheerCase::generateCode(),
                'slug' => $entry->value.'-'.$persona.'-'.now()->format('YmdHis').'-'.Str::lower(Str::random(4)),
                'company_name' => (string) $definition['company_name'],
                'website_url' => $definition['website_url'] ?? null,
                'kvk_number' => $definition['kvk_number'] ?? null,
                'place_id' => $definition['place_id'] ?? null,
                'entry' => $entry,
                'case_status' => CaseStatus::Intake,
                'profile_presence' => $presence,
                'is_claimed' => $definition['is_claimed'] ?? null,
                'verification_status' => VerificationStatus::Unknown,
                'access_route' => $presence === ProfilePresence::HeeftProfiel
                    ? (string) config('profielbeheer.default_access_route', 'invite_manager')
                    : null,
                'trial_months' => $resolvedTrial,
                'confirmed_fields' => $prefill,
                'access_status' => $accessStatus,
            ]);

            $this->applyProfilePresence->handle(
                $case,
                $presence,
                is_bool($definition['is_claimed'] ?? null) ? $definition['is_claimed'] : null,
            );

            // applyProfilePresence overschrijft access_route; access_status uit persona behouden.
            if ($accessStatus !== null) {
                $case->access_status = $accessStatus;
                $case->save();
            }

            $fixtureSlug = (string) ($definition['fixture_slug'] ?? '');
            if ($fixtureSlug !== '') {
                try {
                    $this->ingestWebsiteFixturesForCase->handle($case->fresh() ?? $case, $fixtureSlug);
                } catch (RuntimeException $e) {
                    // Staging/production deploys sluiten tests/fixtures uit; persona-prefill blijft leidend.
                    report($e);
                }
            }

            $case = $case->fresh(['intake']) ?? $case;
            if (($definition['seed_state'] ?? null) === 'profile_ready') {
                $case = $this->seedProfileReady($case);
            }

            return [
                'case' => $case->fresh(['intake']) ?? $case,
                'persona' => $persona,
            ];
        });
    }

    /**
     * UX-pilot: akkoord + toestemming + profile-created (geen klaar-mail).
     */
    private function seedProfileReady(ProfielbeheerCase $case): ProfielbeheerCase
    {
        $case = app(AcceptProfielbeheerAgreement::class)->handle($case);
        $case = $case->fresh() ?? $case;

        $case->agency_create_consent_at = now();
        $case->agency_create_consent_text = AgencyCreateConsent::TEXT;
        $fields = is_array($case->confirmed_fields) ? $case->confirmed_fields : [];
        $fields['_agency_create_ok'] = true;
        $fields['_agency_create_consent_version'] = AgencyCreateConsent::VERSION;
        $fields['_website_confirmed'] = true;
        $fields['_no_website_done'] = true;
        $fields['_decisions'] = ['company' => 'ok', 'work' => 'ok', 'where_when' => 'ok'];
        $case->confirmed_fields = $fields;
        $case->save();

        $case = CaseTasks::ensureCreateProfileTask($case->fresh() ?? $case);
        $marked = CaseTasks::markProfileCreated($case);

        return $marked['case'];
    }

    private function resolveCreator(): User
    {
        $email = (string) config('profielbeheer.pilot_creator_email', '');
        $user = $email !== ''
            ? User::query()->where('email', $email)->first()
            : null;

        if ($user === null) {
            throw new RuntimeException(
                'Geen pilot-aanmaker gevonden. Zet PROFIELBEHEER_PILOT_CREATOR_EMAIL of maak eerst een installateur aan.'
            );
        }

        return $user;
    }
}
