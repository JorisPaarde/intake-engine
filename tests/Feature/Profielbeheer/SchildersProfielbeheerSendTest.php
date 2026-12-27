<?php

declare(strict_types=1);

use App\Domains\Profielbeheer\Actions\SendProfielbeheerTemplateMail;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Support\SchildersMaandoverzicht;
use App\Mail\ProfielbeheerAccessMail;
use App\Models\User;
use Database\Seeders\IntakeTemplateSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->seed(IntakeTemplateSeeder::class);
    $this->user = User::factory()->create();
    config(['profielbeheer.pilot_creator_email' => $this->user->email]);
    Mail::fake();
});

function schrijfFeitenblad(array $sheet): string
{
    $path = tempnam(sys_get_temp_dir(), 'pb-sheet-');
    file_put_contents($path, json_encode($sheet, JSON_UNESCAPED_UNICODE));

    return $path;
}

it('kiest via de verzendactie de schilderstemplate voor een briefimport zonder schilder in de naam', function () {
    $path = schrijfFeitenblad([
        'slug' => 'de-kwast-brief',
        'naam' => ['waarde' => 'De Kwast'],
        'plaats' => ['waarde' => 'Haarlem'],
        'adres' => ['waarde' => 'Kerkstraat 1, 2011 AA Haarlem'],
        'maps' => ['place_id' => 'kwast-brief-place'],
        'bron' => 'profielcheck-dossier',
    ]);

    expect(Artisan::call('profielbeheer:import', [
        'path' => $path,
        '--entry' => 'brief',
        '--trial' => '0',
    ]))->toBe(0);

    $case = ProfielbeheerCase::query()->where('slug', 'de-kwast-brief')->firstOrFail();
    $case->intake->update(['customer_email' => 'kwast@example.invalid']);

    $result = app(SendProfielbeheerTemplateMail::class)->handle($case->fresh(), 'start-brief');

    expect($result['template'])->toBe('mail/start-brief-schilder.txt');
    Mail::assertSent(ProfielbeheerAccessMail::class, function (ProfielbeheerAccessMail $mail): bool {
        return $mail->templateId === 'start-brief-schilder'
            && ! str_contains(mb_strtolower($mail->rendered['plain']), 'review');
    });
});

it('herkent een briefimport zonder bron als schilder en laat schilderij met andere branche ongemoeid', function () {
    $path = schrijfFeitenblad([
        'slug' => 'de-kwast-zonder-bron',
        'naam' => ['waarde' => 'De Kwast'],
        'plaats' => ['waarde' => 'Haarlem'],
        'adres' => ['waarde' => 'Kerkstraat 1, 2011 AA Haarlem'],
        'maps' => ['place_id' => 'kwast-zonder-bron'],
    ]);
    Artisan::call('profielbeheer:import', [
        'path' => $path,
        '--entry' => 'brief',
        '--trial' => '0',
    ]);
    $brief = ProfielbeheerCase::query()->where('slug', 'de-kwast-zonder-bron')->firstOrFail();
    $brief->intake->update(['customer_email' => 'kwast2@example.invalid']);
    expect(app(SendProfielbeheerTemplateMail::class)->handle($brief->fresh(), 'aanbod')['template'])
        ->toBe('mail/aanbod-schilder.txt');

    $lijsten = ProfielbeheerCase::factory()->create([
        'company_name' => 'Schilderijlijsten Jansen',
        'aanvraag' => ['branche' => 'lijstenmaker'],
    ]);
    $lijsten->intake->update(['customer_email' => 'lijsten@example.invalid']);
    expect(app(SendProfielbeheerTemplateMail::class)->handle($lijsten->fresh(), 'start-brief')['template'])
        ->toBe('mail/start-brief.txt');
});

it('zet maandwerk uit handmatige invoer in de schildersmaandmail en laat ontbrekende cijfers weg', function () {
    $case = ProfielbeheerCase::factory()->create([
        'company_name' => 'De Kwast',
        'aanvraag' => ['branche' => 'schilder'],
    ]);
    $case->intake->update(['customer_email' => 'maand@example.invalid']);

    expect(fn () => app(SendProfielbeheerTemplateMail::class)->handle($case->fresh(), 'maandelijks'))
        ->toThrow(InvalidArgumentException::class);
    Mail::assertNothingSent();

    $bestand = schrijfFeitenblad([
        'maand' => '2026-12',
        'werk' => ['4 berichten geplaatst over kozijnen'],
        'cijfers' => [
            'keer_gevonden' => ['waarde' => '12', 'bron' => 'schatting', 'periode' => 'december 2026'],
        ],
    ]);
    expect(Artisan::call('profielbeheer:schilders-maandoverzicht', [
        'code' => $case->code,
        'bestand' => $bestand,
    ]))->toBe(0);

    $result = app(SendProfielbeheerTemplateMail::class)->handle($case->fresh(), 'maandelijks');
    expect($result['template'])->toBe('mail/maandoverzicht-schilder.txt');

    Mail::assertSent(ProfielbeheerAccessMail::class, function (ProfielbeheerAccessMail $mail): bool {
        $plain = $mail->rendered['plain'];

        return str_contains($plain, '4 berichten geplaatst over kozijnen')
            && str_contains($plain, 'niet beschikbaar')
            && ! str_contains($plain, '12')
            && ! str_contains(mb_strtolower($plain), 'review');
    });
});

