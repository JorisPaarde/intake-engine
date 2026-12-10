<?php

declare(strict_types=1);

/**
 * Cases for UX round 6 screenshots (local sqlite).
 * Run: php scripts/profielbeheer-prepare-r6-screenshots.php
 */

use App\Domains\Profielbeheer\Actions\AcceptProfielbeheerAgreement;
use App\Domains\Profielbeheer\Actions\CreateProfielbeheerPilotCase;
use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Domains\Profielbeheer\Support\CaseTasks;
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

$access = $create->handle('jamie', $user, 2)['case'];
$fields = is_array($access->confirmed_fields) ? $access->confirmed_fields : [];
$fields['_website_confirmed'] = true;
$fields['_no_website_done'] = true;
$fields['_decisions'] = ['company' => 'ok', 'work' => 'ok', 'where_when' => 'ok'];
unset($fields['_manager_confirmed']);
$access->confirmed_fields = $fields;
$access->access_status = null;
$access->save();
app(AcceptProfielbeheerAgreement::class)->handle($access);
$access = $access->fresh();
$access->access_status = [
    'gbp' => [
        'received' => false,
        'requested_at' => now()->subHour()->toIso8601String(),
        'label' => 'Nog niet binnen',
    ],
];
$access->profile_presence = ProfilePresence::HeeftProfiel;
$access->is_claimed = true;
$fields = is_array($access->confirmed_fields) ? $access->confirmed_fields : [];
$fields['_steps_seen'] = ['access' => now()->subHour()->toIso8601String()];
$fields['_steps_tick'] = ['access' => now()->subMinutes(11)->toIso8601String()];
$access->confirmed_fields = $fields;
$access->save();
$map['access_heeft_profiel'] = $access->code;

$onbekend = $create->handle('jamie', $user, 0)['case'];
$fields = is_array($onbekend->confirmed_fields) ? $onbekend->confirmed_fields : [];
$fields['_website_confirmed'] = true;
$fields['_no_website_done'] = true;
$fields['_decisions'] = ['company' => 'ok', 'work' => 'ok', 'where_when' => 'ok'];
unset($fields['_manager_confirmed']);
$onbekend->confirmed_fields = $fields;
$onbekend->profile_presence = ProfilePresence::Onbekend;
$onbekend->access_status = null;
$onbekend->save();
CaseTasks::ensureRouteUnknownTask($onbekend);
app(AcceptProfielbeheerAgreement::class)->handle($onbekend);
$onbekend = $onbekend->fresh();
// Jamie-persona seeds access_status; strip so onbekend stays on done/access.
$onbekend->access_status = null;
$onbekend->profile_presence = ProfilePresence::Onbekend;
$onbekend->save();
$map['onbekend_done'] = $onbekend->code;
$map['access_onbekend'] = $onbekend->code;

$path = storage_path('app/profielbeheer-r6-codes.json');
file_put_contents($path, json_encode($map, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
echo "Wrote {$path}\n".json_encode($map, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n";
