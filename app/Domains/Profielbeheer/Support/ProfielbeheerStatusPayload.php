<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Support;

use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Services\StatusPresenter;

final class ProfielbeheerStatusPayload
{
    public function __construct(
        private readonly StatusPresenter $statusPresenter,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function forCase(ProfielbeheerCase $case): array
    {
        $case->loadMissing('intake');

        $payload = $this->statusPresenter->build($case);
        $intake = $case->intake;

        $googleReviewUrl = is_string($case->place_id) && $case->place_id !== ''
            ? 'https://search.google.com/local/writereview?placeid='.rawurlencode($case->place_id)
            : null;

        $payload['access'] = $payload['access_status'] ?? $case->accessStatusMap();
        unset($payload['access_status']);

        $payload['website_pages'] = $case->website_pages ?? [];
        $payload['extraction_sources'] = $case->extraction_sources ?? [];
        $payload['review_sources'] = [
            'google_write_review_url' => $googleReviewUrl,
            'extraction' => $case->extraction_sources['fields'] ?? [],
        ];
        $payload['links'] = [
            'customer_url' => $case->customerUrl(),
            'profielbeheer_url' => $case->profielbeheerUrl(),
            'access_step_url' => $case->accessStepUrl(),
            'photos_step_url' => $case->profielbeheerUrl().'?stap=fotos',
            'status_json_url' => $case->statusJsonUrl(),
        ];
        $payload['confirmed_fields'] = $case->confirmed_fields ?? [];
        $payload['intake'] = [
            'id' => $intake->id,
            'status' => $intake->status->value,
            'token_valid' => $intake->isTokenValid(),
        ];

        return $payload;
    }
}
