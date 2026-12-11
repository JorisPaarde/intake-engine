<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\DTOs;

/**
 * Maandtotalen uit de Google Business Profile Performance API.
 */
final class GbpMonthlyMetrics
{
    public function __construct(
        public readonly int $callClicks,
        public readonly int $directionRequests,
        public readonly int $websiteClicks,
        public readonly string $monthKey,
        public readonly ?self $previousMonth = null,
    ) {}

    public function hasAnyAction(): bool
    {
        return $this->callClicks > 0
            || $this->directionRequests > 0
            || $this->websiteClicks > 0;
    }

    /**
     * @return array{
     *     month: string,
     *     call_clicks: int,
     *     direction_requests: int,
     *     website_clicks: int,
     *     previous: array{month: string, call_clicks: int, direction_requests: int, website_clicks: int}|null
     * }
     */
    public function toCacheArray(): array
    {
        return [
            'month' => $this->monthKey,
            'call_clicks' => $this->callClicks,
            'direction_requests' => $this->directionRequests,
            'website_clicks' => $this->websiteClicks,
            'previous' => $this->previousMonth === null ? null : [
                'month' => $this->previousMonth->monthKey,
                'call_clicks' => $this->previousMonth->callClicks,
                'direction_requests' => $this->previousMonth->directionRequests,
                'website_clicks' => $this->previousMonth->websiteClicks,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $cache
     */
    public static function fromCacheArray(array $cache): ?self
    {
        $month = is_string($cache['month'] ?? null) ? $cache['month'] : null;
        if ($month === null || $month === '') {
            return null;
        }

        $previous = null;
        if (is_array($cache['previous'] ?? null)) {
            $prev = $cache['previous'];
            $prevMonth = is_string($prev['month'] ?? null) ? $prev['month'] : null;
            if ($prevMonth !== null && $prevMonth !== '') {
                $previous = new self(
                    callClicks: max(0, (int) ($prev['call_clicks'] ?? 0)),
                    directionRequests: max(0, (int) ($prev['direction_requests'] ?? 0)),
                    websiteClicks: max(0, (int) ($prev['website_clicks'] ?? 0)),
                    monthKey: $prevMonth,
                );
            }
        }

        return new self(
            callClicks: max(0, (int) ($cache['call_clicks'] ?? 0)),
            directionRequests: max(0, (int) ($cache['direction_requests'] ?? 0)),
            websiteClicks: max(0, (int) ($cache['website_clicks'] ?? 0)),
            monthKey: $month,
            previousMonth: $previous,
        );
    }
}
