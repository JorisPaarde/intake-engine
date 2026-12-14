<?php

declare(strict_types=1);

use App\Domains\Profielbeheer\Actions\AcceptProfielbeheerAgreement;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Support\ProfielbeheerStatusPayload;
use App\Livewire\Customer\ProfielbeheerFlow;
use App\Models\User;
use Database\Seeders\IntakeTemplateSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(IntakeTemplateSeeder::class);
    $this->user = User::factory()->create();
    config(['profielbeheer.pilot_creator_email' => $this->user->email]);
});

test('jamie persona krijgt trial_months 2 en first_invoice_at na akkoord', function () {
    Artisan::call('profielbeheer:create-pilot', ['persona' => 'jamie']);
    $case = ProfielbeheerCase::query()->latest('id')->firstOrFail();

    expect($case->trialMonths())->toBe(2)
        ->and($case->hasTrial())->toBeTrue()
        ->and($case->firstInvoiceAt())->toBeNull();

    Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:00', 'Europe/Amsterdam'));
    app(AcceptProfielbeheerAgreement::class)->handle($case);
    $case->refresh();

    expect($case->firstInvoiceAt()?->toDateString())->toBe('2027-02-10');

    $payload = app(ProfielbeheerStatusPayload::class)->forCase($case);
    expect($payload['trial_months'])->toBe(2)
        ->and($payload['first_invoice_at'])->toStartWith('2027-02-10');

    Carbon::setTestNow();
});

test('de-kwast persona krijgt geen trial en factuur start bij akkoord', function () {
    Artisan::call('profielbeheer:create-pilot', ['persona' => 'de-kwast']);
    $case = ProfielbeheerCase::query()->latest('id')->firstOrFail();

    expect($case->trialMonths())->toBe(0)
        ->and($case->hasTrial())->toBeFalse();

    Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:00', 'Europe/Amsterdam'));
    app(AcceptProfielbeheerAgreement::class)->handle($case);
    $case->refresh();

    expect($case->firstInvoiceAt()?->toDateString())->toBe('2026-12-10');

    $payload = app(ProfielbeheerStatusPayload::class)->forCase($case);
    expect($payload['trial_months'])->toBe(0)
        ->and($payload['first_invoice_at'])->toStartWith('2026-12-10');

    Carbon::setTestNow();
});

test('create-pilot --trial overschrijft persona', function () {
    Artisan::call('profielbeheer:create-pilot', [
        'persona' => 'jamie',
        '--trial' => '0',
    ]);
    $case = ProfielbeheerCase::query()->latest('id')->firstOrFail();

    expect($case->trialMonths())->toBe(0);
});

test('akkoordscherm toont trial-copy bij trial_months 2', function () {
    $case = ProfielbeheerCase::factory()->create([
        'trial_months' => 2,
        'website_url' => null,
        'confirmed_fields' => [
            '_website_confirmed' => true,
            '_no_website_done' => true,
            '_decisions' => [
                'company' => 'ok',
                'work' => 'ok',
                'where_when' => 'ok',
            ],
        ],
    ]);

    Livewire::test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->set('screen', 'agreement')
        ->assertSee('Je krijgt 2 maanden gratis', false)
        ->assertSee('factuur per mail', false)
        ->assertSee('Ja, start mijn twee gratis maanden', false)
        ->assertDontSee('Ja, start mijn abonnement', false)
        ->assertDontSee('Het is €79 per maand excl. btw: de oprichtersprijs voor de eerste 10 schilders (wie later instapt betaalt €99 per maand excl. btw). Je krijgt elke maand een factuur per mail.', false)
        ->assertDontSee('Liever bellen?', false)
        ->assertSee('Lukt het niet?', false);
});

test('akkoordscherm toont geen gratis-tekst zonder trial', function () {
    $case = ProfielbeheerCase::factory()->create([
        'trial_months' => 0,
        'website_url' => null,
        'confirmed_fields' => [
            '_website_confirmed' => true,
            '_no_website_done' => true,
            '_decisions' => [
                'company' => 'ok',
                'work' => 'ok',
                'where_when' => 'ok',
            ],
        ],
    ]);

    Livewire::test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->set('screen', 'agreement')
        ->assertSee('Het is €79 per maand excl. btw: de oprichtersprijs voor de eerste 10 schilders (wie later instapt betaalt €99 per maand excl. btw). Je krijgt elke maand een factuur per mail. Opzeggen kan per maand.', false)
        ->assertSee('Ja, start mijn abonnement', false)
        ->assertDontSee('gratis', false)
        ->assertDontSee('SEPA', false);
});
