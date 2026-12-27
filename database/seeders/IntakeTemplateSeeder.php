<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domains\Intake\Services\PublishIntakeTemplateFromConfig;
use Illuminate\Database\Seeder;

class IntakeTemplateSeeder extends Seeder
{
    public const PROFIELBEHEER_TEMPLATE_PATH = 'data/templates/profielbeheer/v1.php';

    public const SCHILDERS_TEMPLATE_PATH = 'data/templates/schilders/v1.php';

    /**
     * Alle schilders-versies; de nieuwste gepubliceerde versie wordt voor nieuwe opnames gepind
     * (gepubliceerde versies zijn immutabel, ADR-0001).
     */
    public const ALL_SCHILDERS_TEMPLATE_PATHS = [
        'data/templates/schilders/v1.php',
        'data/templates/schilders/v2.php',
    ];

    public const ALL_AIRCO_TEMPLATE_PATHS = [
        'data/templates/airco/v1.php',
        'data/templates/airco/v2.php',
        'data/templates/airco/v3.php',
        'data/templates/airco/v4.php',
        'data/templates/airco/v5.php',
        'data/templates/airco/v6.php',
        'data/templates/airco/v7.php',
        'data/templates/airco/v8.php',
        'data/templates/airco/v9.php',
        'data/templates/airco/v10.php',
        'data/templates/airco/v11.php',
        'data/templates/airco/v12.php',
        'data/templates/airco/v13.php',
        'data/templates/airco/v14.php',
        'data/templates/airco/v15.php',
        'data/templates/airco/v16.php',
        'data/templates/airco/v17.php',
        'data/templates/airco/v18.php',
        'data/templates/airco/v19.php',
        'data/templates/airco/v20.php',
        'data/templates/airco/v21.php',
        'data/templates/airco/v22.php',
        'data/templates/airco/v23.php',
        'data/templates/airco/v24.php',
        'data/templates/airco/v25.php',
        'data/templates/airco/v26.php',
        'data/templates/airco/v27.php',
        'data/templates/airco/v28.php',
        'data/templates/airco/v29.php',
        'data/templates/airco/v30.php',
        'data/templates/airco/v31.php',
        'data/templates/airco/v32.php',
        'data/templates/airco/v33.php',
        'data/templates/airco/v34.php',
        'data/templates/airco/v35.php',
    ];

    public const LATEST_AIRCO_TEMPLATE_PATH = 'data/templates/airco/v35.php';

    public function run(): void
    {
        $publisher = app(PublishIntakeTemplateFromConfig::class);

        foreach ($this->aircoTemplatePaths() as $relativePath) {
            /** @var array<string, mixed> $config */
            $config = require database_path($relativePath);
            $publisher->handle($config);
        }

        /** @var array<string, mixed> $profielbeheer */
        $profielbeheer = require database_path(self::PROFIELBEHEER_TEMPLATE_PATH);
        $publisher->handle($profielbeheer);

        foreach (self::ALL_SCHILDERS_TEMPLATE_PATHS as $relativePath) {
            /** @var array<string, mixed> $schilders */
            $schilders = require database_path($relativePath);
            $publisher->handle($schilders);
        }
    }

    /**
     * @return non-empty-list<string>
     */
    private function aircoTemplatePaths(): array
    {
        // Tests kunnen een oudere versie als “latest” pinnen (regressie op die flow, BL-172).
        $pinned = app()->environment('production') ? null : config('intake.seed_latest_airco_template_version');
        $pinnedPath = is_int($pinned) ? 'data/templates/airco/v'.$pinned.'.php' : null;

        if (config('intake.seed_latest_template_only')) {
            return [$pinnedPath ?? self::LATEST_AIRCO_TEMPLATE_PATH];
        }

        if ($pinnedPath === null) {
            return self::ALL_AIRCO_TEMPLATE_PATHS;
        }

        $paths = [];
        foreach (self::ALL_AIRCO_TEMPLATE_PATHS as $path) {
            $paths[] = $path;
            if ($path === $pinnedPath) {
                break;
            }
        }

        return $paths;
    }
}
