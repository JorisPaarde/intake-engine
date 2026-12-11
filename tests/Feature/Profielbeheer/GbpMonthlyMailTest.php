<?php

declare(strict_types=1);

use App\Domains\Profielbeheer\Actions\SendProfielbeheerTemplateMail;
use App\Domains\Profielbeheer\Models\GbpOAuthCredential;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Services\Gbp\GbpOAuthService;
use App\Domains\Profielbeheer\Services\Gbp\MonthlyGbpMetricsResolver;
use App\Domains\Profielbeheer\Support\MailTemplateRenderer;
use App\Mail\ProfielbeheerAccessMail;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

beforeEach(function (): void {
    config([
        'services.google_business_profile.enabled' => true,
        'services.google_business_profile.client_id' => 'client-id',
        'services.google_business_profile.client_secret' => 'client-secret',
        'services.google_business_profile.redirect_uri' => 'https://example.test/dev/gbp-oauth/callback',
        'services.google_business_profile.cache_ttl_hours' => 12,
    ]);
});

test('maandmail toont belklikken routeverzoeken en websitekliks uit Performance API', function (): void {
    Mail::fake();
    Http::fake([
        'businessprofileperformance.googleapis.com/*' => Http::response([
            'multiDailyMetricTimeSeries' => [
                [
                    'dailyMetricTimeSeries' => [
                        [
                            'dailyMetric' => 'CALL_CLICKS',
                            'timeSeries' => ['datedValues' => [['value' => '18']]],
                        ],
                        [
                            'dailyMetric' => 'BUSINESS_DIRECTION_REQUESTS',
                            'timeSeries' => ['datedValues' => [['value' => '7']]],
                        ],
                        [
                            'dailyMetric' => 'WEBSITE_CLICKS',
                            'timeSeries' => ['datedValues' => [['value' => '42']]],
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    GbpOAuthCredential::query()->create([
        'label' => GbpOAuthCredential::AGENCY_LABEL,
        'access_token' => 'ya29.test',
        'refresh_token' => '1//refresh',
        'access_token_expires_at' => now()->addHour(),
        'scopes' => GbpOAuthService::SCOPE,
        'connected_at' => now(),
    ]);

    $case = ProfielbeheerCase::factory()->create([
        'gbp_location_id' => '123456789',
        'company_name' => 'Schildersbedrijf Test',
    ]);
    $case->intake->update([
        'customer_name' => 'Mark Test',
        'customer_email' => 'mark@example.com',
    ]);

    $result = app(SendProfielbeheerTemplateMail::class)->handle($case->fresh(), 'maandelijks');

    expect($result['sent'])->toBeTrue();

    Mail::assertSent(ProfielbeheerAccessMail::class, function (ProfielbeheerAccessMail $mail): bool {
        $html = (string) ($mail->rendered['html'] ?? '');
        $plain = (string) ($mail->rendered['plain'] ?? '');

        return str_contains($html, 'belklikken')
            && str_contains($html, 'routeverzoeken')
            && str_contains($html, 'websitekliks')
            && str_contains($html, 'Hoeveel mensen actie ondernamen via je Google-profiel')
            && str_contains($plain, '18 belklikken')
            && str_contains($plain, '7 routeverzoeken')
            && str_contains($plain, '42 websitekliks')
            && ! str_contains($html, 'GBP')
            && ! str_contains($html, 'API')
            && ! str_contains($plain, 'niet gemeten');
    });

    $case->refresh();
    expect($case->gbp_performance_cache)->toBeArray()
        ->and($case->gbp_performance_cache['call_clicks'] ?? null)->toBe(18)
        ->and($case->gbp_performance_fetched_at)->not->toBeNull();
});

test('maandmail valt netjes terug zonder koppeling (geen kapotte nullen)', function (): void {
    Mail::fake();
    Http::fake();

    $case = ProfielbeheerCase::factory()->create([
        'gbp_location_id' => null,
        'company_name' => 'Nog Niet Gekoppeld',
    ]);
    $case->intake->update([
        'customer_name' => 'Jamie',
        'customer_email' => 'jamie@example.com',
    ]);

    app(SendProfielbeheerTemplateMail::class)->handle($case->fresh(), 'maandelijks');

    Mail::assertSent(ProfielbeheerAccessMail::class, function (ProfielbeheerAccessMail $mail): bool {
        $plain = (string) ($mail->rendered['plain'] ?? '');

        return str_contains($plain, 'zodra alles gekoppeld is')
            && ! str_contains($plain, '0 belklikken')
            && ! str_contains($plain, '— belklikken')
            && ! str_contains($plain, '— keer gebeld')
            && ! preg_match('/\n0 routeverzoeken\n/', $plain);
    });

    Http::assertNothingSent();
});

test('maandmail template-renderer met cijfers en soft fallback', function (): void {
    $renderer = app(MailTemplateRenderer::class);
    $raw = (string) file_get_contents(resource_path('profielbeheer/mail-templates/mail/maandelijks.txt'));

    $withMetrics = $renderer->render($raw, [
        'voornaam' => 'Mark',
        'maand' => 'november',
        'has_gbp_actions' => true,
        'belklikken' => '18',
        'routeverzoeken' => '7',
        'websitekliks' => '42',
        'gbp_metrics_unavailable' => false,
        'cta_label' => 'Stuur foto\'s',
        'cta_url' => 'https://wa.me/31621228884',
        'review_link' => 'https://g.page/r/voorbeeld',
        'opzeg_url' => 'https://example.test/p/x#opzeggen',
    ]);

    $fallback = $renderer->render($raw, [
        'voornaam' => 'Mark',
        'maand' => 'november',
        'has_gbp_actions' => false,
        'gbp_metrics_unavailable' => true,
        'cta_label' => 'Stuur foto\'s',
        'cta_url' => 'https://wa.me/31621228884',
        'review_link' => 'https://g.page/r/voorbeeld',
        'opzeg_url' => 'https://example.test/p/x#opzeggen',
    ]);

    expect($withMetrics['body'])->toContain('18 belklikken')
        ->and($withMetrics['body'])->toContain('7 routeverzoeken')
        ->and($withMetrics['body'])->toContain('42 websitekliks')
        ->and($withMetrics['body'])->not->toContain('gekoppeld is')
        ->and($fallback['body'])->toContain('zodra alles gekoppeld is')
        ->and($fallback['body'])->not->toContain('belklikken')
        ->and($fallback['html'])->toContain('>Opzeggen</a>');
});

test('resolver gebruikt verse cache zonder nieuwe HTTP-call', function (): void {
    Http::fake();

    config(['services.google_business_profile.enabled' => true]);

    GbpOAuthCredential::query()->create([
        'label' => GbpOAuthCredential::AGENCY_LABEL,
        'access_token' => 'ya29.test',
        'refresh_token' => '1//refresh',
        'access_token_expires_at' => now()->addHour(),
        'connected_at' => now(),
    ]);

    $month = now()->subMonthNoOverflow()->startOfMonth();
    $case = ProfielbeheerCase::factory()->create([
        'gbp_location_id' => '555',
        'gbp_performance_cache' => [
            'month' => $month->format('Y-m'),
            'call_clicks' => 11,
            'direction_requests' => 3,
            'website_clicks' => 9,
            'previous' => null,
        ],
        'gbp_performance_fetched_at' => now()->subHour(),
    ]);

    $metrics = app(MonthlyGbpMetricsResolver::class)->resolve($case, $month);

    expect($metrics)->not->toBeNull()
        ->and($metrics->callClicks)->toBe(11)
        ->and($metrics->directionRequests)->toBe(3)
        ->and($metrics->websiteClicks)->toBe(9);

    Http::assertNothingSent();
});
