<?php

declare(strict_types=1);

namespace App\Console\Commands\Profielbeheer;

use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Support\ProfielbeheerStatusPayload;
use Illuminate\Console\Command;

final class StatusCommand extends Command
{
    protected $signature = 'profielbeheer:status {code}';

    protected $description = 'JSON-status voor bot/poll (akkoord, toegang, profieltak).';

    public function handle(ProfielbeheerStatusPayload $payload): int
    {
        $case = ProfielbeheerCase::query()->where('code', (string) $this->argument('code'))->first();
        if ($case === null) {
            $this->error('Onbekende code.');

            return self::FAILURE;
        }

        $this->line(json_encode($payload->forCase($case), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return self::SUCCESS;
    }
}
