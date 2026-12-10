<?php

declare(strict_types=1);

use App\Domains\Profielbeheer\Enums\AcceptedVia;
use App\Domains\Profielbeheer\Enums\EntryChannel;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Models\User;
use Database\Seeders\IntakeTemplateSeeder;
use Illuminate\Support\Facades\Artisan;

beforeEach(function () {
    $this->seed(IntakeTemplateSeeder::class);
    $this->user = User::factory()->create();
});

test('seed-staging-pilots maakt jamie de-kwast en mc van galen', function () {
    expect(Artisan::call('profielbeheer:seed-staging-pilots', ['--as' => $this->user->email]))->toBe(0);

    $jamie = ProfielbeheerCase::query()->where('entry', EntryChannel::Mail)->where('trial_months', 2)->latest('id')->first();
    $kwast = ProfielbeheerCase::query()->where('company_name', 'like', '%Kwast%')->latest('id')->first();
    $mc = ProfielbeheerCase::query()->where('slug', '01-mc-van-galen-heemstede')->first();

    expect($jamie)->not->toBeNull()
        ->and($kwast)->not->toBeNull()
        ->and($mc)->not->toBeNull()
        ->and($mc->accepted_via)->toBe(AcceptedVia::Aanvraag)
        ->and($mc->entry)->toBe(EntryChannel::Brief)
        ->and($mc->trialMonths())->toBe(0);
});
