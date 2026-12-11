<?php

declare(strict_types=1);

/**
 * Case for BL-186 «Samen regelen» screenshots (heeft_profiel, GBP nog niet binnen).
 * Run: php scripts/profielbeheer-prepare-samen-regelen-screenshots.php
 */

use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use Database\Seeders\IntakeTemplateSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

Artisan::call('migrate:fresh', ['--force' => true]);
app(IntakeTemplateSeeder::class)->run();

$case = ProfielbeheerCase::factory()->create([
    'company_name' => 'Schildersbedrijf De Kwast',
    'profile_presence' => ProfilePresence::HeeftProfiel,
    'is_claimed' => true,
    'website_url' => 'https://schildersbedrijf-de-kwast.example',
    'terms_confirmed_at' => now(),
    'accepted_at' => now(),
    'access_route' => 'invite_manager',
    'access_status' => [
        'gbp' => [
            'received' => false,
            'requested_at' => now()->toIso8601String(),
        ],
    ],
    'confirmed_fields' => [
        '_website_confirmed' => true,
        '_no_website_done' => true,
        '_decisions' => ['company' => 'ok', 'work' => 'ok', 'where_when' => 'ok'],
    ],
]);
$case->intake->update([
    'customer_name' => 'Mark',
    'customer_phone' => '0612345678',
]);

$map = [
    'toegang' => $case->code,
    'url' => '/profielbeheer/'.$case->code.'?stap=toegang',
];

$path = storage_path('app/profielbeheer-samen-regelen-codes.json');
file_put_contents($path, json_encode($map, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
echo "Wrote {$path}\n".json_encode($map, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n";
