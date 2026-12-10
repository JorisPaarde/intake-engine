<?php

declare(strict_types=1);

use App\Domains\Profielbeheer\Actions\AcceptProfielbeheerAgreement;
use App\Domains\Profielbeheer\Enums\AcceptedVia;
use App\Domains\Profielbeheer\Enums\CaseStatus;
use App\Domains\Profielbeheer\Enums\EntryChannel;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Support\ProfielbeheerStatusPayload;
use App\Livewire\Customer\ProfielbeheerFlow;
use App\Models\User;
use Database\Seeders\IntakeTemplateSeeder;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(IntakeTemplateSeeder::class);
    $this->user = User::factory()->create();
    config(['profielbeheer.pilot_creator_email' => $this->user->email]);
    config(['profielbeheer.internal_token' => 'test-internal-token-pb']);
});

function mcVanGalenSheetPath(): string
{
    return base_path('tests/fixtures/profielbeheer/feitenbladen/01-mc-van-galen-heemstede.json');
}

function bibalieSheetPath(): string
{
    return base_path('tests/fixtures/profielbeheer/feitenbladen/09-bibalie-zandvoort.json');
}

test('import mc van galen via command: brief, niet_geclaimd, geen trial, formlink', function () {
    expect(Artisan::call('profielbeheer:import', [
        'path' => mcVanGalenSheetPath(),
        '--entry' => 'brief',
        '--aanvraag-naam' => 'Mark van Galen',
        '--aanvraag-telefoon' => '06 38113397',
        '--aanvraag-keuze' => 'kennismaken',
        '--aanvraag-at' => '2026-12-01T10:00:00+01:00',
    ]))->toBe(0);

    $case = ProfielbeheerCase::query()->where('slug', '01-mc-van-galen-heemstede')->firstOrFail();

    expect($case->entry)->toBe(EntryChannel::Brief)
        ->and($case->trialMonths())->toBe(0)
        ->and($case->profile_presence->value)->toBe('niet_geclaimd')
        ->and($case->place_id)->toBe('ChIJZ99AbMzoxUcRR5RVjRRKkdk')
        ->and($case->website_url)->toBeNull()
        ->and($case->accepted_via)->toBe(AcceptedVia::Aanvraag)
        ->and($case->accepted_at?->toIso8601String())->toStartWith('2026-12-01')
        ->and($case->case_status)->toBe(CaseStatus::Active)
        ->and($case->confirmed_fields['company_name'] ?? null)->toContain('MC van Galen')
        ->and($case->confirmed_fields['phone'] ?? null)->toBe('06 38113397');

    $payload = app(ProfielbeheerStatusPayload::class)->forCase($case);
    expect($payload['entry'])->toBe('brief')
        ->and($payload['accepted_via'])->toBe('aanvraag')
        ->and($payload['trial_months'])->toBe(0)
        ->and($payload['next_step']['key'])->toBeIn(['intake', 'terms']);
});

test('import is idempotent per place_id', function () {
    Artisan::call('profielbeheer:import', [
        'path' => mcVanGalenSheetPath(),
        '--entry' => 'brief',
        '--aanvraag-keuze' => 'kennismaken',
    ]);
    $first = ProfielbeheerCase::query()->where('place_id', 'ChIJZ99AbMzoxUcRR5RVjRRKkdk')->count();

    Artisan::call('profielbeheer:import', [
        'path' => mcVanGalenSheetPath(),
        '--entry' => 'brief',
        '--aanvraag-keuze' => 'kennismaken',
        '--aanvraag-naam' => 'Opnieuw',
    ]);
    $second = ProfielbeheerCase::query()->where('place_id', 'ChIJZ99AbMzoxUcRR5RVjRRKkdk')->count();

    expect($first)->toBe(1)->and($second)->toBe(1);
    $aanvraag = ProfielbeheerCase::query()->where('place_id', 'ChIJZ99AbMzoxUcRR5RVjRRKkdk')->firstOrFail()->aanvraag;
    expect($aanvraag['naam'] ?? null)->toBe('Opnieuw');
});

test('terugbellen maakt geen formlink en blokkeert de flow', function () {
    Artisan::call('profielbeheer:import', [
        'path' => mcVanGalenSheetPath(),
        '--entry' => 'brief',
        '--aanvraag-keuze' => 'terugbellen',
    ]);
    $case = ProfielbeheerCase::query()->where('slug', '01-mc-van-galen-heemstede')->firstOrFail();

    expect($case->case_status)->toBe(CaseStatus::Terugbellen)
        ->and($case->accepted_at)->toBeNull();

    $this->get('/profielbeheer/'.$case->code)->assertStatus(410);

    $payload = app(ProfielbeheerStatusPayload::class)->forCase($case);
    expect($payload['next_step']['key'])->toBe('terugbellen');
});

test('internal import endpoint eist bearer token en geeft url terug', function () {
    $sheet = json_decode((string) file_get_contents(mcVanGalenSheetPath()), true, 512, JSON_THROW_ON_ERROR);

    $this->postJson('/internal/profielbeheer/import', [
        'fact_sheet' => $sheet,
        'entry' => 'brief',
        'aanvraag_keuze' => 'profiel-eerst',
        'aanvraag_at' => '2026-12-02T09:00:00+01:00',
    ])->assertUnauthorized();

    $this->withToken('test-internal-token-pb')
        ->postJson('/internal/profielbeheer/import', [
            'fact_sheet' => $sheet,
            'entry' => 'brief',
            'aanvraag_naam' => 'Mark',
            'aanvraag_telefoon' => '+31638113397',
            'aanvraag_keuze' => 'profiel-eerst',
            'aanvraag_at' => '2026-12-02T09:00:00+01:00',
        ])
        ->assertCreated()
        ->assertJsonPath('entry', 'brief')
        ->assertJsonPath('profile_presence', 'niet_geclaimd')
        ->assertJsonPath('trial_months', 0)
        ->assertJsonStructure(['url', 'code', 'status_json_url']);
});

