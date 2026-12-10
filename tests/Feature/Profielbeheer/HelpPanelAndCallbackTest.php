<?php

declare(strict_types=1);

use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Support\HelpPanel;
use App\Livewire\Customer\ProfielbeheerFlow;
use App\Mail\ProfielbeheerCallbackRequested;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    Http::fake();
    config(['profielbeheer.internal_token' => 'test-token-pb']);
    config(['profielbeheer.notify_mail_to' => 'info@jpwebcreation.nl']);
});

test('help panel is closed by default and opens on second validation error', function () {
    $case = ProfielbeheerCase::factory()->create([
        'website_url' => 'https://example.nl',
        'confirmed_fields' => ['_website_confirmed' => true],
    ]);

    Livewire::test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->assertSet('screen', 'review')
        ->assertSet('helpOpen', false)
        ->assertSee('Lukt het niet?')
        ->call('goAgreement')
        ->assertHasErrors('blocks')
        ->assertSet('helpOpen', false)
        ->call('goAgreement')
        ->assertHasErrors('blocks')
        ->assertSet('helpOpen', true)
        ->assertSee('Stuur me een mailtje')
        ->assertSee('Bel me terug')
        ->assertSee('Lukt het niet? Ik help je graag.');
});

test('coming back opens help only after last tick older than 10 minutes', function () {
    $case = ProfielbeheerCase::factory()->create([
        'website_url' => 'https://example.nl',
        'confirmed_fields' => [
            '_website_confirmed' => true,
            '_steps_seen' => ['review' => now()->subHour()->toIso8601String()],
            '_steps_tick' => ['review' => now()->subMinutes(11)->toIso8601String()],
        ],
    ]);

    Livewire::test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->assertSet('screen', 'review')
        ->assertSet('helpOpen', true);
});

test('access waiting older than 24 hours opens help for heeft_profiel', function () {
    $case = ProfielbeheerCase::factory()->create([
        'profile_presence' => ProfilePresence::HeeftProfiel,
        'terms_confirmed_at' => now()->subDays(2),
        'accepted_at' => now()->subDays(2),
        'access_status' => [
            'gbp' => [
                'received' => false,
                'requested_at' => now()->subHours(25)->toIso8601String(),
            ],
        ],
    ]);

    Livewire::withQueryParams(['stap' => 'toegang'])
        ->test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->assertSet('screen', 'access')
        ->assertSet('helpOpen', true);
});

test('stuck timer method opens help when unfinished', function () {
    $case = ProfielbeheerCase::factory()->create([
        'website_url' => 'https://example.nl',
        'confirmed_fields' => ['_website_confirmed' => true],
    ]);

    Livewire::test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->assertSet('helpOpen', false)
        ->assertSet('helpStuckMs', 90_000)
        ->call('openHelpFromTimer')
        ->assertSet('helpOpen', true)
        ->call('toggleHelp')
        ->assertSet('helpOpen', false)
        ->call('openHelpFromTimer')
        ->assertSet('helpOpen', false);
});

test('belverzoek persists payload mails info and appears on dagbord', function () {
    Mail::fake();

    $case = ProfielbeheerCase::factory()->create([
        'company_name' => 'Schildersbedrijf Test',
        'website_url' => 'https://example.nl',
        'confirmed_fields' => ['_website_confirmed' => true],
    ]);
    $case->intake->update([
        'customer_name' => 'Anna Test',
        'customer_phone' => '0612345678',
    ]);

    Livewire::test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->call('toggleHelp')
        ->call('toggleCallback')
        ->set('callbackName', 'Anna Test')
        ->set('callbackPhone', '06 12 34 56 78')
        ->call('submitCallback')
        ->assertSet('callbackConfirmed', true)
        ->assertSee('Ik bel je zo snel mogelijk terug');

    $case->refresh();
    expect($case->callback_requested_at)->not->toBeNull()
        ->and($case->callback_payload['name'] ?? null)->toBe('Anna Test')
        ->and($case->callback_payload['phone'] ?? null)->toBe('06 12 34 56 78')
        ->and($case->callback_payload['screen'] ?? null)->toBe('review');

    Mail::assertSent(ProfielbeheerCallbackRequested::class, function (ProfielbeheerCallbackRequested $mail): bool {
        return $mail->hasTo('info@jpwebcreation.nl')
            && str_contains($mail->envelope()->subject, 'Belverzoek: Schildersbedrijf Test');
    });

    $this->withToken('test-token-pb')
        ->getJson('/internal/profielbeheer/callbacks')
        ->assertOk()
        ->assertJsonPath('open_callbacks.0.code', $case->code)
        ->assertJsonPath('open_callbacks.0.label', 'Eerst terugbellen');
});

test('weet ik niet goes to review with route_unknown task', function () {
    $case = ProfielbeheerCase::factory()->create([
        'profile_presence' => ProfilePresence::Onbekend,
        'website_url' => 'https://example.nl',
        'confirmed_fields' => ['_website_confirmed' => true],
    ]);

    Livewire::test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->assertSet('screen', 'profile_question')
        ->call('answerUnknownProfile')
        ->assertSet('screen', 'review')
        ->assertSet('helpOpen', false);

    expect($case->fresh()->profile_presence)->toBe(ProfilePresence::Onbekend);
});

test('dit profiel is nog niet van mij switches to niet_geclaimd claim route', function () {
    $case = ProfielbeheerCase::factory()->create([
        'profile_presence' => ProfilePresence::HeeftProfiel,
        'is_claimed' => true,
        'access_route' => 'invite_manager',
        'terms_confirmed_at' => now(),
        'accepted_at' => now(),
    ]);
    $case->intake->update(['customer_email' => 'switch@example.invalid']);

    Mail::fake();

    Livewire::withQueryParams(['stap' => 'toegang'])
        ->test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->assertSet('screen', 'access')
        ->call('markProfileNotMine')
        ->assertSet('screen', 'access')
        ->assertSee('Duidelijk. Dan claim je het eerst');

    $case->refresh();
    expect($case->profile_presence)->toBe(ProfilePresence::NietGeclaimd)
        ->and($case->access_route)->toBe('claim_then_manager')
        ->and($case->is_claimed)->toBeFalse();
});

test('help stuck thresholds are ninety seconds default and three minutes access', function () {
    expect(HelpPanel::STUCK_SECONDS_DEFAULT)->toBe(90)
        ->and(HelpPanel::STUCK_SECONDS_ACCESS)->toBe(180)
        ->and(HelpPanel::STUCK_SECONDS)->toBe(180)
        ->and(HelpPanel::ACCESS_WAITING_HOURS)->toBe(24)
        ->and(HelpPanel::RETURN_MINUTES)->toBe(10);
});
