<?php

declare(strict_types=1);

/**
 * Bereidt Profielbeheer-cases voor screenshots (lokaal sqlite).
 * Run: php artisan tinker --execute="require 'scripts/profielbeheer-prepare-screenshots.php';"
 * of: php scripts/profielbeheer-prepare-screenshots.php (bootstrapt zelf).
 */

use App\Domains\Profielbeheer\Actions\AcceptProfielbeheerAgreement;
use App\Domains\Profielbeheer\Actions\CreateProfielbeheerPilotCase;
use App\Domains\Profielbeheer\Actions\ImportFactSheet;
use App\Domains\Profielbeheer\Actions\OverrideProfilePresence;
use App\Domains\Profielbeheer\Enums\AccessType;
use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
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

$jamie = $create->handle('jamie', $user)['case'];
$map['website'] = $jamie->code;

$review = $create->handle('jamie', $user)['case'];
$fields = is_array($review->confirmed_fields) ? $review->confirmed_fields : [];
$fields['_website_confirmed'] = true;
$fields['_no_website_done'] = true;
$review->confirmed_fields = $fields;
$review->save();
$map['review'] = $review->code;

$agreementTrial = $create->handle('jamie', $user, 2)['case'];
$fields = is_array($agreementTrial->confirmed_fields) ? $agreementTrial->confirmed_fields : [];
$fields['_website_confirmed'] = true;
$fields['_no_website_done'] = true;
$fields['_decisions'] = ['company' => 'ok', 'work' => 'ok', 'where_when' => 'ok'];
$agreementTrial->confirmed_fields = $fields;
$agreementTrial->save();
$map['agreement_trial'] = $agreementTrial->code;

$agreementNoTrial = $create->handle('de-kwast', $user, 0)['case'];
$fields = is_array($agreementNoTrial->confirmed_fields) ? $agreementNoTrial->confirmed_fields : [];
$fields['_website_confirmed'] = true;
$fields['_no_website_done'] = true;
$fields['_decisions'] = ['company' => 'ok', 'work' => 'ok', 'where_when' => 'ok'];
$agreementNoTrial->confirmed_fields = $fields;
$agreementNoTrial->website_url = null;
$agreementNoTrial->save();
$map['agreement_no_trial'] = $agreementNoTrial->code;

$done = $create->handle('jamie', $user, 2)['case'];
$fields = is_array($done->confirmed_fields) ? $done->confirmed_fields : [];
$fields['_website_confirmed'] = true;
$fields['_no_website_done'] = true;
$fields['_decisions'] = ['company' => 'ok', 'work' => 'ok', 'where_when' => 'ok'];
$done->confirmed_fields = $fields;
$done->save();
app(AcceptProfielbeheerAgreement::class)->handle($done);
$map['done'] = $done->code;
$map['access_heeft_profiel'] = $done->code;

$accessClaim = $create->handle('jamie', $user, 2)['case'];
$fields = is_array($accessClaim->confirmed_fields) ? $accessClaim->confirmed_fields : [];
$fields['_website_confirmed'] = true;
$fields['_no_website_done'] = true;
$fields['_decisions'] = ['company' => 'ok', 'work' => 'ok', 'where_when' => 'ok'];
$accessClaim->confirmed_fields = $fields;
$accessClaim->save();
app(AcceptProfielbeheerAgreement::class)->handle($accessClaim);
app(OverrideProfilePresence::class)->handle($accessClaim, ProfilePresence::NietGeclaimd);
$map['access_niet_geclaimd'] = $accessClaim->fresh()->code;

$accessNone = $create->handle('de-kwast', $user, 0)['case'];
$fields = is_array($accessNone->confirmed_fields) ? $accessNone->confirmed_fields : [];
$fields['_website_confirmed'] = true;
$fields['_no_website_done'] = true;
$fields['_decisions'] = ['company' => 'ok', 'work' => 'ok', 'where_when' => 'ok'];
$accessNone->confirmed_fields = $fields;
$accessNone->website_url = null;
$accessNone->save();
app(AcceptProfielbeheerAgreement::class)->handle($accessNone);
$map['access_geen_profiel'] = $accessNone->code;

$photos = $create->handle('jamie', $user, 2)['case'];
$fields = is_array($photos->confirmed_fields) ? $photos->confirmed_fields : [];
$fields['_website_confirmed'] = true;
$fields['_no_website_done'] = true;
$fields['_decisions'] = ['company' => 'ok', 'work' => 'ok', 'where_when' => 'ok'];
$photos->confirmed_fields = $fields;
$photos->save();
app(AcceptProfielbeheerAgreement::class)->handle($photos);
$photos->setAccessReceived(AccessType::GoogleBusinessProfile, true);
$photos->save();
$map['photos'] = $photos->code;

$noWebsite = $create->handle('de-kwast', $user, 0)['case'];
$fields = is_array($noWebsite->confirmed_fields) ? $noWebsite->confirmed_fields : [];
$fields['_website_confirmed'] = true;
$noWebsite->confirmed_fields = $fields;
$noWebsite->website_url = null;
$noWebsite->save();
$map['no_website'] = $noWebsite->code;

$sheetPath = base_path('tests/fixtures/profielbeheer/feitenbladen/01-mc-van-galen-heemstede.json');
$sheet = json_decode((string) file_get_contents($sheetPath), true, 512, JSON_THROW_ON_ERROR);
$imported = app(ImportFactSheet::class)->handle($sheet, [
    'entry' => 'brief',
    'aanvraag_naam' => 'Mark van Galen',
    'aanvraag_telefoon' => '06 38113397',
    'aanvraag_keuze' => 'kennismaken',
    'aanvraag_at' => '2026-12-01T10:00:00+01:00',
], $user);
/** @var ProfielbeheerCase $mc */
$mc = $imported['case'];
$map['mc_no_website'] = $mc->code;

$sheetTerms = $sheet;
$sheetTerms['slug'] = '01-mc-van-galen-heemstede-terms';
$sheetTerms['maps']['place_id'] = 'ChIJZ99AbMzoxUcRR5RVjRRKkdk-terms';
$importedTerms = app(ImportFactSheet::class)->handle($sheetTerms, [
    'entry' => 'brief',
    'aanvraag_naam' => 'Mark van Galen',
    'aanvraag_telefoon' => '06 38113397',
    'aanvraag_keuze' => 'kennismaken',
    'aanvraag_at' => '2026-12-01T10:00:00+01:00',
], $user);
/** @var ProfielbeheerCase $mcTerms */
$mcTerms = $importedTerms['case'];
$fields = is_array($mcTerms->confirmed_fields) ? $mcTerms->confirmed_fields : [];
$fields['_website_confirmed'] = true;
$fields['_no_website_done'] = true;
$fields['_decisions'] = ['company' => 'ok', 'work' => 'ok', 'where_when' => 'ok'];
$mcTerms->confirmed_fields = $fields;
$mcTerms->save();
$map['agreement_terms_only'] = $mcTerms->code;

$path = storage_path('app/profielbeheer-screenshot-codes.json');
file_put_contents($path, json_encode($map, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
echo $path.PHP_EOL;
echo json_encode($map, JSON_UNESCAPED_SLASHES).PHP_EOL;
