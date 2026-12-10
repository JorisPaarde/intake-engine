<?php

declare(strict_types=1);

use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Support\AgencyCreateConsent;
use App\Mail\ProfielbeheerAccessMail;
use App\Mail\ProfielbeheerProfileReady;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;

test('profielbeheer:send-mail day0 sends access mail for geen_profiel after consent', function () {
    Mail::fake();

    $case = ProfielbeheerCase::factory()->create([
        'profile_presence' => ProfilePresence::GeenProfiel,
        'agency_create_consent_at' => now(),
        'agency_create_consent_text' => AgencyCreateConsent::TEXT,
        'terms_confirmed_at' => now(),
        'accepted_at' => now(),
    ]);
    $case->intake->update([
        'customer_email' => 'info@jpwebcreation.nl',
        'customer_name' => 'Joris',
    ]);

    expect(Artisan::call('profielbeheer:send-mail', [
        'code' => $case->code,
        'mail' => 'day0',
    ]))->toBe(0);

    Mail::assertSent(ProfielbeheerAccessMail::class, function (ProfielbeheerAccessMail $mail) use ($case): bool {
        return $mail->hasTo('info@jpwebcreation.nl')
            && $mail->case->is($case);
    });
});

test('profielbeheer:send-mail profile-ready sends klaar-mail', function () {
    Mail::fake();

    $case = ProfielbeheerCase::factory()->create([
        'profile_presence' => ProfilePresence::GeenProfiel,
        'agency_create_consent_at' => now(),
    ]);
    $case->intake->update(['customer_email' => 'info@jpwebcreation.nl']);

    expect(Artisan::call('profielbeheer:send-mail', [
        'code' => $case->code,
        'mail' => 'profile-ready',
    ]))->toBe(0);

    Mail::assertSent(ProfielbeheerProfileReady::class);
});

test('profielbeheer:send-mail day0 fails for onbekend (geen access-mail)', function () {
    Mail::fake();

    $case = ProfielbeheerCase::factory()->create([
        'profile_presence' => ProfilePresence::Onbekend,
    ]);
    $case->intake->update(['customer_email' => 'info@jpwebcreation.nl']);

    expect(Artisan::call('profielbeheer:send-mail', [
        'code' => $case->code,
        'mail' => 'day0',
    ]))->toBe(1);

    Mail::assertNothingSent();
});
