<?php

declare(strict_types=1);

use App\Domains\Profielbeheer\Actions\CreateProfielbeheerWebsiteCase;
use App\Domains\Profielbeheer\Enums\EntryChannel;
use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Models\User;
use Database\Seeders\IntakeTemplateSeeder;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    $this->seed(IntakeTemplateSeeder::class);
    $this->user = User::factory()->create();
    config(['profielbeheer.pilot_creator_email' => $this->user->email]);
    $this->withoutVite();
});

test('get start toont rustige pagina zonder Profielbeheer-jargon', function (string $query) {
    $this->get('/profielbeheer/start'.$query)
        ->assertOk()
        ->assertSee('Start met je Google-bedrijfsprofiel', false)
        ->assertSee('€79 per maand excl. btw: de oprichtersprijs voor de eerste 10 bedrijven', false)
        ->assertSee('wie later instapt betaalt €99 per maand excl. btw', false)
        ->assertSee('Je Google-profiel', false)
        ->assertSee('Bel Joris op 06 21 22 88 84', false)
        ->assertDontSee('>Profielbeheer<', false)
        ->assertDontSee('Profielbeheer', false)
        ->assertDontSee('schilders', false);

    if ($query !== '') {
        $this->get('/profielbeheer/start'.$query)
            ->assertSee('name="branche"', false)
            ->assertSee('value="schilder"', false);
    }
})->with(['algemeen' => '', 'branche' => '?branche=schilder']);

test('post start weigert lege of ongeldige invoer met nederlandse fouten', function () {
    $this->from('/profielbeheer/start')
        ->post('/profielbeheer/start', [])
        ->assertRedirect('/profielbeheer/start')
        ->assertSessionHasErrors([
            'company_name',
            'place_or_address',
            'contact_name',
            'email',
            'phone',
        ]);

    $this->from('/profielbeheer/start')
        ->post('/profielbeheer/start', [
            'company_name' => 'Schildersbedrijf De Test',
            'place_or_address' => 'Haarlem',
            'contact_name' => 'Jan Test',
            'email' => 'geen-mail',
            'phone' => '123',
        ])
        ->assertRedirect('/profielbeheer/start')
        ->assertSessionHasErrors(['email', 'phone']);

    expect(ProfielbeheerCase::query()->count())->toBe(0);
});

test('post start maakt website-case aan en redirect naar de flow', function () {
    $response = $this->post('/profielbeheer/start', [
        'company_name' => 'Schildersbedrijf De Test',
        'place_or_address' => 'Haarlem',
        'contact_name' => 'Jan Test',
        'email' => 'jan@example.com',
        'phone' => '06 12345678',
        'branche' => 'schilder',
    ]);

    $case = ProfielbeheerCase::query()->latest('id')->first();

    expect($case)->not->toBeNull()
        ->and($case->company_name)->toBe('Schildersbedrijf De Test')
        ->and($case->entry)->toBe(EntryChannel::Website)
        ->and($case->trialMonths())->toBe(0)
        ->and($case->profile_presence)->toBe(ProfilePresence::Onbekend)
        ->and($case->aanvraag['branche'] ?? null)->toBe('schilder')
        ->and($case->aanvraag['naam'] ?? null)->toBe('Jan Test')
        ->and($case->intake->customer_email)->toBe('jan@example.com')
        ->and($case->intake->customer_phone)->toBe('06 12345678')
        ->and($case->intake->address_city)->toBe('Haarlem');

    $response->assertRedirect('/profielbeheer/'.$case->code);

    $this->get('/profielbeheer/'.$case->code)
        ->assertOk()
        ->assertSee('Heb je al een Google-bedrijfsprofiel?', false)
        ->assertDontSee('Profielbeheer', false)
        ->assertDontSee('schilders', false);
});

test('start route is rate-limited per ip', function () {
    config(['profielbeheer.start.throttle_per_minute' => 2]);
    RateLimiter::clear('pb-start:'.hash('sha256', '127.0.0.1'));

    $payload = [
        'company_name' => 'Schildersbedrijf De Test',
        'place_or_address' => 'Haarlem',
        'contact_name' => 'Jan Test',
        'email' => 'een@example.com',
        'phone' => '06 12345678',
    ];

    $this->post('/profielbeheer/start', $payload)->assertRedirect();
    $this->post('/profielbeheer/start', [...$payload, 'email' => 'twee@example.com'])->assertRedirect();
    $this->post('/profielbeheer/start', [...$payload, 'email' => 'drie@example.com'])->assertTooManyRequests();

    expect(ProfielbeheerCase::query()->count())->toBe(2);
});

test('staging website-start valt terug op de eerste user als de ingestelde aanmaker ontbreekt', function (string $configured) {
    $creator = $this->user;
    $this->withoutMiddleware();
    config(['profielbeheer.pilot_creator_email' => $configured]);
    app()->instance('env', 'staging');

    $this->post('/profielbeheer/start', [
        'company_name' => 'Testschilder (TEST)',
        'place_or_address' => 'Teststraat 1, 2011 TE Haarlem',
        'contact_name' => 'Testschilder',
        'email' => 'test@example.invalid',
        'phone' => '0600000000',
    ])->assertRedirect();

    expect(ProfielbeheerCase::query()->sole()->intake->created_by)->toBe($creator->id);
})->with(['leeg' => '', 'onbekend adres' => 'installateur@example.com']);

test('buiten staging blijft een ontbrekende website-start aanmaker een fout', function () {
    config(['profielbeheer.pilot_creator_email' => 'installateur@example.com']);

    expect(fn () => app(CreateProfielbeheerWebsiteCase::class)->handle([
        'company_name' => 'Testschilder (TEST)',
        'place_or_address' => 'Teststraat 1, 2011 TE Haarlem',
        'contact_name' => 'Testschilder',
        'email' => 'test@example.invalid',
        'phone' => '0600000000',
    ]))->toThrow(RuntimeException::class, 'Geen website-start aanmaker gevonden');

    expect(ProfielbeheerCase::query()->count())->toBe(0);
});
