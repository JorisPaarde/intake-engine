<?php

declare(strict_types=1);

use App\Domains\AI\Jobs\DeriveIntentFromRequestJob;
use App\Domains\Intake\Actions\StartDemoIntake;
use App\Domains\Intake\Models\Intake;
use App\Domains\Intake\Models\IntakeTemplate;
use App\Domains\Intake\Services\PublicDemoSession;
use App\Domains\Intake\Services\PublicDemoWorkspaceProvisioner;
use App\Domains\Intake\Support\DemoReturnLink;
use App\Enums\ContributionMode;
use App\Enums\IntakeStatus;
use App\Models\User;
use Database\Seeders\IntakeTemplateSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed(IntakeTemplateSeeder::class);
    Storage::fake((string) config('filesystems.media', 'local'));
    $this->withoutVite();

    config([
        'intake.demo.enabled' => true,
        'intake.demo.ttl_hours' => 2,
        'intake.demo.max_intakes' => 3,
        'intake.demo.return_base_url' => 'https://jpwebcreation.nl',
        'intake.demo.return_paths' => [
            '/schilders/voor-niets-rijden/',
            '/schilders/eigen-aanvragen/',
        ],
    ]);
});

if (! function_exists('demoFunnelLatestDemoUser')) {
    function demoFunnelLatestDemoUser(): User
    {
        return User::query()
            ->where('email', 'like', 'installateur+%@demo.invalid')
            ->latest('id')
            ->firstOrFail();
    }
}

if (! function_exists('demoFunnelSession')) {
    /**
     * @param  list<int>  $intakeIds
     * @param  array<string, string>|null  $clickParams
     * @return array<string, mixed>
     */
    function demoFunnelSession(
        User $user,
        string $templateKey,
        array $intakeIds = [],
        ?string $returnUrl = null,
        ?array $clickParams = null,
    ): array {
        return [
            'public_demo_mode' => true,
            'public_demo_company_id' => $user->company_id,
            'public_demo_expires_at' => now()->addHours(2)->toIso8601String(),
            'public_demo_guide_step' => null,
            'public_demo_intake_id' => $intakeIds === [] ? null : $intakeIds[array_key_last($intakeIds)],
            'public_demo_intake_ids' => $intakeIds,
            'public_demo_path_chosen' => 'customer',
            'public_demo_scenario_loaded' => false,
            'public_demo_template_key' => $templateKey,
            'public_demo_return_url' => $returnUrl,
            'public_demo_click_params' => $clickParams,
        ];
    }
}

if (! function_exists('demoFunnelFactoryIntake')) {
    function demoFunnelFactoryIntake(User $user, string $templateKey = 'schilders'): Intake
    {
        $version = IntakeTemplate::query()
            ->where('key', $templateKey)
            ->firstOrFail()
            ->latestPublishedVersion();

        return Intake::factory()->create([
            'company_id' => $user->company_id,
            'created_by' => $user->id,
            'intake_template_version_id' => $version?->id,
            'is_demo' => true,
            'status' => IntakeStatus::Sent,
        ]);
    }
}

if (! function_exists('demoFunnelRequestFor')) {
    function demoFunnelRequestFor(User $user): Request
    {
        $request = Request::create('/dashboard');
        $request->setLaravelSession(app('session')->driver());
        $request->setUserResolver(static fn () => $user);

        return $request;
    }
}

// ---------------------------------------------------------------------------
// H1 · /demo/start?template=schilders&rol=klant
// ---------------------------------------------------------------------------

it('opent met rol=klant direct de klantweergave met vaste testgegevens', function () {
    Http::fake();
    Mail::fake();
    Queue::fake();

    $response = $this->get('/demo/start?template=schilders&rol=klant');

    $intake = Intake::query()->where('is_demo', true)->firstOrFail();
    $response->assertRedirect($intake->customerUrl());

    $user = demoFunnelLatestDemoUser();
    $latest = IntakeTemplate::query()->where('key', 'schilders')->firstOrFail()->latestPublishedVersion();

    expect($intake->templateVersion->template->key)->toBe('schilders')
        ->and($intake->intake_template_version_id)->toBe($latest?->id)
        ->and($intake->is_demo)->toBeTrue()
        ->and($intake->customer_access_enabled)->toBeTrue()
        ->and($intake->status)->toBe(IntakeStatus::Sent)
        ->and($intake->workflow_mode)->toBe(ContributionMode::Customer)
        ->and($intake->customer_name)->toBe('Familie Jansen')
        ->and($intake->customer_phone)->toBe('06 12345678')
        ->and($intake->customer_email)->toStartWith('voorbeeld+')
        ->and($intake->customer_email)->toEndWith('@demo.invalid')
        ->and($intake->address_postal_code)->toBe('2037GR')
        ->and($intake->address_house_number)->toBe(273)
        ->and($intake->address_city)->toBe('Haarlem')
        ->and($intake->internal_note)->toBe('Fictieve interactieve demo — geen echte klant of offerte.')
        ->and($intake->token_expires_at)->not->toBeNull()
        ->and($intake->token_expires_at->isFuture())->toBeTrue()
        ->and($intake->token_expires_at->lessThanOrEqualTo(now()->addHours(2)->addMinute()))->toBeTrue()
        ->and((int) $intake->created_by)->toBe((int) $user->id)
        ->and($user->company?->name)->toBe('Demo Schildersbedrijf')
        ->and($user->name)->toBe('Demo Schilder');

    $this->assertAuthenticatedAs($user);

    expect(session('public_demo_mode'))->toBeTrue()
        ->and(session('public_demo_template_key'))->toBe('schilders')
        ->and(session('public_demo_path_chosen'))->toBe('customer')
        ->and(session('public_demo_guide_step'))->toBeNull()
        ->and((int) session('public_demo_intake_id'))->toBe((int) $intake->id)
        ->and(session('public_demo_intake_ids'))->toBe([(int) $intake->id]);

    // Geen netwerk, AI of mail.
    Http::assertNothingSent();
    Mail::assertNothingSent();
    Mail::assertNothingQueued();
    Queue::assertNotPushed(DeriveIntentFromRequestJob::class);
});

