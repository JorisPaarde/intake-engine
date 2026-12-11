<?php

declare(strict_types=1);

namespace App\Console\Commands\Profielbeheer;

use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Support\GbpLocationId;
use Illuminate\Console\Command;

final class GbpSetLocationCommand extends Command
{
    protected $signature = 'profielbeheer:gbp-set-location
                            {code : Case-code}
                            {location : locations/{id} of kale locationId}
                            {--clear : Wis de location-koppeling}';

    protected $description = 'Koppel een Profielbeheer-case aan een Google Bedrijfsprofiel-location.';

    public function handle(): int
    {
        $case = ProfielbeheerCase::query()->where('code', (string) $this->argument('code'))->first();
        if ($case === null) {
            $this->error('Onbekende code.');

            return self::FAILURE;
        }

        if ((bool) $this->option('clear')) {
            $case->gbp_location_id = null;
            $case->gbp_performance_cache = null;
            $case->gbp_performance_fetched_at = null;
            $case->save();
            $this->info('Location-koppeling gewist voor '.$case->code);

            return self::SUCCESS;
        }

        $id = GbpLocationId::normalize((string) $this->argument('location'));
        if ($id === null) {
            $this->error('Ongeldige location. Gebruik locations/{id} of alleen het id.');

            return self::FAILURE;
        }

        $case->gbp_location_id = $id;
        $case->gbp_performance_cache = null;
        $case->gbp_performance_fetched_at = null;
        $case->save();

        $this->info('Case '.$case->code.' → locations/'.$id);

        return self::SUCCESS;
    }
}
