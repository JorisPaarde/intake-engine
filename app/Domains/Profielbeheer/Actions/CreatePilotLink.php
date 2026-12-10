<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Actions;

use App\Domains\Intake\Actions\CreateIntake;
use App\Domains\Intake\Models\Intake;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Enums\ContributionMode;
use App\Enums\IntakeSource;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CreatePilotLink
{
    public function __construct(
        private readonly CreateIntake $createIntake,
        private readonly DetectAndStoreBusinessProfile $detectAndStoreBusinessProfile,
    ) {}

    /**
     * @param  array{
     *     company_name: string,
     *     customer_name: string,
     *     customer_email: string,
     *     customer_phone?: string|null,
     *     website_url?: string|null,
     *     kvk_number?: string|null,
     *     address_line: string,
     *     address_postal_code: string,
     *     address_house_number: int|string,
     *     address_house_number_addition?: string|null,
     *     address_city: string,
     *     run_detection?: bool
     * }  $data
     * @return array{intake: Intake, case: ProfielbeheerCase, url: string}
     */
    public function handle(User $creator, array $data): array
    {
        return DB::transaction(function () use ($creator, $data): array {
            $intake = $this->createIntake->handle($creator, [
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'],
                'customer_phone' => $data['customer_phone'] ?? null,
                'address_line' => $data['address_line'],
                'address_postal_code' => $data['address_postal_code'],
                'address_house_number' => $data['address_house_number'],
                'address_house_number_addition' => $data['address_house_number_addition'] ?? null,
                'address_city' => $data['address_city'],
                'template_key' => 'profielbeheer',
                'workflow_mode' => ContributionMode::Customer,
                'source' => IntakeSource::Installer,
                'token_ttl_hours' => max(24, (int) config('profielbeheer.pilot_token_ttl_days', 90) * 24),
                'activity_actor_type' => 'user',
                'activity_properties' => [
                    'profielbeheer_pilot' => true,
                ],
            ]);

            $case = ProfielbeheerCase::query()->create([
                'intake_id' => $intake->id,
                'code' => ProfielbeheerCase::generateCode(),
                'company_name' => $data['company_name'],
                'website_url' => isset($data['website_url']) ? trim((string) $data['website_url']) : null,
                'kvk_number' => isset($data['kvk_number']) ? trim((string) $data['kvk_number']) : null,
            ]);

            if (($data['run_detection'] ?? true) === true) {
                $this->detectAndStoreBusinessProfile->handle($case->fresh());
            }

            return [
                'intake' => $intake->fresh(),
                'case' => $case->fresh(),
                'url' => $case->customerUrl(),
            ];
        });
    }
}