it('kan de klantweergave na rol=klant openen terwijl de gast als demo-gebruiker is ingelogd', function () {
    $this->get('/demo/start?template=schilders&rol=klant');

    $intake = Intake::query()->where('is_demo', true)->firstOrFail();

    $this->get($intake->customerUrl())->assertOk();
});

it('toont na rol=klant geen modal Hoe wil je verder? op het dashboard', function () {
    $this->get('/demo/start?template=schilders&rol=klant');

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('Hoe wil je verder?')
        ->assertDontSee("initialStep: 'branch'", false)
        ->assertDontSee("initialStep: 'welcome'", false);
});

it('werkt ook via POST met rol=klant', function () {
    $response = $this->post(route('demo.start'), ['template' => 'schilders', 'rol' => 'klant']);

    $intake = Intake::query()->where('is_demo', true)->firstOrFail();
    $response->assertRedirect($intake->customerUrl());
});

it('start zonder rol nog steeds op het dashboard zonder opname', function () {
    $this->get('/demo/start?template=schilders')
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('status', 'Welkom in de schildersdemo. Alles is fictief en wordt na 2 uur verwijderd.')
        ->assertSessionHas('demo_coachmark', 'welcome');

    expect(Intake::query()->count())->toBe(0)
        ->and(session('public_demo_template_key'))->toBe('schilders')
        ->and(session('public_demo_guide_step'))->toBe('welcome')
        ->and(session('public_demo_path_chosen'))->toBeNull()
        ->and(session('public_demo_intake_ids'))->toBe([]);
});

it('laat de airco-demo ongewijzigd, ook met rol=klant', function () {
    $this->get('/demo/start?template=airco&rol=klant')
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('status', 'Welkom in de interactieve demo. Alles is fictief en wordt na 2 uur verwijderd.')
        ->assertSessionHas('demo_coachmark', 'welcome');

    $user = demoFunnelLatestDemoUser();

    expect(Intake::query()->count())->toBe(0)
        ->and(session('public_demo_template_key'))->toBe('airco')
        ->and(session('public_demo_return_url'))->toBeNull()
        ->and($user->company?->name)->toBe('Demo Installatiebedrijf')
        ->and($user->name)->toBe('Demo Installateur');
});

it('start zonder template op airco (standaard) zonder opname', function () {
    $this->post(route('demo.start'), ['rol' => 'klant'])->assertRedirect(route('dashboard'));

    expect(Intake::query()->count())->toBe(0)
        ->and(session('public_demo_template_key'))->toBe('airco');
});

// ---------------------------------------------------------------------------
// H2 · max. 3 opnames per demosessie + melding + rate limit
// ---------------------------------------------------------------------------

it('heeft standaard max 3 opnames per demo en 30 starts per uur per IP', function () {
    expect(config('intake.demo.max_intakes'))->toBe(3)
        ->and(config('intake.demo.throttle_per_hour'))->toBe(30)
        ->and(app(PublicDemoSession::class)->maxIntakes())->toBe(3);
});

it('staat tot en met 3 opnames toe en stuurt de 4e naar het dashboard (geen 404)', function () {
    $this->get('/demo/start?template=schilders');
    $user = demoFunnelLatestDemoUser();

    $first = demoFunnelFactoryIntake($user);
    $second = demoFunnelFactoryIntake($user);
    $third = demoFunnelFactoryIntake($user);

    $this->actingAs($user)
        ->withSession(demoFunnelSession($user, 'schilders', [(int) $first->id]))
        ->get(route('intakes.create'))
        ->assertOk();

    $this->actingAs($user)
        ->withSession(demoFunnelSession($user, 'schilders', [(int) $first->id, (int) $second->id]))
        ->get(route('intakes.create'))
        ->assertOk();

    $full = demoFunnelSession($user, 'schilders', [(int) $first->id, (int) $second->id, (int) $third->id]);

    $this->actingAs($user)
        ->withSession($full)
        ->get(route('intakes.create'))
        ->assertRedirect(route('dashboard'));

    $this->actingAs($user)
        ->withSession($full)
        ->post(route('intakes.store'), [
            'template_key' => 'schilders',
            'workflow_mode' => ContributionMode::Customer->value,
            'customer_name' => 'Familie Jansen',
            'customer_email' => '',
            'address_line' => 'Bernadottelaan 273',
            'address_postal_code' => '2037GR',
            'address_house_number' => 273,
            'address_city' => 'Haarlem',
        ])
        ->assertRedirect(route('dashboard'));

    expect(Intake::query()->where('is_demo', true)->count())->toBe(3);
});

it('maakt een tweede opname in dezelfde demosessie aan', function () {
    Http::fake();
    $this->get('/demo/start?template=schilders');
    $user = demoFunnelLatestDemoUser();
    $first = demoFunnelFactoryIntake($user);

    $this->actingAs($user)
        ->withSession(demoFunnelSession($user, 'schilders', [(int) $first->id]))
        ->post(route('intakes.store'), [
            'template_key' => 'schilders',
            'workflow_mode' => ContributionMode::Customer->value,
            'customer_name' => 'Familie Jansen',
            'customer_email' => '',
            'address_line' => 'Bernadottelaan 273',
            'address_postal_code' => '2037GR',
            'address_house_number' => 273,
            'address_city' => 'Haarlem',
        ])
        ->assertRedirect();

    expect(Intake::query()->where('is_demo', true)->count())->toBe(2)
        ->and(session('public_demo_intake_ids'))->toHaveCount(2)
        ->and((int) session('public_demo_intake_id'))->not->toBe((int) $first->id);
});

