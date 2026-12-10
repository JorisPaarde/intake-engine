<?php

declare(strict_types=1);

use App\Domains\Profielbeheer\Enums\EntryChannel;
use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Models\User;
use Database\Seeders\IntakeTemplateSeeder;
use Illuminate\Support\Facades\Artisan;

beforeEach(function () {
    $this->seed(IntakeTemplateSeeder::class);
    $this->user = User::factory()->create([
        'email' => 'installateur@example.com',
    ]);
    config(['profielbeheer.pilot_creator_email' => $this->user->email]);
});

test('create-pilot joris-e2e is brief + onbekend + info@ without prior state', function () {
    expect(Artisan::call('profielbeheer:create-pilot', [
        'persona' => 'joris-e2e',
        '--trial' => '0',
    ]))->toBe(0);

    $case = ProfielbeheerCase::query()->latest('id')->first();
    expect($case)->not->toBeNull()
        ->and($case->entry)->toBe(EntryChannel::Brief)
        ->and($case->profile_presence)->toBe(ProfilePresence::Onbekend)
        ->and($case->company_name)->toBe('Schildersbedrijf Test Joris')
        ->and($case->terms_confirmed_at)->toBeNull()
        ->and($case->accepted_at)->toBeNull()
        ->and($case->agency_create_consent_at)->toBeNull()
        ->and($case->trialMonths())->toBe(0);

    $case->loadMissing('intake');
    expect($case->intake?->customer_email)->toBe('info@jpwebcreation.nl')
        ->and($case->intake?->customer_name)->toBe('Joris');
});
