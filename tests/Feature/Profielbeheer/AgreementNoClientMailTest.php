<?php

declare(strict_types=1);

use App\Domains\Intake\Mail\CustomerIntakeLinkMail;
use App\Domains\Profielbeheer\Actions\AcceptProfielbeheerAgreement;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Models\User;
use Database\Seeders\IntakeTemplateSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->seed(IntakeTemplateSeeder::class);
    $this->user = User::factory()->create();
    config(['profielbeheer.pilot_creator_email' => $this->user->email]);
    Mail::fake();
});

test('create-pilot verstuurt geen klantmail', function () {
    Artisan::call('profielbeheer:create-pilot', ['persona' => 'jamie']);

    Mail::assertNothingSent();
    Mail::assertNotSent(CustomerIntakeLinkMail::class);
});

test('akkoord zet accepted_at zonder mail', function () {
    $case = ProfielbeheerCase::factory()->create(['accepted_at' => null]);

    app(AcceptProfielbeheerAgreement::class)->handle($case);

    expect($case->fresh()->accepted_at)->not->toBeNull();
    Mail::assertNothingSent();
});
