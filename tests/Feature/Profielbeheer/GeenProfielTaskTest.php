<?php

declare(strict_types=1);

use App\Domains\Profielbeheer\Actions\AcceptProfielbeheerAgreement;
use App\Domains\Profielbeheer\Actions\MarkProfileCreated;
use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Support\AccessMailGate;
use App\Domains\Profielbeheer\Support\AgencyCreateConsent;
use App\Domains\Profielbeheer\Support\CaseTasks;
use App\Livewire\Customer\ProfielbeheerFlow;
use App\Mail\ProfielbeheerProfileReady;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    config(['profielbeheer.internal_token' => 'test-token-pb']);
});

test('consent creates create_profile task for geen_profiel', function () {
    $case = ProfielbeheerCase::factory()->create([
        'company_name' => 'Schildersbedrijf De Kwast',
        'profile_presence' => ProfilePresence::GeenProfiel,
        'accepted_at' => null,
        'terms_confirmed_at' => null,
        'agency_create_consent_at' => null,
        'confirmed_fields' => [
            'services' => "Binnen\nBuiten",
            'opening_hours' => 'Ma–vr 08:00–17:00',
        ],
    ]);

    app(AcceptProfielbeheerAgreement::class)->handle($case);
    $case->refresh();
    expect(CaseTasks::hasOpen($case, CaseTasks::TYPE_CREATE_PROFILE))->toBeFalse();

    $case->agency_create_consent_at = now();
    $case->agency_create_consent_text = AgencyCreateConsent::TEXT;
    $case->save();
    CaseTasks::ensureCreateProfileTask($case->fresh());
    $case->refresh();

    expect(CaseTasks::hasOpen($case, CaseTasks::TYPE_CREATE_PROFILE))->toBeTrue()
        ->and(CaseTasks::open($case)[0]['label'] ?? null)->toBe('Google-profiel aanmaken voor Schildersbedrijf De Kwast en eigendom overdragen aan de klant')
        ->and(CaseTasks::open($case)[0]['data']['services'] ?? null)->toContain('Binnen')
        ->and(CaseTasks::open($case)[0]['data']['agency_create_consent_version'] ?? null)->toBe(AgencyCreateConsent::VERSION);

    $this->withToken('test-token-pb')
        ->getJson('/internal/profielbeheer/tasks')
        ->assertOk()
        ->assertJsonPath('open_tasks.0.type', 'create_profile')
        ->assertJsonPath('open_tasks.0.code', $case->code)
        ->assertJsonPath('open_tasks.0.agency_create_consent_text', AgencyCreateConsent::TEXT);

    $this->withToken('test-token-pb')
        ->getJson('/internal/profielbeheer/dagbord')
        ->assertOk()
        ->assertJsonPath('open_tasks.0.type', 'create_profile');
});

test('geen reminders before profile-created; profile-created sends follow-up mail once', function () {
    Mail::fake();

    $case = ProfielbeheerCase::factory()->create([
        'profile_presence' => ProfilePresence::GeenProfiel,
        'company_name' => 'Schildersbedrijf De Kwast',
        'agency_create_consent_at' => null,
    ]);
    $case->intake->update(['customer_email' => 'mark@example.test', 'customer_name' => 'Mark de Kwast']);

    app(AcceptProfielbeheerAgreement::class)->handle($case);
    $case->refresh();
    expect(AccessMailGate::shouldSendDay0($case))->toBeFalse();

    $case->agency_create_consent_at = now();
    $case->agency_create_consent_text = AgencyCreateConsent::TEXT;
    $case->save();
    CaseTasks::ensureCreateProfileTask($case->fresh());
    $case->refresh();

    expect(AccessMailGate::shouldSendDay0($case))->toBeTrue()
        ->and(AccessMailGate::shouldSendReminder($case))->toBeFalse()
        ->and(AccessMailGate::templateRelativePath($case, 'day0'))->toBe('mail/toegang-geen-profiel.txt')
        ->and(AccessMailGate::templateRelativePath($case, 'day2'))->toBeNull();

    $first = app(MarkProfileCreated::class)->handle($case);
    expect($first['already_done'])->toBeFalse()
        ->and($first['mail_sent'])->toBeTrue();

    Mail::assertSent(ProfielbeheerProfileReady::class, function (ProfielbeheerProfileReady $mail): bool {
        return $mail->hasTo('mark@example.test');
    });

    $case->refresh();
    expect(CaseTasks::isProfileCreated($case))->toBeTrue()
        ->and(CaseTasks::hasOpen($case, CaseTasks::TYPE_CREATE_PROFILE))->toBeFalse()
        ->and(AccessMailGate::shouldSendReminder($case))->toBeTrue()
        ->and(AccessMailGate::templateRelativePath($case, 'day2'))->toBe('reminders/toegang-geen-profiel-dag2.txt');

    Mail::fake();
    $second = app(MarkProfileCreated::class)->handle($case->fresh());
    expect($second['already_done'])->toBeTrue()
        ->and($second['mail_sent'])->toBeFalse();
    Mail::assertNothingSent();

    $this->withToken('test-token-pb')
        ->postJson('/internal/profielbeheer/cases/'.$case->code.'/profile-created')
        ->assertOk()
        ->assertJsonPath('already_done', true);
});

test('geen_profiel access screen shows idle copy without customer actions', function () {
    $case = ProfielbeheerCase::factory()->create([
        'profile_presence' => ProfilePresence::GeenProfiel,
        'terms_confirmed_at' => now(),
        'accepted_at' => now(),
        'agency_create_consent_at' => now(),
        'agency_create_consent_text' => AgencyCreateConsent::TEXT,
    ]);

    Livewire::withQueryParams(['stap' => 'toegang'])
        ->test(ProfielbeheerFlow::class, ['code' => $case->code])
        ->assertSet('screen', 'access')
        ->assertSee('Ik maak je Google-profiel voor je aan. Jij wordt eigenaar. Ik blijf beheerder, zodat ik het bij kan houden.')
        ->assertSee('uitnodiging van Google om eigenaar te worden')
        ->assertSee('video of een code per post')
        ->assertDontSee('voeg jou toe als beheerder')
        ->assertDontSee('Ja, maak mijn Google-profiel aan');
});

test('onbekend skips access mails', function () {
    $case = ProfielbeheerCase::factory()->create([
        'profile_presence' => ProfilePresence::Onbekend,
    ]);

    expect(AccessMailGate::shouldSend($case))->toBeFalse()
        ->and(AccessMailGate::templateRelativePath($case, 'day0'))->toBeNull();
});
