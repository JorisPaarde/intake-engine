<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Services\Gbp;

use App\Domains\Profielbeheer\DTOs\GbpMonthlyMetrics;
use App\Domains\Profielbeheer\Support\GbpLocationId;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Client for Business Profile Performance API fetchMultiDailyMetricsTimeSeries.
 */
final class GbpPerformanceClient
{
    public const METRIC_CALL_CLICKS = 'CALL_CLICKS';

    public const METRIC_DIRECTION_REQUESTS = 'BUSINESS_DIRECTION_REQUESTS';

    public const METRIC_WEBSITE_CLICKS = 'WEBSITE_CLICKS';

    /** @var list<string> */
    public const DEFAULT_METRICS = [
        self::METRIC_CALL_CLICKS,
        self::METRIC_DIRECTION_REQUESTS,
        self::METRIC_WEBSITE_CLICKS,
    ];

    public function __construct(
        private readonly GbpOAuthService $oauth,
    ) {}

    /**
     * Fetch and sum daily metrics for a calendar month. Returns null on any soft failure.
     */
    public function fetchMonthTotals(string $locationId, Carbon $month, bool $includePrevious = true): ?GbpMonthlyMetrics
    {
        $resource = GbpLocationId::resourceName($locationId);
        if ($resource === null) {
            return null;
        }

        $token = $this->oauth->accessToken();
        if ($token === null) {
            return null;
        }

        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();
        $monthKey = $start->format('Y-m');

        try {
            $totals = $this->requestTotals($token, $resource, $start, $end);
        } catch (Throwable $e) {
            Log::warning('GBP Performance API fetch failed', [
                'month' => $monthKey,
                'location' => $resource,
                'reason' => $e->getMessage(),
            ]);

            return null;
        }

        $previous = null;
        if ($includePrevious) {
            $prevStart = $start->copy()->subMonthNoOverflow()->startOfMonth();
            $prevEnd = $prevStart->copy()->endOfMonth();
            try {
                $prevTotals = $this->requestTotals($token, $resource, $prevStart, $prevEnd);
                $previous = new GbpMonthlyMetrics(
                    callClicks: $prevTotals[self::METRIC_CALL_CLICKS],
                    directionRequests: $prevTotals[self::METRIC_DIRECTION_REQUESTS],
                    websiteClicks: $prevTotals[self::METRIC_WEBSITE_CLICKS],
                    monthKey: $prevStart->format('Y-m'),
                );
            } catch (Throwable $e) {
                Log::warning('GBP Performance API previous-month fetch failed', [
                    'month' => $prevStart->format('Y-m'),
                    'location' => $resource,
                    'reason' => $e->getMessage(),
                ]);
            }
        }

        return new GbpMonthlyMetrics(
            callClicks: $totals[self::METRIC_CALL_CLICKS],
            directionRequests: $totals[self::METRIC_DIRECTION_REQUESTS],
            websiteClicks: $totals[self::METRIC_WEBSITE_CLICKS],
            monthKey: $monthKey,
            previousMonth: $previous,
        );
    }

    /**
     * Parse a raw API JSON body into per-metric integer totals (empty series → 0).
     *
     * @param  array<string, mixed>  $body
     * @return array{CALL_CLICKS: int, BUSINESS_DIRECTION_REQUESTS: int, WEBSITE_CLICKS: int}
     */
    public function sumMultiDailyMetrics(array $body): array
    {
        $totals = [
            self::METRIC_CALL_CLICKS => 0,
            self::METRIC_DIRECTION_REQUESTS => 0,
            self::METRIC_WEBSITE_CLICKS => 0,
        ];

        $groups = $body['multiDailyMetricTimeSeries'] ?? $body['multi_daily_metric_time_series'] ?? [];
        if (! is_array($groups)) {
            return $totals;
        }

        foreach ($groups as $group) {
            if (! is_array($group)) {
                continue;
            }
            $seriesList = $group['dailyMetricTimeSeries'] ?? $group['daily_metric_time_series'] ?? [];
            if (! is_array($seriesList)) {
                continue;
            }
            foreach ($seriesList as $series) {
                if (! is_array($series)) {
                    continue;
                }
                $metric = (string) ($series['dailyMetric'] ?? $series['daily_metric'] ?? '');
                if (! array_key_exists($metric, $totals)) {
                    continue;
                }
                $timeSeries = $series['timeSeries'] ?? $series['time_series'] ?? null;
                $datedValues = is_array($timeSeries)
                    ? ($timeSeries['datedValues'] ?? $timeSeries['dated_values'] ?? [])
                    : [];
                if (! is_array($datedValues)) {
                    continue;
                }
                foreach ($datedValues as $point) {
                    if (! is_array($point)) {
                        continue;
                    }
                    // Google omits value when zero.
                    if (! array_key_exists('value', $point)) {
                        continue;
                    }
                    $totals[$metric] += (int) $point['value'];
                }
            }
        }

        return $totals;
    }

    /**
     * @return array{CALL_CLICKS: int, BUSINESS_DIRECTION_REQUESTS: int, WEBSITE_CLICKS: int}
     */
    private function requestTotals(string $accessToken, string $locationResource, Carbon $start, Carbon $end): array
    {
        $base = rtrim((string) config(
            'services.google_business_profile.performance_base_url',
            'https://businessprofileperformance.googleapis.com'
        ), '/');
        $timeout = max(5, (int) config('services.google_business_profile.timeout_seconds', 15));

        $query = [
            'dailyMetrics' => self::DEFAULT_METRICS,
            'dailyRange.start_date.year' => $start->year,
            'dailyRange.start_date.month' => $start->month,
            'dailyRange.start_date.day' => $start->day,
            'dailyRange.end_date.year' => $end->year,
            'dailyRange.end_date.month' => $end->month,
            'dailyRange.end_date.day' => $end->day,
        ];

        $url = $base.'/v1/'.$locationResource.':fetchMultiDailyMetricsTimeSeries';
        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->timeout($timeout)
            ->get($url, $query);

        if (! $response->successful()) {
            throw new RuntimeException('HTTP '.$response->status());
        }

        /** @var array<string, mixed> $body */
        $body = $response->json() ?? [];

        return $this->sumMultiDailyMetrics($body);
    }
}
