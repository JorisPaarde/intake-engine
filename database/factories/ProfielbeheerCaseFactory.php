<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domains\Intake\Models\Intake;
use App\Domains\Profielbeheer\Enums\CaseStatus;
use App\Domains\Profielbeheer\Enums\EntryChannel;
use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Domains\Profielbeheer\Enums\VerificationStatus;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProfielbeheerCase>
 */
class ProfielbeheerCaseFactory extends Factory
{
    protected $model = ProfielbeheerCase::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'intake_id' => Intake::factory(),
            'code' => ProfielbeheerCase::generateCode(),
            'slug' => null,
            'company_name' => fake()->company(),
            'website_url' => fake()->optional()->url(),
            'kvk_number' => null,
            'place_id' => null,
            'entry' => EntryChannel::Mail,
            'case_status' => CaseStatus::Intake,
            'profile_presence' => ProfilePresence::GeenProfiel,
            'is_claimed' => null,
            'verification_status' => VerificationStatus::Unknown,
            'access_route' => null,
            'trial_months' => 0,
            'accepted_at' => null,
            'accepted_via' => null,
            'terms_confirmed_at' => null,
            'aanvraag' => null,
            'fact_sheet' => null,
            'confirmed_fields' => null,
            'access_status' => null,
            'website_pages' => null,
            'extraction_sources' => null,
            'profile_lookup_raw' => null,
        ];
    }
}
