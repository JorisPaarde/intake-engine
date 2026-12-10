<?php

declare(strict_types=1);

/**
 * Cases for UX round 8 screenshots (geen_profiel consent + video).
 * Run: php scripts/profielbeheer-prepare-r8-screenshots.php
 */

use App\Domains\Profielbeheer\Actions\AcceptProfielbeheerAgreement;
use App\Domains\Profielbeheer\Actions\CreateProfielbeheerPilotCase;
use App\Domains\Profielbeheer\Actions\MarkProfileCreated;
use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Domains\Profielbeheer\Support\AgencyCreateConsent;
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

$needsConsent = $create->handle('de-kwast', $user, 0)['case'];
$fields = is_array($needsConsent->confirmed_fields) ? $needsConsent->confirmed_fields : [];
$fields['_website_confirmed'] = true;
$fields['_no_website_done'] = true;
$fields['_decisions'] = ['company' => 'ok', 'work' => 'ok', 'where_when' => 'ok'];
unset($fields['_manager_confirmed']);
$needsConsent->confirmed_fields = $fields;
$needsConsent->website_url = null;
$needsConsent->access_status = null;
$needsConsent->agency_create_consent_at = null;
$needsConsent->agency_create_consent_text = null;
$needsConsent->save();
app(AcceptProfielbeheerAgreement::class)->handle($needsConsent);
$needsConsent = $needsConsent->fresh();
$needsConsent->profile_presence = ProfilePresence::GeenProfiel;
$needsConsent->agency_create_consent_at = null;
$needsConsent->agency_create_consent_text = null;
$needsConsent->access_status = null;
$needsConsent->save();
$map['consent'] = $needsConsent->code;

$video = $create->handle('de-kwast', $user, 0)['case'];
$fields = is_array($video->confirmed_fields) ? $video->confirmed_fields : [];
$fields['_website_confirmed'] = true;
$fields['_no_website_done'] = true;
$fields['_decisions'] = ['company' => 'ok', 'work' => 'ok', 'where_when' => 'ok'];
$video->confirmed_fields = $fields;
$video->website_url = null;
$video->access_status = null;
$video->save();
app(AcceptProfielbeheerAgreement::class)->handle($video);
$video = $video->fresh();
$video->profile_presence = ProfilePresence::GeenProfiel;
$video->agency_create_consent_at = now();
$video->agency_create_consent_text = AgencyCreateConsent::TEXT;
$video->save();
CaseTasks::ensureCreateProfileTask($video->fresh());
app(MarkProfileCreated::class)->handle($video->fresh());
$map['video'] = $video->fresh()->code;

$path = storage_path('app/profielbeheer-r8-codes.json');
file_put_contents($path, json_encode($map, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
echo "Wrote {$path}\n".json_encode($map, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n";
