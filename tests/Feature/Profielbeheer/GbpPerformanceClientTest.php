<?php

declare(strict_types=1);

use App\Domains\Profielbeheer\Models\GbpOAuthCredential;
use App\Domains\Profielbeheer\Services\Gbp\GbpOAuthService;
use App\Domains\Profielbeheer\Services\Gbp\GbpPerformanceClient;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

beforeEach(function (): void {
    config([
        'services.google_business_profile.enabled' => true,
        'services.google_business_profile.client_id' => 'client-id',
        'services.google_business_profile.client_secret' => 'client-secret',
        'services.google_business_profile.redirect_uri' => 'https://example.test/dev/gbp-oauth/callback',
        'services.google_business_profile.performance_base_url' => 'https://businessprofileperformance.googleapis.com',
        'services.google_business_profile.timeout_seconds' => 5,
    ]);
});

function seedGbpAccessToken(string $token = 'ya29.test-access'): GbpOAuthCredential
{
    return GbpOAuthCredential::query()->create([
        'label' => GbpOAuthCredential::AGENCY_LABEL,
        'google_account_email' => 'info@jpwebcreation.nl',
        'access_token' => $token,
        'refresh_token' => '1//refresh-test',
        'access_token_expires_at' => now()->addHour(),
        'scopes' => GbpOAuthService::SCOPE,
        'connected_at' => now(),
    ]);
}

function sampleMultiDailyBody(): array
{
    return [
        'multiDailyMetricTimeSeries' => [
            [
                'dailyMetricTimeSeries' => [
                    [
                        'dailyMetric' => 'CALL_CLICKS',
                        'timeSeries' => [
                            'datedValues' => [
                                ['date' => ['year' => 2026, 'month' => 11, 'day' => 1], 'value' => '10'],
                                ['date' => ['year' => 2026, 'month' => 11, 'day' => 2], 'value' => '8'],
                                // zero omitted by Google
                                ['date' => ['year' => 2026, 'month' => 11, 'day' => 3]],
                            ],
                        ],
                    ],
                    [
                        'dailyMetric' => 'BUSINESS_DIRECTION_REQUESTS',
                        'timeSeries' => [
                            'datedValues' => [
                                ['date' => ['year' => 2026, 'month' => 11, 'day' => 1], 'value' => '3'],
                                ['date' => ['year' => 2026, 'month' => 11, 'day' => 5], 'value' => '4'],
                            ],
                        ],
                    ],
                    [
                        'dailyMetric' => 'WEBSITE_CLICKS',
                        'timeSeries' => [
                            'datedValues' => [
                                ['date' => ['year' => 2026, 'month' => 11, 'day' => 10], 'value' => '42'],
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ];
}

test('sumMultiDailyMetrics telt CALL_CLICKS, DIRECTION_REQUESTS en WEBSITE_CLICKS op', function (): void {
    $client = app(GbpPerformanceClient::class);
    $totals = $client->sumMultiDailyMetrics(sampleMultiDailyBody());

    expect($totals['CALL_CLICKS'])->toBe(18)
        ->and($totals['BUSINESS_DIRECTION_REQUESTS'])->toBe(7)
        ->and($totals['WEBSITE_CLICKS'])->toBe(42);
});

test('sumMultiDailyMetrics lege reeks geeft nullen', function (): void {
    $client = app(GbpPerformanceClient::class);

    expect($client->sumMultiDailyMetrics([]))->toBe([
        'CALL_CLICKS' => 0,
        'BUSINESS_DIRECTION_REQUESTS' => 0,
        'WEBSITE_CLICKS' => 0,
    ]);
});

test('fetchMonthTotals haalt maandtotalen via Http::fake', function (): void {
    seedGbpAccessToken();

    Http::fake([
        'businessprofileperformance.googleapis.com/*' => Http::sequence()
            ->push(sampleMultiDailyBody(), 200)
            ->push([
                'multiDailyMetricTimeSeries' => [
                    [
                        'dailyMetricTimeSeries' => [
                            [
                                'dailyMetric' => 'CALL_CLICKS',
                                'timeSeries' => ['datedValues' => [['value' => '2']]],
                            ],
                            [
                                'dailyMetric' => 'BUSINESS_DIRECTION_REQUESTS',
                                'timeSeries' => ['datedValues' => [['value' => '1']]],
                            ],
                            [
                                'dailyMetric' => 'WEBSITE_CLICKS',
                                'timeSeries' => ['datedValues' => [['value' => '5']]],
                            ],
                        ],
                    ],
                ],
            ], 200),
    ]);

    $metrics = app(GbpPerformanceClient::class)->fetchMonthTotals(
        '12345',
        now()->setDate(2026, 11, 15)->startOfMonth(),
        includePrevious: true,
    );

    expect($metrics)->not->toBeNull()
        ->and($metrics->callClicks)->toBe(18)
        ->and($metrics->directionRequests)->toBe(7)
        ->and($metrics->websiteClicks)->toBe(42)
        ->and($metrics->monthKey)->toBe('2026-11')
        ->and($metrics->previousMonth)->not->toBeNull()
        ->and($metrics->previousMonth?->callClicks)->toBe(2)
        ->and($metrics->previousMonth?->monthKey)->toBe('2026-10');

    Http::assertSentCount(2);
});

test('fetchMonthTotals geeft null bij API-fout zonder exception', function (): void {
    seedGbpAccessToken();
    Log::spy();

    Http::fake([
        'businessprofileperformance.googleapis.com/*' => Http::response(['error' => 'boom'], 500),
    ]);

    $metrics = app(GbpPerformanceClient::class)->fetchMonthTotals('999', now()->startOfMonth(), false);

    expect($metrics)->toBeNull();
    Log::shouldHaveReceived('warning')->atLeast()->once();
});

test('fetchMonthTotals zonder access token geeft null', function (): void {
    Http::fake();

    $metrics = app(GbpPerformanceClient::class)->fetchMonthTotals('123', now()->startOfMonth(), false);

    expect($metrics)->toBeNull();
    Http::assertNothingSent();
});