it('toont alleen Prestaties-cijfers met periode', function () {
    $case = ProfielbeheerCase::factory()->create([
        'company_name' => 'De Kwast',
        'aanvraag' => ['branche' => 'schilder'],
    ]);
    $case->intake->update(['customer_email' => 'cijfers@example.invalid']);
    SchildersMaandoverzicht::store($case, SchildersMaandoverzicht::normalize([
        'maand' => '2026-12',
        'werk' => ['Diensten bijgewerkt'],
        'cijfers' => [
            'keer_gevonden' => ['waarde' => '31', 'bron' => 'Prestaties', 'periode' => '1 t/m 31 december 2026'],
            'keer_gebeld' => ['waarde' => '4', 'bron' => 'Prestaties'],
        ],
    ]));

    app(SendProfielbeheerTemplateMail::class)->handle($case->fresh(), 'maandelijks');

    Mail::assertSent(ProfielbeheerAccessMail::class, function (ProfielbeheerAccessMail $mail): bool {
        $plain = $mail->rendered['plain'];

        return str_contains($plain, 'Diensten bijgewerkt')
            && str_contains($plain, '31 keer gevonden')
            && str_contains($plain, '1 t/m 31 december 2026')
            && ! str_contains($plain, '4 keer gebeld');
    });
});

it('toont de opgeslagen maand november als de schildersmaandmail in december wordt verstuurd', function () {
    Carbon::setTestNow('2026-12-15 10:00:00');

    $case = ProfielbeheerCase::factory()->create([
        'company_name' => 'De Kwast',
        'aanvraag' => ['branche' => 'schilder'],
    ]);
    $case->intake->update(['customer_email' => 'november@example.invalid']);

    $bestand = schrijfFeitenblad([
        'maand' => '2026-11',
        'werk' => ['Berichten geplaatst over kozijnen'],
        'cijfers' => [
            'keer_gevonden' => ['waarde' => '31', 'bron' => 'Prestaties', 'periode' => '1 t/m 30 november 2026'],
        ],
    ]);
    expect(Artisan::call('profielbeheer:schilders-maandoverzicht', [
        'code' => $case->code,
        'bestand' => $bestand,
    ]))->toBe(0);

    app(SendProfielbeheerTemplateMail::class)->handle($case->fresh(), 'maandelijks');

    Mail::assertSent(ProfielbeheerAccessMail::class, function (ProfielbeheerAccessMail $mail): bool {
        $plain = $mail->rendered['plain'];
        $subject = (string) ($mail->rendered['subject'] ?? '');

        return str_contains($subject, 'Dit deed ik in november')
            && ! str_contains($subject, 'december')
            && str_contains($plain, 'Dit deed ik in november voor je profiel')
            && str_contains($plain, 'Zo stond je profiel ervoor in november')
            && ! str_contains($plain, 'december');
    });

    Carbon::setTestNow();
});

it('weigert opslag van het schildersmaandoverzicht zonder geldige YYYY-MM', function () {
    $case = ProfielbeheerCase::factory()->create([
        'company_name' => 'De Kwast',
        'aanvraag' => ['branche' => 'schilder'],
    ]);

    $zonder = schrijfFeitenblad([
        'werk' => ['Berichten geplaatst over kozijnen'],
    ]);
    expect(Artisan::call('profielbeheer:schilders-maandoverzicht', [
        'code' => $case->code,
        'bestand' => $zonder,
    ]))->toBe(1);
    expect(SchildersMaandoverzicht::stored($case->fresh()))->toBeNull();

    $ongeldig = schrijfFeitenblad([
        'maand' => 'november 2026',
        'werk' => ['Berichten geplaatst over kozijnen'],
    ]);
    expect(Artisan::call('profielbeheer:schilders-maandoverzicht', [
        'code' => $case->code,
        'bestand' => $ongeldig,
    ]))->toBe(1);
    expect(SchildersMaandoverzicht::stored($case->fresh()))->toBeNull();

    $dertiende = schrijfFeitenblad([
        'maand' => '2026-13',
        'werk' => ['Berichten geplaatst over kozijnen'],
    ]);
    expect(Artisan::call('profielbeheer:schilders-maandoverzicht', [
        'code' => $case->code,
        'bestand' => $dertiende,
    ]))->toBe(1);
    expect(SchildersMaandoverzicht::stored($case->fresh()))->toBeNull();
    Mail::assertNothingSent();
});

it('weigert de schildersmaandmail als er geen geldige maand is opgeslagen', function () {
    $case = ProfielbeheerCase::factory()->create([
        'company_name' => 'De Kwast',
        'aanvraag' => ['branche' => 'schilder'],
    ]);
    $case->intake->update(['customer_email' => 'geen-maand@example.invalid']);

    SchildersMaandoverzicht::store($case, SchildersMaandoverzicht::normalize([
        'werk' => ['Berichten geplaatst over kozijnen'],
    ]));

    expect(fn () => app(SendProfielbeheerTemplateMail::class)->handle($case->fresh(), 'maandelijks'))
        ->toThrow(InvalidArgumentException::class);
    Mail::assertNothingSent();

    SchildersMaandoverzicht::store($case->fresh(), SchildersMaandoverzicht::normalize([
        'maand' => 'november 2026',
        'werk' => ['Berichten geplaatst over kozijnen'],
    ]));

    expect(fn () => app(SendProfielbeheerTemplateMail::class)->handle($case->fresh(), 'maandelijks'))
        ->toThrow(InvalidArgumentException::class);
    Mail::assertNothingSent();
});