it('toont bij de limiet een nette melding met Nieuwe demo starten voor de huidige template', function (string $templateKey) {
    $this->get('/demo/start?template='.$templateKey);
    $user = demoFunnelLatestDemoUser();
    $ids = [];
    foreach (range(1, 3) as $ignored) {
        $ids[] = (int) demoFunnelFactoryIntake($user, $templateKey)->id;
    }

    $this->actingAs($user)
        ->withSession(demoFunnelSession($user, $templateKey, $ids))
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Je demo heeft al 3 opnames. Start een nieuwe demo om verder te testen.')
        ->assertSee('Nieuwe demo starten')
        ->assertSee(route('demo.start', ['template' => $templateKey]), false)
        ->assertSee('data-testid="demo-limit-message"', false)
        ->assertDontSee('data-demo-anchor="dashboard-create"', false);
})->with(['schilders', 'airco']);

it('toont onder de limiet Nieuwe opname én Nieuwe demo starten op het dashboard', function () {
    $this->get('/demo/start?template=schilders');
    $user = demoFunnelLatestDemoUser();
    $first = demoFunnelFactoryIntake($user);

    $this->actingAs($user)
        ->withSession(demoFunnelSession($user, 'schilders', [(int) $first->id]))
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-demo-anchor="dashboard-create"', false)
        ->assertSee('Nieuwe opname')
        ->assertSee('Nieuwe demo starten')
        ->assertSee(route('demo.start', ['template' => 'schilders']), false)
        ->assertDontSee('Je demo heeft al 3 opnames');
});

it('telt een geladen voorbeelddossier mee in de limiet', function () {
    $this->get('/demo/start?template=airco');
    $user = demoFunnelLatestDemoUser();
    $request = demoFunnelRequestFor($user);
    $service = app(PublicDemoSession::class);

    $request->session()->put('public_demo_intake_ids', []);
    $request->session()->forget('public_demo_intake_id');
    expect($service->hasReachedIntakeLimit($request))->toBeFalse();

    $service->rememberIntake($request, 11, setActive: false);
    $service->rememberIntake($request, 12, setActive: false);
    expect($service->hasReachedIntakeLimit($request))->toBeFalse();

    $service->rememberIntake($request, 13, setActive: true);
    expect($service->hasReachedIntakeLimit($request))->toBeTrue()
        ->and($service->allowedIntakeIds($request))->toBe([11, 12, 13]);

    config(['intake.demo.max_intakes' => 5]);
    expect($service->hasReachedIntakeLimit($request))->toBeFalse();
});

it('stopt demostarts boven de IP-limiet met een 429', function () {
    config([
        'intake.demo.throttle_per_hour' => 3,
        'intake.demo.throttle_per_session_per_hour' => 100,
    ]);

    foreach (range(1, 3) as $ignored) {
        $this->get(route('demo.start'))->assertRedirect(route('dashboard'));
    }

    $this->get(route('demo.start'))->assertStatus(429);
});

it('stopt demostarts boven de limiet per sessie met een 429', function () {
    config([
        'intake.demo.throttle_per_hour' => 100,
        'intake.demo.throttle_per_session_per_hour' => 2,
    ]);

    foreach (range(1, 2) as $ignored) {
        $this->get(route('demo.start'))->assertRedirect(route('dashboard'));
    }

    expect(session('demo_start_fingerprint'))->toBeString()->not->toBe('');

    $this->get(route('demo.start'))->assertStatus(429);
});

it('definieert de demo-start limiter met een IP-limiet van 30 en een sessielimiet', function () {
    $limits = RateLimiter::limiter('demo-start')(Request::create('/demo/start'));

    expect($limits)->toBeArray()
        ->and($limits)->toHaveCount(1)
        ->and($limits[0]->maxAttempts)->toBe(30);

    $withSession = Request::create('/demo/start');
    $withSession->setLaravelSession(app('session')->driver());
    $limits = RateLimiter::limiter('demo-start')($withSession);

    expect($limits)->toHaveCount(2)
        ->and($limits[0]->maxAttempts)->toBe(30)
        ->and($limits[1]->maxAttempts)->toBe(10)
        ->and($limits[1]->key)->toStartWith('demo-session:');
});

// ---------------------------------------------------------------------------
// H5 · return-allowlist, UTM, schilders-CTA
// ---------------------------------------------------------------------------

it('accepteert alleen exacte allowlist-paden met een optioneel ankerfragment', function () {
    expect(DemoReturnLink::sanitizeReturn('/schilders/voor-niets-rijden/#voorstel'))
        ->toBe(['path' => '/schilders/voor-niets-rijden/', 'fragment' => '#voorstel'])
        ->and(DemoReturnLink::sanitizeReturn('/schilders/voor-niets-rijden/'))
        ->toBe(['path' => '/schilders/voor-niets-rijden/', 'fragment' => ''])
        ->and(DemoReturnLink::sanitizeReturn('/schilders/eigen-aanvragen/'))
        ->toBe(['path' => '/schilders/eigen-aanvragen/', 'fragment' => ''])
        ->and(DemoReturnLink::sanitizeReturn('/schilders/eigen-aanvragen/#dossier_1'))
        ->toBe(['path' => '/schilders/eigen-aanvragen/', 'fragment' => '#dossier_1']);
});

