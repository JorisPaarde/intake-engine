<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Services\Gbp;

use App\Domains\Profielbeheer\DTOs\GbpMonthlyMetrics;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Support\GbpLocationId;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Resolves monthly GBP action metrics for a case with graceful fallback (never throws).
 */
final class MonthlyGbpMetricsResolver
{
    public function __construct(
        private readonly GbpOAuthService $oauth,
        private readonly GbpPerformanceClient $performance,
    ) {}

    public function enabled(): bool
    {
        return (bool) config('services.google_business_profile.enabled', false)
            && $this->oauth->isConfigured();
    }

    public function resolve(ProfielbeheerCase $case, ?Carbon $month = null, bool $includePrevious = true): ?GbpMonthlyMetrics
    {
        $month ??= now()->subMonthNoOverflow();
        $monthKey = $month->copy()->startOfMonth()->format('Y-m');

        if (! $this->enabled()) {
            return $this->fromCacheIfMatching($case, $monthKey);
        }

        $locationId = GbpLocationId::normalize($case->gbp_location_id);
        if ($locationId === null) {
            return null;
        }

        if (! $this->oauth->isConnected()) {
            Log::warning('GBP Performance skipped: OAuth not connected', [
                'case_id' => $case->id,
            ]);

            return $this->fromCacheIfMatching($case, $monthKey);
        }

        $cached = $this->fromCacheIfMatching($case, $monthKey);
        if ($cached !== null && $this->cacheIsFresh($case)) {
            return $cached;
        }

        try {
            $metrics = $this->performance->fetchMonthTotals($locationId, $month->copy()->startOfMonth(), $includePrevious);
        } catch (Throwable $e) {
            Log::warning('GBP Performance resolve failed', [
                'case_id' => $case->id,
                'reason' => $e->getMessage(),
            ]);

            return $this->fromCacheIfMatching($case, $monthKey);
        }

        if ($metrics === null) {
            return $this->fromCacheIfMatching($case, $monthKey);
        }

        $this->storeCache($case, $metrics);

        return $metrics;
    }

    /**
     * Mail-template placeholders. Missing metrics → null (hidden by {{#if}}).
     *
     * @return array<string, mixed>
     */
    public function mailPlaceholders(ProfielbeheerCase $case, ?Carbon $month = null): array
    {
        $metrics = $this->resolve($case, $month);

        if ($metrics === null) {
            return [
                'has_gbp_actions' => false,
                'belklikken' => null,
                'routeverzoeken' => null,
                'websitekliks' => null,
                'keer_gebeld' => null,
                'gbp_metrics_unavailable' => true,
            ];
        }

        // Zero is a real measured value — show it. Do not show "—" for missing.
        $bel = $this->formatNlCount($metrics->callClicks);
        $route = $this->formatNlCount($metrics->directionRequests);
        $web = $this->formatNlCount($metrics->websiteClicks);

        $prev = $metrics->previousMonth;
        $belPrev = $prev !== null ? $this->formatNlCount($prev->callClicks) : null;
        $routePrev = $prev !== null ? $this->formatNlCount($prev->directionRequests) : null;
        $webPrev = $prev !== null ? $this->formatNlCount($prev->websiteClicks) : null;

        return [
            'has_gbp_actions' => true,
            'belklikken' => $bel,
            'routeverzoeken' => $route,
            'websitekliks' => $web,
            // Geen legacy «keer gebeld» naast belklikken (dubbele regel).
            'keer_gebeld' => null,
            'belklikken_vorige' => $belPrev,
            'routeverzoeken_vorige' => $routePrev,
            'websitekliks_vorige' => $webPrev,
            'gbp_metrics_unavailable' => false,
        ];
    }

    public function formatNlCount(int $value): string
    {
        return number_format($value, 0, ',', '.');
    }

    private function fromCacheIfMatching(ProfielbeheerCase $case, string $monthKey): ?GbpMonthlyMetrics
    {
        $cache = is_array($case->gbp_performance_cache) ? $case->gbp_performance_cache : null;
        if ($cache === null) {
            return null;
        }
        $metrics = GbpMonthlyMetrics::fromCacheArray($cache);
        if ($metrics === null || $metrics->monthKey !== $monthKey) {
            return null;
        }

        return $metrics;
    }

    private function cacheIsFresh(ProfielbeheerCase $case): bool
    {
        $fetchedAt = $case->gbp_performance_fetched_at;
        if ($fetchedAt === null) {
            return false;
        }

        $ttlHours = max(1, (int) config('services.google_business_profile.cache_ttl_hours', 12));

        return $fetchedAt->greaterThan(now()->subHours($ttlHours));
    }

    private function storeCache(ProfielbeheerCase $case, GbpMonthlyMetrics $metrics): void
    {
        $case->gbp_performance_cache = $metrics->toCacheArray();
        $case->gbp_performance_fetched_at = now();
        $case->save();
    }
}
