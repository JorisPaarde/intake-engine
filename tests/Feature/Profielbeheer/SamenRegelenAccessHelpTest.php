<?php

declare(strict_types=1);

use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Support\CalmHelpLinks;
use App\Livewire\Customer\ProfielbeheerFlow;
use App\Mail\ProfielbeheerCallbackRequested;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    Http::fake();
    config(['profielbeheer.internal_token' => 'test-token-pb']);
    config(['profielbeheer.notify_mail_to' => 'info@jpwebcreation.nl']);
    config(['profielbeheer.phone' => '06 21 22 88 84']);
    config(['profielbeheer.phone_tel' => '+31621228884']);
    config(['profielbeheer.whatsapp_url' => 'https://wa.me/31621228884']);
});

test('toegangsstap toont samen-regelen met bel whatsapp en terugbel', function () {
    $case = ProfielbeheerCase::factory()->create([
        'company_name' => 'Schildersbedrijf De Kwast',
        'profile_presence' => ProfilePresence::HeeftProfiel,
        'terms_confirmed_at' => now(),
        'accepted_at' => now(),
        'access_status' => [
            'gbp' => ['received' => false],
        ],
    ]);

    Livewire::withQueryParams(['stap' => 'toegang'])
        ->test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->assertSet('screen', 'access')
        ->assertSee('Liever samen regelen? In 10 minuten aan de telefoon of ik kom even langs')
        ->assertSee('Bel 06 21 22 88 84')
        ->assertSeeHtml('href="tel:+31621228884"')
        ->assertSeeHtml('data-testid="samen-regelen-whatsapp"')
        ->assertSeeHtml('data-testid="samen-regelen-terugbel"')
        ->assertSee('Kopieer e-mailadres'); // primaire zelf-doen blijft intact
});

test('samen-regelen verdwijnt als gbp-toegang binnen is', function () {
    $case = ProfielbeheerCase::factory()->create([
        'profile_presence' => ProfilePresence::HeeftProfiel,
        'terms_confirmed_at' => now(),
        'accepted_at' => now(),
        'access_status' => [
            'gbp' => ['received' => true, 'received_at' => now()->toIso8601String()],
            'manager_confirmed' => true,
        ],
    ]);

    // Access klaar → ?stap=toegang springt naar foto’s; samen-regelen hoort daar niet.
    Livewire::withQueryParams(['stap' => 'toegang'])
        ->test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->assertSet('screen', 'photos')
        ->assertDontSee('Liever samen regelen?');
});

test('whatsapp-link voor samen-regelen bevat bedrijfsnaam', function () {
    $case = ProfielbeheerCase::factory()->create([
        'company_name' => 'Schildersbedrijf De Kwast',
    ]);

    $url = CalmHelpLinks::samenRegelenWhatsapp($case);

    expect($url)->toStartWith('https://wa.me/31621228884?text=')
        ->and(urldecode($url))->toContain('Schildersbedrijf De Kwast')
        ->and(urldecode($url))->toContain('samen mijn Google-toegang regelen');
});

test('samen-regelen terugbel zet note en mailt via bestaande callback-route', function () {
    Mail::fake();

    $case = ProfielbeheerCase::factory()->create([
        'company_name' => 'Schildersbedrijf De Kwast',
        'profile_presence' => ProfilePresence::HeeftProfiel,
        'terms_confirmed_at' => now(),
        'accepted_at' => now(),
        'access_status' => [
            'gbp' => ['received' => false],
        ],
    ]);
    $case->intake->update([
        'customer_name' => 'Mark Test',
        'customer_phone' => '0612345678',
    ]);

    Livewire::withQueryParams(['stap' => 'toegang'])
        ->test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->call('openSamenRegelenCallback')
        ->assertSet('showCallback', true)
        ->assertSet('helpOpen', true)
        ->assertSet('callbackNote', 'samen_regelen')
        ->set('callbackName', 'Mark Test')
        ->set('callbackPhone', '06 12 34 56 78')
        ->call('submitCallback')
        ->assertSet('callbackConfirmed', true)
        ->assertSet('callbackNote', '');

    $case->refresh();
    expect($case->callback_requested_at)->not->toBeNull()
        ->and($case->callback_payload['note'] ?? null)->toBe('samen_regelen')
        ->and($case->callback_payload['screen'] ?? null)->toBe('access')
        ->and($case->callback_payload['name'] ?? null)->toBe('Mark Test');

    Mail::assertSent(ProfielbeheerCallbackRequested::class, function (ProfielbeheerCallbackRequested $mail): bool {
        return $mail->hasTo('info@jpwebcreation.nl')
            && ($mail->payload['note'] ?? null) === 'samen_regelen';
    });
});

test('onbekend-toegang toont geen samen-regelen-blok', function () {
    $case = ProfielbeheerCase::factory()->create([
        'profile_presence' => ProfilePresence::Onbekend,
        'terms_confirmed_at' => now(),
        'accepted_at' => now(),
    ]);

    Livewire::withQueryParams(['stap' => 'toegang'])
        ->test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->assertSet('screen', 'access')
        ->assertDontSee('Liever samen regelen?')
        ->assertSee('Lukt het niet?');
});