test('brief met aanvraag-ja toont voorwaarden-scherm zonder nieuw ja', function () {
    Artisan::call('profielbeheer:import', [
        'path' => mcVanGalenSheetPath(),
        '--entry' => 'brief',
        '--aanvraag-keuze' => 'kennismaken',
        '--aanvraag-at' => '2026-12-01T10:00:00+01:00',
    ]);
    $case = ProfielbeheerCase::query()->where('slug', '01-mc-van-galen-heemstede')->firstOrFail();
    $fields = is_array($case->confirmed_fields) ? $case->confirmed_fields : [];
    $fields['_no_website_done'] = true;
    $fields['_website_confirmed'] = true;
    $fields['_decisions'] = ['company' => 'ok', 'work' => 'ok', 'where_when' => 'ok'];
    $case->confirmed_fields = $fields;
    $case->save();

    Livewire::test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->set('screen', 'agreement')
        ->assertSee('Ja, start mijn abonnement', false)
        ->assertDontSee('Klopt, ga verder', false)
        ->assertDontSee('Ja, start mijn twee gratis maanden', false)
        ->assertDontSee('gratis', false)
        ->assertSee('€79 per maand excl. btw', false)
        ->assertSee('Je krijgt elke maand een factuur per mail.', false)
        ->assertDontSee('SEPA', false)
        ->assertDontSee('incasso', false);
});

test('jamie mail-entry behoudt trial 2 en accepted_via formulier', function () {
    Artisan::call('profielbeheer:create-pilot', ['persona' => 'jamie']);
    $case = ProfielbeheerCase::query()->latest('id')->firstOrFail();

    expect($case->entry)->toBe(EntryChannel::Mail)
        ->and($case->trialMonths())->toBe(2);

    app(AcceptProfielbeheerAgreement::class)->handle($case);
    $case->refresh();

    expect($case->accepted_via)->toBe(AcceptedVia::Formulier)
        ->and($case->terms_confirmed_at)->not->toBeNull();

    $payload = app(ProfielbeheerStatusPayload::class)->forCase($case);
    expect($payload['entry'])->toBe('mail')
        ->and($payload['accepted_via'])->toBe('formulier')
        ->and($payload['trial_months'])->toBe(2);
});

test('import --fresh maakt nieuwe case zonder bestaande te wijzigen', function () {
    Artisan::call('profielbeheer:import', [
        'path' => mcVanGalenSheetPath(),
        '--entry' => 'brief',
        '--aanvraag-keuze' => 'kennismaken',
        '--aanvraag-naam' => 'Origineel',
    ]);
    $original = ProfielbeheerCase::query()->where('slug', '01-mc-van-galen-heemstede')->firstOrFail();
    $originalCode = $original->code;
    $original->terms_confirmed_at = now();
    $original->save();

    expect(Artisan::call('profielbeheer:import', [
        'path' => mcVanGalenSheetPath(),
        '--entry' => 'brief',
        '--aanvraag-keuze' => 'kennismaken',
        '--aanvraag-naam' => 'Vers',
        '--fresh' => true,
    ]))->toBe(0);

    $original->refresh();
    expect($original->code)->toBe($originalCode)
        ->and($original->terms_confirmed_at)->not->toBeNull()
        ->and($original->aanvraag['naam'] ?? null)->toBe('Origineel');

    $fresh = ProfielbeheerCase::query()
        ->where('place_id', 'ChIJZ99AbMzoxUcRR5RVjRRKkdk')
        ->where('id', '!=', $original->id)
        ->latest('id')
        ->firstOrFail();

    expect($fresh->slug)->toStartWith('01-mc-van-galen-heemstede-fresh-')
        ->and($fresh->terms_confirmed_at)->toBeNull()
        ->and($fresh->aanvraag['naam'] ?? null)->toBe('Vers')
        ->and($fresh->code)->not->toBe($originalCode);
});

test('import bibalie: heeft_profiel, geen website, trial 0, aanvraag', function () {
    expect(Artisan::call('profielbeheer:import', [
        'path' => bibalieSheetPath(),
        '--entry' => 'brief',
        '--aanvraag-naam' => 'Bibalie',
        '--aanvraag-telefoon' => '023 573 4122',
        '--aanvraag-keuze' => 'kennismaken',
        '--trial' => '0',
    ]))->toBe(0);

    $case = ProfielbeheerCase::query()->where('slug', '09-bibalie-zandvoort')->firstOrFail();

    expect($case->profile_presence->value)->toBe('heeft_profiel')
        ->and($case->website_url)->toBeNull()
        ->and($case->trialMonths())->toBe(0)
        ->and($case->accepted_via)->toBe(AcceptedVia::Aanvraag)
        ->and($case->terms_confirmed_at)->toBeNull()
        ->and($case->place_id)->toBe('ChIJP5twDhLsxUcRD2J9WjsEjcY')
        ->and($case->company_name)->toContain('Bibalie');
});
