<?php

declare(strict_types=1);

/**
 * Cases for UX round 7 screenshots (local sqlite).
 * Run: php scripts/profielbeheer-prepare-r7-screenshots.php
 */

use App\Domains\Profielbeheer\Actions\AcceptProfielbeheerAgreement;
use App\Domains\Profielbeheer\Actions\CreateProfielbeheerPilotCase;
use App\Domains\Profielbeheer\Actions\OverrideProfilePresence;
use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Models\User;
use Database\Seeders\IntakeTemplateSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

Artisan::call('migrate:fresh', ['--force' => true]);
app(IntakeTemplateSeeder::class)->run();

$user = User::factory()->create([
    'email' => 'installateur@example.com',
]);
config(['profielbeheer.pilot_creator_email' => $user->email]);

$create = app(CreateProfielbeheerPilotCase::class);
$map = [];

$review = $create->handle('jamie', $user)['case'];
$fields = is_array($review->confirmed_fields) ? $review->confirmed_fields : [];
$fields['_website_confirmed'] = true;
$fields['_no_website_done'] = true;
$fields['company_name'] = $fields['company_name'] ?? $review->company_name;
$fields['address'] = $fields['address'] ?? 'Voorbeeldstraat 1, 1234 AB Amsterdam';
$fields['phone'] = $fields['phone'] ?? '06 12345678';
$fields['website'] = $fields['website'] ?? $review->website_url;
$review->confirmed_fields = $fields;
$review->save();
$map['review'] = $review->code;

$accessHeeft = $create->handle('jamie', $user, 2)['case'];
$fields = is_array($accessHeeft->confirmed_fields) ? $accessHeeft->confirmed_fields : [];
$fields['_website_confirmed'] = true;
$fields['_no_website_done'] = true;
$fields['_decisions'] = ['company' => 'ok', 'work' => 'ok', 'where_when' => 'ok'];
unset($fields['_manager_confirmed']);
$accessHeeft->confirmed_fields = $fields;
$accessHeeft->access_status = null;
$accessHeeft->save();
app(AcceptProfielbeheerAgreement::class)->handle($accessHeeft);
$accessHeeft = $accessHeeft->fresh();
$accessHeeft->access_status = [
    'gbp' => [
        'received' => false,
        'requested_at' => now()->subHour()->toIso8601String(),
        'label' => 'Nog niet binnen',
    ],
];
$accessHeeft->profile_presence = ProfilePresence::HeeftProfiel;
$accessHeeft->is_claimed = true;
$fields = is_array($accessHeeft->confirmed_fields) ? $accessHeeft->confirmed_fields : [];
$fields['_steps_seen'] = ['access' => now()->subHour()->toIso8601String()];
$fields['_steps_tick'] = ['access' => now()->subMinutes(11)->toIso8601String()];
$accessHeeft->confirmed_fields = $fields;
$accessHeeft->save();
$map['access_heeft_profiel'] = $accessHeeft->code;

$accessNiet = $create->handle('jamie', $user, 2)['case'];
$fields = is_array($accessNiet->confirmed_fields) ? $accessNiet->confirmed_fields : [];
$fields['_website_confirmed'] = true;
$fields['_no_website_done'] = true;
$fields['_decisions'] = ['company' => 'ok', 'work' => 'ok', 'where_when' => 'ok'];
unset($fields['_manager_confirmed']);
$accessNiet->confirmed_fields = $fields;
$accessNiet->access_status = null;
$accessNiet->save();
app(AcceptProfielbeheerAgreement::class)->handle($accessNiet);
app(OverrideProfilePresence::class)->handle($accessNiet, ProfilePresence::NietGeclaimd);
$accessNiet = $accessNiet->fresh();
$accessNiet->access_status = [
    'gbp' => [
        'received' => false,
        'requested_at' => now()->subHour()->toIso8601String(),
        'label' => 'Nog niet binnen',
    ],
];
$fields = is_array($accessNiet->confirmed_fields) ? $accessNiet->confirmed_fields : [];
$fields['_steps_seen'] = ['access' => now()->subHour()->toIso8601String()];
$fields['_steps_tick'] = ['access' => now()->subMinutes(11)->toIso8601String()];
$accessNiet->confirmed_fields = $fields;
$accessNiet->save();
$map['access_niet_geclaimd'] = $accessNiet->code;

$accessGeen = $create->handle('de-kwast', $user, 0)['case'];
$fields = is_array($accessGeen->confirmed_fields) ? $accessGeen->confirmed_fields : [];
$fields['_website_confirmed'] = true;
$fields['_no_website_done'] = true;
$fields['_decisions'] = ['company' => 'ok', 'work' => 'ok', 'where_when' => 'ok'];
unset($fields['_manager_confirmed']);
$accessGeen->confirmed_fields = $fields;
$accessGeen->website_url = null;
$accessGeen->access_status = null;
$accessGeen->save();
app(AcceptProfielbeheerAgreement::class)->handle($accessGeen);
$accessGeen = $accessGeen->fresh();
$accessGeen->profile_presence = ProfilePresence::GeenProfiel;
$fields = is_array($accessGeen->confirmed_fields) ? $accessGeen->confirmed_fields : [];
$fields['_steps_seen'] = ['access' => now()->subHour()->toIso8601String()];
$accessGeen->confirmed_fields = $fields;
$accessGeen->save();
$map['access_geen_profiel'] = $accessGeen->code;

$path = storage_path('app/profielbeheer-r7-codes.json');
file_put_contents($path, json_encode($map, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
echo "Wrote {$path}\n".json_encode($map, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n";
