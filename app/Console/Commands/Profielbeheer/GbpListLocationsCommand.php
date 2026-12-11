<?php

declare(strict_types=1);

namespace App\Console\Commands\Profielbeheer;

use App\Domains\Profielbeheer\Services\Gbp\GbpLocationDirectory;
use App\Domains\Profielbeheer\Services\Gbp\GbpOAuthService;
use Illuminate\Console\Command;

final class GbpListLocationsCommand extends Command
{
    protected $signature = 'profielbeheer:gbp-list-locations';

    protected $description = 'Toon Google Bedrijfsprofiel-locations van het gekoppelde agency-account.';

    public function handle(GbpOAuthService $oauth, GbpLocationDirectory $directory): int
    {
        if (! $oauth->isConfigured()) {
            $this->error('GBP OAuth is niet geconfigureerd.');

            return self::FAILURE;
        }
        if (! $oauth->isConnected()) {
            $this->error('Nog niet gekoppeld. Open /dev/gbp-oauth of koppel via OAuth.');

            return self::FAILURE;
        }

        $rows = $directory->listLocations();
        if ($rows === []) {
            $this->warn('Geen locations gevonden (of API-fout — zie log).');

            return self::SUCCESS;
        }

        $this->table(
            ['location_id', 'title', 'address'],
            array_map(static fn (array $r): array => [
                $r['location_id'],
                $r['title'],
                $r['address'] ?? '',
            ], $rows),
        );

        return self::SUCCESS;
    }
}