it('weigert onveilige of niet-toegestane return-waarden', function (string $bad) {
    expect(DemoReturnLink::sanitizeReturn($bad))->toBeNull();
})->with([
    'protocol-relatief' => '//evil.com',
    'volledige url' => 'https://evil.com/schilders/voor-niets-rijden/',
    'path traversal' => '/schilders/voor-niets-rijden/../x',
    'querystring' => '/schilders/voor-niets-rijden/?x=1',
    'javascript' => 'javascript:alert(1)',
    'backslash' => '\\\\evil.com',
    'prefix-match' => '/schilders/voor-niets-rijdenx/',
    'zonder slash' => '/schilders/voor-niets-rijden',
    'dubbel gecodeerd' => '/schilders/voor-niets-rijden/%2e%2e/',
    'gecodeerde slash' => '/schilders/voor-niets-rijden%2F',
    'script in fragment' => '/schilders/voor-niets-rijden/#voorstel<script>',
    'leeg fragment' => '/schilders/voor-niets-rijden/#',
    'fragment start met cijfer' => '/schilders/voor-niets-rijden/#1abc',
    'spatie in fragment' => '/schilders/voor-niets-rijden/#a b',
    'tweede hash' => '/schilders/voor-niets-rijden/#voorstel#x',
    'te lang fragment' => '/schilders/voor-niets-rijden/#a'.'bcdefghijklmnopqrstuvwxyzabcdefghijklmnopqrstuvwxyz',
    'newline' => "/schilders/voor-niets-rijden/\n",
    'hoofdletters' => '/SCHILDERS/voor-niets-rijden/',
    'ander pad' => '/airco/',
    'leeg' => '',
]);

it('weigert return-waarden die geen tekst zijn', function () {
    expect(DemoReturnLink::sanitizeReturn(null))->toBeNull()
        ->and(DemoReturnLink::sanitizeReturn(['/schilders/voor-niets-rijden/']))->toBeNull()
        ->and(DemoReturnLink::sanitizeReturn(1))->toBeNull();
});

it('bewaart alleen toegestane UTM-sleutels als korte schone strings', function () {
    $utm = DemoReturnLink::utmParameters([
        'utm_source' => 'google',
        'utm_medium' => "cpc\x00\n",
        'utm_campaign' => 'zomer actie&x=1',
        'utm_term' => str_repeat('a', 300),
        'utm_content' => ['array'],
        'utm_bogus' => 'nee',
        'return' => '/schilders/voor-niets-rijden/',
    ]);

    expect(array_keys($utm))->toBe(['utm_source', 'utm_medium', 'utm_campaign', 'utm_term'])
        ->and($utm['utm_source'])->toBe('google')
        ->and($utm['utm_medium'])->toBe('cpc')
        ->and($utm['utm_campaign'])->toBe('zomer actie&x=1')
        ->and(strlen($utm['utm_term']))->toBe(100);
});

it('zet UTM terug op de teruglink vóór het anker op het vaste doeldomein', function () {
    $this->get('/demo/start?template=schilders&return='.rawurlencode('/schilders/voor-niets-rijden/#voorstel')
        .'&utm_source=google&utm_medium=cpc&foo=bar&utm_bogus=1')
        ->assertRedirect(route('dashboard'));

    expect(session('public_demo_return_url'))
        ->toBe('https://jpwebcreation.nl/schilders/voor-niets-rijden/?utm_source=google&utm_medium=cpc#voorstel');
});

it('codeert UTM-waarden veilig in de teruglink', function () {
    $this->get('/demo/start?template=schilders&return='.rawurlencode('/schilders/eigen-aanvragen/')
        .'&utm_campaign='.rawurlencode('zomer actie&x=1'))
        ->assertRedirect(route('dashboard'));

    expect(session('public_demo_return_url'))
        ->toBe('https://jpwebcreation.nl/schilders/eigen-aanvragen/?utm_campaign=zomer%20actie%26x%3D1');
});

it('valt terug op het voorstelformulier bij een ongeldige of ontbrekende return', function (?string $return) {
    $query = 'template=schilders&utm_source=nieuwsbrief';
    if ($return !== null) {
        $query .= '&return='.rawurlencode($return);
    }

    $this->get('/demo/start?'.$query)->assertRedirect(route('dashboard'));

    expect(session('public_demo_return_url'))
        ->toBe('https://jpwebcreation.nl/schilders/voor-niets-rijden/?utm_source=nieuwsbrief#voorstel');
})->with([
    'ontbreekt' => null,
    'externe host' => 'https://evil.com/schilders/voor-niets-rijden/',
    'protocol-relatief' => '//evil.com',
    'traversal' => '/schilders/voor-niets-rijden/../x',
    'querystring' => '/schilders/voor-niets-rijden/?x=1',
]);

it('valt zonder return en zonder UTM terug op de kale fallback', function () {
    $this->get('/demo/start?template=schilders')->assertRedirect(route('dashboard'));

    expect(session('public_demo_return_url'))
        ->toBe('https://jpwebcreation.nl/schilders/voor-niets-rijden/#voorstel')
        ->and(DemoReturnLink::fallbackUrl())->toBe('https://jpwebcreation.nl/schilders/voor-niets-rijden/#voorstel');
});

it('bouwt de teruglink altijd op het geconfigureerde doeldomein en weigert ongeldige config', function () {
    config(['intake.demo.return_base_url' => 'https://staging.example.test/']);
    expect(DemoReturnLink::forTemplate('schilders', '/schilders/eigen-aanvragen/', []))
        ->toBe('https://staging.example.test/schilders/eigen-aanvragen/');

    config(['intake.demo.return_base_url' => 'javascript:alert(1)']);
    expect(DemoReturnLink::baseUrl())->toBe('https://jpwebcreation.nl');
});

