<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Services;

use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Support\CaseTasks;
use App\Domains\Profielbeheer\Support\HelpPanel;
use App\Domains\Profielbeheer\Support\NextStepResolver;
use App\Domains\Profielbeheer\Support\ProfielbeheerFindings;

/**
 * JSON-status voor de persoonlijke profielbeheer-pagina (poll / API).
 */
final class StatusPresenter
{
    public function __construct(
        private readonly AccessInstructionBuilder $accessInstructions,
        private readonly NextStepResolver $nextStepResolver,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function present(ProfielbeheerCase $case): array
    {
        return $this->build($case);
    }

    /**
     * @return array<string, mixed>
     */
    public function build(ProfielbeheerCase $case): array
    {
        $case->loadMissing('intake');

        $offer = config('profielbeheer.offer', []);

        return [
            'code' => $case->code,
            'company_name' => $case->company_name,
            'website_url' => $case->website_url,
            'kvk_number' => $case->kvk_number,
            'place_id' => $case->place_id,
            'slug' => $case->slug,
            'entry' => $case->entry->value,
            'entry_label' => $case->entry->label(),
            'case_status' => $case->case_status->value,
            'case_status_label' => $case->case_status->label(),
            'profile_presence' => $case->profile_presence->value,
            'profile_presence_label' => $case->profile_presence->label(),
            'is_claimed' => $case->is_claimed,
            'verification_status' => $case->verification_status->value,
            'verification_status_label' => $case->verification_status->label(),
            'access_route' => $case->access_route ?? $case->defaultAccessRoute(),
            'trial_months' => $case->trialMonths(),
            'first_invoice_at' => $case->firstInvoiceAt()?->toIso8601String(),
            'accepted_at' => $case->accepted_at?->toIso8601String(),
            'accepted_via' => $case->accepted_via?->value,
            'terms_confirmed_at' => $case->terms_confirmed_at?->toIso8601String(),
            'agency_create_consent_at' => $case->agency_create_consent_at?->toIso8601String(),
            'agency_create_consent_text' => $case->agency_create_consent_text,
            'next_step' => $this->nextStepResolver->forCase($case),
            'has_search_console' => $case->has_search_console,
            'has_analytics' => $case->has_analytics,
            'callback_requested_at' => $case->callback_requested_at?->toIso8601String(),
            'callback' => HelpPanel::callbackLine($case),
            'open_callbacks' => ($callback = HelpPanel::callbackLine($case)) !== null ? [$callback] : [],
            'open_tasks' => array_map(
                static fn (array $task): array => CaseTasks::dagbordRow($case, $task),
                CaseTasks::open($case),
            ),
            'customer_url' => $case->customerUrl(),
            'access_step_url' => $case->accessStepUrl(),
            'access_status' => $case->accessStatusMap(),
            'access_instructions' => $this->accessInstructions->build($case),
            'findings' => ProfielbeheerFindings::forCase($case),
            'offer' => [
                'price_eur_excl_btw' => (int) ($offer['monthly_price_excl_btw'] ?? $offer['price_eur_excl_btw'] ?? 79),
                'posts_per_month' => (int) ($offer['posts_per_month'] ?? 4),
                'cancel_notice' => (string) ($offer['cancel_notice'] ?? 'Maandelijks opzegbaar.'),
                'pilot_free_months' => $case->trialMonths(),
            ],
            'terms_url' => (string) config('profielbeheer.terms_url'),
            'manager_email' => (string) config('profielbeheer.manager_email'),
        ];
    }
}
