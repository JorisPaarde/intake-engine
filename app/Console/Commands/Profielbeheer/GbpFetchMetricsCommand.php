<?php

declare(strict_types=1);

namespace App\Console\Commands\Profielbeheer;

use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Services\Gbp\MonthlyGbpMetricsResolver;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

final class GbpFetchMetricsCommand extends Command
{
    protected $signature = 'profielbeheer:gbp-fetch-metrics
                            {code : Case-code}
                            {--month= : JJJJ-MM (default: vorige kalendermaand)}';

    protected $description = 'Haal GBP Performance-maandtotalen op voor een case (dry-run naar console + cache).';

    public function handle(MonthlyGbpMetricsResolver $resolver): int
    {
        $case = ProfielbeheerCase::query()->where('code', (string) $this->argument('code'))->first();
        if ($case === null) {
            $this->error('Onbekende code.');

            return self::FAILURE;
        }

        $monthOpt = trim((string) $this->option('month'));
        if ($monthOpt !== '') {
            if (preg_match('/^\d{4}-\d{2}$/', $monthOpt) !== 1) {
                $this->error('Ongeldige --month (verwacht JJJJ-MM).');

                return self::FAILURE;
            }
            $month = Carbon::parse($monthOpt.'-01')->startOfMonth();
        } else {
            $month = now()->subMonthNoOverflow()->startOfMonth();
        }

        $metrics = $resolver->resolve($case, $month);
        if ($metrics === null) {
            $this->warn('Geen cijfers (OAuth/location/API). Maandrapport valt terug zonder kapotte nullen.');

            return self::SUCCESS;
        }

        $this->info('Maand '.$metrics->monthKey);
        $this->line('Belklikken: '.$metrics->callClicks);
        $this->line('Routeverzoeken: '.$metrics->directionRequests);
        $this->line('Websitekliks: '.$metrics->websiteClicks);
        if ($metrics->previousMonth !== null) {
            $p = $metrics->previousMonth;
            $this->line('Vorige ('.$p->monthKey.'): bel '.$p->callClicks.', route '.$p->directionRequests.', web '.$p->websiteClicks);
        }

        return self::SUCCESS;
    }
}