it('geeft voor airco-demo\'s geen teruglink', function () {
    $this->get('/demo/start?template=airco&return='.rawurlencode('/schilders/voor-niets-rijden/#voorstel').'&utm_source=google')
        ->assertRedirect(route('dashboard'));

    expect(session('public_demo_return_url'))->toBeNull()
        ->and(DemoReturnLink::forTemplate('airco', '/schilders/voor-niets-rijden/', []))->toBeNull();
});

it('wist de teruglink-sessiesleutel bij forget()', function () {
    expect(PublicDemoSession::sessionKeys())
        ->toContain('public_demo_return_url')
        ->toContain('public_demo_click_params');
});

// ---------------------------------------------------------------------------
// BL-188 · click-ID's via teruglink (consent-compliant brug met jpweb)
// ---------------------------------------------------------------------------

it('BL-188: bewaart geldige click-ID\'s en click_ts in de schildersdemosessie', function () {
    $clickTs = now()->subMinutes(5)->toIso8601String();

    $this->get('/demo/start?template=schilders'
        .'&return='.rawurlencode('/schilders/voor-niets-rijden/#voorstel')
        .'&utm_source=google'
        .'&jpwc_demo_gclid=Cj0KCQjwABC'
        .'&jpwc_demo_gbraid=0AAAAA-gbraid'
        .'&jpwc_demo_wbraid=wbraid_ok.1'
        .'&jpwc_demo_fbclid=fb.1.2.3'
        .'&jpwc_demo_click_ts='.rawurlencode($clickTs))
        ->assertRedirect(route('dashboard'));

    expect(session('public_demo_return_url'))
        ->toBe('https://jpwebcreation.nl/schilders/voor-niets-rijden/?utm_source=google#voorstel')
        ->and(session('public_demo_click_params'))->toBe([
            'jpwc_demo_gclid' => 'Cj0KCQjwABC',
            'jpwc_demo_gbraid' => '0AAAAA-gbraid',
            'jpwc_demo_wbraid' => 'wbraid_ok.1',
            'jpwc_demo_fbclid' => 'fb.1.2.3',
            'jpwc_demo_click_ts' => $clickTs,
        ]);
});

it('BL-188: voegt click-ID\'s toe aan proposalUrl vóór het anker met behoud van UTM', function () {
    $clickTs = now()->subHour()->toIso8601String();

    $this->get('/demo/start?template=schilders'
        .'&return='.rawurlencode('/schilders/voor-niets-rijden/#voorstel')
        .'&utm_source=google&utm_medium=cpc'
        .'&jpwc_demo_gclid=GCLID123'
        .'&jpwc_demo_click_ts='.rawurlencode($clickTs))
        ->assertRedirect(route('dashboard'));

    $user = demoFunnelLatestDemoUser();
    $service = app(PublicDemoSession::class);
    $request = demoFunnelRequestFor($user);

    $url = $service->proposalUrl($request);

    expect($url)->toBe(
        'https://jpwebcreation.nl/schilders/voor-niets-rijden/'
        .'?utm_source=google&utm_medium=cpc'
        .'&jpwc_demo_gclid=GCLID123'
        .'&jpwc_demo_click_ts='.rawurlencode($clickTs)
        .'#voorstel',
    );
});

it('BL-188: toont click-ID\'s in de Vraag mijn voorstel aan-href op het dossier', function () {
    $this->get('/demo/start?template=schilders&jpwc_demo_gclid=FromAds');
    $user = demoFunnelLatestDemoUser();
    $intake = demoFunnelFactoryIntake($user, 'schilders');
    $url = 'https://jpwebcreation.nl/schilders/voor-niets-rijden/?utm_source=google#voorstel';

    $this->actingAs($user)
        ->withSession(demoFunnelSession($user, 'schilders', [(int) $intake->id], $url, [
            'jpwc_demo_gclid' => 'FromAds',
        ]))
        ->get(route('intakes.show', $intake))
        ->assertOk()
        ->assertSee(
            'href="https://jpwebcreation.nl/schilders/voor-niets-rijden/?utm_source=google&amp;jpwc_demo_gclid=FromAds#voorstel"',
            false,
        );
});

it('BL-188: weigert ongeldige click-ID\'s en click_ts maar start de demo wél', function (string $query, array $expected) {
    $this->get('/demo/start?template=schilders&'.$query)
        ->assertRedirect(route('dashboard'));

    expect(session('public_demo_mode'))->toBeTrue()
        ->and(session('public_demo_template_key'))->toBe('schilders')
        ->and(session('public_demo_click_params'))->toBe($expected === [] ? null : $expected);
})->with([
    'lege string' => ['jpwc_demo_gclid=', []],
    'spaties' => ['jpwc_demo_gclid='.rawurlencode('ab cd'), []],
    'slash' => ['jpwc_demo_gclid='.rawurlencode('ab/cd'), []],
    'te lang' => ['jpwc_demo_gclid='.str_repeat('a', 201), []],
    'array' => ['jpwc_demo_gclid[]=x', []],
    'toekomstige ts' => ['jpwc_demo_gclid=ok&jpwc_demo_click_ts='.rawurlencode(now()->addDay()->toIso8601String()), [
        'jpwc_demo_gclid' => 'ok',
    ]],
    'te oud' => ['jpwc_demo_gclid=ok&jpwc_demo_click_ts='.rawurlencode(now()->subDays(91)->toIso8601String()), [
        'jpwc_demo_gclid' => 'ok',
    ]],
    'ongeldige ts' => ['jpwc_demo_click_ts=niet-een-datum', []],
]);

