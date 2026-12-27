<?php

declare(strict_types=1);

namespace App\Console\Commands\Profielbeheer;

use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Support\SchildersMaandoverzicht;
use App\Domains\Profielbeheer\Support\SchildersProfielbeheer;
use Illuminate\Console\Command;

final class StoreSchildersMaandoverzichtCommand extends Command
{
    protected $signature = 'profielbeheer:schilders-maandoverzicht
                            {code : Case-code}
                            {bestand : JSON met werk en eventueel Prestaties-cijfers}';

    protected $description = 'Legt handmatig het maandwerk en echte Prestaties-cijfers vast voor een schilderscase. Verstuurt geen mail.';

    public function handle(): int
    {
        $case = ProfielbeheerCase::query()->where('code', (string) $this->argument('code'))->first();
        if ($case === null) {
            $this->error('Geen case met deze code.');

            return self::FAILURE;
        }
        if (! SchildersProfielbeheer::matches($case)) {
            $this->error('Alleen voor een schilderscase.');

            return self::FAILURE;
        }

        $path = (string) $this->argument('bestand');
        if (! is_file($path)) {
            $this->error('Bestand niet gevonden.');

            return self::FAILURE;
        }
        $decoded = json_decode((string) file_get_contents($path), true);
        if (! is_array($decoded)) {
            $this->error('Ongeldige JSON.');

            return self::FAILURE;
        }

        $normalized = SchildersMaandoverzicht::normalize($decoded);
        if (! SchildersMaandoverzicht::isValidMonth($normalized['maand'] ?? null)) {
            $this->error('Maand ontbreekt of is geen geldige YYYY-MM. Niets vastgelegd.');

            return self::FAILURE;
        }
        if ($normalized['heeft_werk'] !== true) {
            $this->error('Geen werk bekend. Niets vastgelegd.');

            return self::FAILURE;
        }

        SchildersMaandoverzicht::store($case, $normalized);
        $this->info('Maandoverzicht vastgelegd. Geen mail verstuurd.');

        return self::SUCCESS;
    }
}
