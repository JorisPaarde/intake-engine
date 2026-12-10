<?php

declare(strict_types=1);

namespace App\Console\Commands\Profielbeheer;

use App\Domains\Profielbeheer\Actions\ImportFactSheet;
use App\Models\User;
use Illuminate\Console\Command;
use InvalidArgumentException;
use Throwable;

final class ImportCommand extends Command
{
    protected $signature = 'profielbeheer:import
                            {path : Pad naar feitenblad.json}
                            {--entry=brief : brief|mail}
                            {--aanvraag-naam=}
                            {--aanvraag-telefoon=}
                            {--aanvraag-keuze= : kennismaken|profiel-eerst|terugbellen}
                            {--aanvraag-at=}
                            {--trial=}
                            {--fresh : Maak altijd een nieuwe case (unieke slug); raakt andere cases niet}
                            {--as= : E-mail van de installateur/creator}';

    protected $description = 'Importeert een schilders-feitenblad in de Profielbeheer-keten (idempotent; --fresh = nieuw).';

    public function handle(ImportFactSheet $import): int
    {
        $path = (string) $this->argument('path');
        if (! is_file($path)) {
            $this->error("Bestand niet gevonden: {$path}");

            return self::FAILURE;
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        if (! is_array($decoded)) {
            $this->error('Ongeldige JSON.');

            return self::FAILURE;
        }

        $trial = $this->option('trial');
        $trialMonths = null;
        if ($trial !== null && $trial !== '') {
            if (! is_numeric($trial) || (int) $trial < 0) {
                $this->error('--trial moet een niet-negatief geheel getal zijn.');

                return self::FAILURE;
            }
            $trialMonths = (int) $trial;
        }

        $creator = null;
        $as = trim((string) $this->option('as'));
        if ($as !== '') {
            $creator = User::query()->where('email', $as)->first();
            if ($creator === null) {
                $this->error("Geen user met e-mail [{$as}].");

                return self::FAILURE;
            }
        }

        try {
            $result = $import->handle($decoded, [
                'entry' => (string) $this->option('entry'),
                'aanvraag_naam' => $this->option('aanvraag-naam'),
                'aanvraag_telefoon' => $this->option('aanvraag-telefoon'),
                'aanvraag_keuze' => $this->option('aanvraag-keuze'),
                'aanvraag_at' => $this->option('aanvraag-at'),
                'trial_months' => $trialMonths,
                'fresh' => (bool) $this->option('fresh'),
            ], $creator);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $case = $result['case'];
        $this->info(($result['created'] ? 'Aangemaakt' : 'Bijgewerkt').': '.$case->code);
        $this->line('entry: '.$case->entry->value);
        $this->line('case_status: '.$case->case_status->value);
        $this->line('profile_presence: '.$case->profile_presence->value);
        $this->line('trial_months: '.$case->trialMonths());
        if ($result['url'] !== null) {
            $this->line($result['url']);
        } else {
            $this->comment('Geen formlink (status terugbellen).');
        }

        return self::SUCCESS;
    }
}