it('BL-188: nieuwe demostart zonder click-params wist eerdere waarden', function () {
    $this->get('/demo/start?template=schilders&jpwc_demo_gclid=KeepMe')
        ->assertRedirect(route('dashboard'));
    expect(session('public_demo_click_params'))->toBe(['jpwc_demo_gclid' => 'KeepMe']);

    $this->get('/demo/start?template=schilders')
        ->assertRedirect(route('dashboard'));
    expect(session('public_demo_click_params'))->toBeNull();
});

it('BL-188: airco-demo bewaart geen click-ID\'s', function () {
    $this->get('/demo/start?template=airco&jpwc_demo_gclid=ShouldIgnore&jpwc_demo_click_ts='.rawurlencode(now()->toIso8601String()))
        ->assertRedirect(route('dashboard'));

    expect(session('public_demo_click_params'))->toBeNull()
        ->and(session('public_demo_return_url'))->toBeNull();
});

it('BL-188: verlopen demosessie geeft geen click-ID\'s terug', function () {
    $this->get('/demo/start?template=schilders&jpwc_demo_gclid=Stale');
    $user = demoFunnelLatestDemoUser();
    $service = app(PublicDemoSession::class);
    $request = demoFunnelRequestFor($user);

    $request->session()->put('public_demo_expires_at', now()->subMinute()->toIso8601String());
    $request->session()->put('public_demo_click_params', ['jpwc_demo_gclid' => 'Stale']);

    expect($service->isSchildersDemo($request))->toBeFalse()
        ->and($service->proposalUrl($request))->toBeNull()
        ->and($service->clickParameters($request))->toBe([]);
});

it('BL-188: DemoReturnLink valideert click-ID-patroon en click_ts-marge', function () {
    expect(DemoReturnLink::clickParameters([
        'jpwc_demo_gclid' => 'Abc_123.-',
        'jpwc_demo_fbclid' => 'bad value!',
        'jpwc_demo_click_ts' => now()->addSeconds(60)->toIso8601String(),
    ]))->toHaveKeys(['jpwc_demo_gclid', 'jpwc_demo_click_ts'])
        ->and(DemoReturnLink::sanitizeClickTimestamp(now()->addMinutes(10)->toIso8601String()))->toBeNull()
        ->and(DemoReturnLink::sanitizeClickTimestamp('not-a-date'))->toBeNull()
        ->and(DemoReturnLink::withClickParameters(
            'https://jpwebcreation.nl/schilders/voor-niets-rijden/?utm_source=x#voorstel',
            ['jpwc_demo_gclid' => 'ABC'],
        ))->toBe('https://jpwebcreation.nl/schilders/voor-niets-rijden/?utm_source=x&jpwc_demo_gclid=ABC#voorstel')
        ->and(DemoReturnLink::withClickParameters(
            'https://evil.com/x',
            ['jpwc_demo_gclid' => 'ABC'],
        ))->toBe('https://evil.com/x');
});

it('vervangt het PDF-blok in een schildersdemo door de Vraag mijn voorstel aan-knop', function () {
    $this->get('/demo/start?template=schilders&utm_source=google');
    $user = demoFunnelLatestDemoUser();
    $intake = demoFunnelFactoryIntake($user, 'schilders');
    $url = 'https://jpwebcreation.nl/schilders/voor-niets-rijden/?utm_source=google#voorstel';

    $this->actingAs($user)
        ->withSession(demoFunnelSession($user, 'schilders', [(int) $intake->id], $url))
        ->get(route('intakes.show', $intake))
        ->assertOk()
        ->assertSee('data-testid="demo-proposal-cta"', false)
        ->assertSee('Vraag mijn voorstel aan')
        ->assertSee('Wil je dit voor je eigen schildersbedrijf? Ik stuur je mijn schriftelijke voorstel met kosten.')
        ->assertSee('href="'.$url.'"', false)
        ->assertDontSee('Wil je het demorapport als PDF?')
        ->assertDontSee('Stuur demorapport');
});

it('gebruikt de fallback-teruglink als de sessiewaarde ontbreekt in een schildersdemo', function () {
    $this->get('/demo/start?template=schilders');
    $user = demoFunnelLatestDemoUser();
    $intake = demoFunnelFactoryIntake($user, 'schilders');

    $this->actingAs($user)
        ->withSession(demoFunnelSession($user, 'schilders', [(int) $intake->id]))
        ->get(route('intakes.show', $intake))
        ->assertOk()
        ->assertSee('href="https://jpwebcreation.nl/schilders/voor-niets-rijden/#voorstel"', false);
});

it('laat het PDF-blok in een airco-demo ongewijzigd', function () {
    $this->get('/demo/start?template=airco');
    $user = demoFunnelLatestDemoUser();
    $intake = demoFunnelFactoryIntake($user, 'airco');

    $this->actingAs($user)
        ->withSession(demoFunnelSession($user, 'airco', [(int) $intake->id]))
        ->get(route('intakes.show', $intake))
        ->assertOk()
        ->assertSee('Wil je het demorapport als PDF?')
        ->assertSee('Stuur demorapport')
        ->assertSee('Ik stuur je het rapport van deze demo.')
        ->assertDontSee('Vraag mijn voorstel aan')
        ->assertDontSee('demo-proposal-cta', false);
});

it('geeft proposalUrl, dossierUrl en isSchildersDemo alleen in de juiste demo', function () {
    $this->get('/demo/start?template=schilders&utm_source=google')->assertRedirect(route('dashboard'));
    $user = demoFunnelLatestDemoUser();
    $intake = demoFunnelFactoryIntake($user, 'schilders');
    $service = app(PublicDemoSession::class);
    $request = demoFunnelRequestFor($user);

    expect($service->isSchildersDemo($request))->toBeTrue()
        ->and($service->proposalUrl($request))
        ->toBe('https://jpwebcreation.nl/schilders/voor-niets-rijden/?utm_source=google#voorstel')
        ->and($service->dossierUrl($request, $intake))->toBe(route('intakes.show', $intake));

    $other = Intake::factory()->create(['is_demo' => true]);
    expect($service->dossierUrl($request, $other))->toBeNull();

    $nonDemo = Intake::factory()->create([
        'company_id' => $user->company_id,
        'created_by' => $user->id,
        'is_demo' => false,
    ]);
    expect($service->dossierUrl($request, $nonDemo))->toBeNull();

    $request->session()->put('public_demo_template_key', 'airco');
    expect($service->isSchildersDemo($request))->toBeFalse()
        ->and($service->proposalUrl($request))->toBeNull();
});

// ---------------------------------------------------------------------------
// L2 · ik-taal in Joris' eigen demo
// ---------------------------------------------------------------------------

it('gebruikt ik-taal op het create-formulier van de demo', function () {
    $this->get('/demo/start?template=airco');
    $user = demoFunnelLatestDemoUser();

    $this->actingAs($user)
        ->withSession(demoFunnelSession($user, 'airco'))
        ->get(route('intakes.create'))
        ->assertOk()
        ->assertSee('In de demo verstuur ik geen e-mail.')
        ->assertDontSee('In de demo sturen we geen e-mail');
});

it('gebruikt ik-taal in de flashmeldingen van de demorapport-aanvraag', function () {
    $this->get('/demo/start?template=airco');
    $user = demoFunnelLatestDemoUser();
    $intake = demoFunnelFactoryIntake($user, 'airco');

    $this->actingAs($user)
        ->withSession(demoFunnelSession($user, 'airco', [(int) $intake->id]))
        ->post(route('demo.report-pdf', $intake), ['email' => 'jij@bedrijf.nl', 'website' => 'spam'])
        ->assertSessionHas('status', 'Bedankt. Ik stuur het demorapport zodra het klaar is.');
});

// ---------------------------------------------------------------------------
// K3 · provisioning + dashboardwelkom
// ---------------------------------------------------------------------------

it('provisioneert een Demo Schildersbedrijf met Demo Schilder voor schilders', function () {
    $user = app(PublicDemoWorkspaceProvisioner::class)
        ->provision(Str::lower((string) Str::ulid()), 'schilders');

    expect($user->company?->name)->toBe('Demo Schildersbedrijf')
        ->and($user->name)->toBe('Demo Schilder')
        ->and($user->email)->toStartWith('installateur+')
        ->and($user->email)->toEndWith('@demo.invalid')
        ->and($user->company?->slug)->toStartWith('publieke-demo-')
        ->and(app(PublicDemoWorkspaceProvisioner::class)->isEphemeralUser($user))->toBeTrue();
});

it('laat de standaard provisioning voor airco en zonder template ongewijzigd', function () {
    $provisioner = app(PublicDemoWorkspaceProvisioner::class);

    $default = $provisioner->provision(Str::lower((string) Str::ulid()));
    $airco = $provisioner->provision(Str::lower((string) Str::ulid()), 'airco');
    $viaAction = app(StartDemoIntake::class)->handle();
    $viaActionSchilders = app(StartDemoIntake::class)->handle('schilders');

    expect($default->company?->name)->toBe('Demo Installatiebedrijf')
        ->and($default->name)->toBe('Demo Installateur')
        ->and($airco->company?->name)->toBe('Demo Installatiebedrijf')
        ->and($airco->name)->toBe('Demo Installateur')
        ->and($viaAction->company?->name)->toBe('Demo Installatiebedrijf')
        ->and($viaActionSchilders->company?->name)->toBe('Demo Schildersbedrijf')
        ->and($viaActionSchilders->name)->toBe('Demo Schilder');
});

it('toont een eigen welkomsttekst zonder installateur of airco op het schilders-dashboard', function () {
    $this->get('/demo/start?template=schilders')->assertRedirect(route('dashboard'));
    $user = demoFunnelLatestDemoUser();

    $response = $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee("Je klant vult via een link binnen of buiten, onderdelen, staat, foto's en periode in. Jij kiest daarna: offerte, extra foto of langsgaan.", false)
        ->assertSee('Data is fictief en verdwijnt na 2 uur.')
        ->assertDontSee('tijdelijke installateur')
        ->assertDontSee('De AI haalt woninggegevens op');

    // Het e-mailadres van de demo-gebruiker bevat bewust nog het herkenningsvoorvoegsel.
    $html = str_replace($user->email, '', $response->getContent());

    expect(stripos($html, 'installateur'))->toBeFalse()
        ->and(stripos($html, 'airco'))->toBeFalse();
});

it('laat het airco-dashboard zijn installateurstekst houden', function () {
    $this->get('/demo/start?template=airco')->assertRedirect(route('dashboard'));

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('je werkt als tijdelijke installateur')
        ->assertDontSee('Je klant vult via een link binnen of buiten');
});

it('geeft de demo-gids een eigen welkomstekst voor schilders zonder het airco-gedrag te wijzigen', function () {
    $this->get('/demo/start?template=schilders');

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('isSchilders: true', false);

    $source = (string) file_get_contents(resource_path('js/demo-guide.js'));

    expect($source)
        ->toContain('config.isSchilders')
        ->toContain("Je klant vult via een link binnen of buiten, onderdelen, staat, foto's en periode in.")
        ->toContain('Jij kiest daarna: offerte, extra foto of langsgaan.')
        ->toContain('De AI haalt woninggegevens op');

    $this->get('/demo/start?template=airco');
    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('isSchilders: false', false);
});

// ---------------------------------------------------------------------------
// Restpunten K3 + H5
// ---------------------------------------------------------------------------

it('K3: schildersdemo biedt bij Nieuwe opname alleen Schildersopname aan', function () {
    $this->get('/demo/start?template=schilders');
    $user = demoFunnelLatestDemoUser();

    $html = $this->actingAs($user)
        ->withSession(demoFunnelSession($user, 'schilders'))
        ->get(route('intakes.create'))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('Schildersopname')
        ->and($html)->not->toContain('Airco-opname')
        ->and($html)->not->toContain('value="airco"');
});

it('K3: airco-demo houdt Airco-opname en Schildersopname in het aanmaakformulier', function () {
    $this->get('/demo/start?template=airco');
    $user = demoFunnelLatestDemoUser();

    $this->actingAs($user)
        ->withSession(demoFunnelSession($user, 'airco'))
        ->get(route('intakes.create'))
        ->assertOk()
        ->assertSee('Airco-opname')
        ->assertSee('Schildersopname');
});

it('K3: een schildersdemo maakt geen airco-opname aan als airco wordt meegestuurd', function () {
    $this->get('/demo/start?template=schilders');
    $user = demoFunnelLatestDemoUser();

    $this->actingAs($user)
        ->withSession(demoFunnelSession($user, 'schilders'))
        ->post(route('intakes.store'), [
            'template_key' => 'airco',
            'workflow_mode' => ContributionMode::Customer->value,
            'address_postal_code' => '2037GR',
            'address_house_number' => 273,
            'address_line' => 'Bernadottelaan 273',
            'address_city' => 'Haarlem',
            'customer_name' => 'Test Klant',
            'customer_email' => 'test-schilder@example.com',
        ])
        ->assertRedirect();

    $intake = Intake::query()->where('created_by', $user->id)->latest('id')->firstOrFail();
    $intake->load('templateVersion.template');

    expect($intake->templateVersion?->template?->key)->toBe('schilders');
});

it('H5: Terug naar website op de schilderswerkplek wijst naar de landingspagina met UTM', function () {
    $this->get('/demo/start?template=schilders');
    $user = demoFunnelLatestDemoUser();
    $intake = demoFunnelFactoryIntake($user, 'schilders');
    $url = 'https://jpwebcreation.nl/schilders/eigen-aanvragen/?utm_source=google&utm_medium=cpc';

    $html = $this->actingAs($user)
        ->withSession(demoFunnelSession($user, 'schilders', [(int) $intake->id], $url))
        ->get(route('intakes.workspace', $intake))
        ->assertOk()
        ->assertSee('Terug naar website')
        ->getContent();

    expect($html)->toContain('href="'.e($url).'"');
});

it('H5: zonder opgeslagen teruglink valt Terug naar website terug op het voorstel', function () {
    $this->get('/demo/start?template=schilders');
    $user = demoFunnelLatestDemoUser();
    $intake = demoFunnelFactoryIntake($user, 'schilders');

    $this->actingAs($user)
        ->withSession(demoFunnelSession($user, 'schilders', [(int) $intake->id]))
        ->get(route('intakes.workspace', $intake))
        ->assertOk()
        ->assertSee('href="https://jpwebcreation.nl/schilders/voor-niets-rijden/#voorstel"', false);
});

it('H5: airco-werkplek houdt Terug naar website op de app', function () {
    $this->get('/demo/start?template=airco');
    $user = demoFunnelLatestDemoUser();
    $intake = demoFunnelFactoryIntake($user, 'airco');

    $html = $this->actingAs($user)
        ->withSession(demoFunnelSession($user, 'airco', [(int) $intake->id]))
        ->get(route('intakes.workspace', $intake))
        ->assertOk()
        ->assertSee('Terug naar website')
        ->getContent();

    expect($html)->toContain('href="'.url('/').'"')
        ->and($html)->not->toContain('jpwebcreation.nl/schilders/');
});

it('toont op een opnieuw geopende afgeronde schildersdemolink de dossier- en voorstelknop', function () {
    $this->get('/demo/start?template=schilders&rol=klant&return='.rawurlencode('/schilders/eigen-aanvragen/#voorstel').'&utm_source=qa');

    $intake = Intake::query()->where('is_demo', true)->firstOrFail();
    $intake->forceFill([
        'status' => IntakeStatus::Completed,
        'completed_at' => now(),
    ])->save();

    $this->get($intake->customerUrl())
        ->assertStatus(410)
        ->assertSee('Deze link is al gebruikt')
        ->assertSee('Bekijk dit dossier als schilder')
        ->assertSee('Vraag mijn voorstel aan')
        ->assertSee(route('intakes.show', $intake), false)
        ->assertSee('https://jpwebcreation.nl/schilders/eigen-aanvragen/?utm_source=qa#voorstel', false)
        ->assertDontSee('Naar de homepage');
});

it('houdt op een afgeronde klantlink zonder schildersdemosessie de homepageknop', function () {
    $intake = Intake::factory()->create([
        'created_by' => User::factory()->create()->id,
        'intake_template_version_id' => IntakeTemplate::query()->where('key', 'schilders')->firstOrFail()->latestPublishedVersion()->id,
        'status' => IntakeStatus::Completed,
        'completed_at' => now(),
        'customer_access_enabled' => true,
    ]);

    $this->get($intake->customerUrl())
        ->assertStatus(410)
        ->assertSee('Deze link is al gebruikt')
        ->assertSee('Naar de homepage')
        ->assertDontSee('Bekijk dit dossier als schilder')
        ->assertDontSee('Vraag mijn voorstel aan');
});
