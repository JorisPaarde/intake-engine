<?php

declare(strict_types=1);

namespace App\Console\Commands\Profielbeheer;

use App\Domains\Profielbeheer\Actions\CreateProfielbeheerPilotCase;
use App\Domains\Profielbeheer\Actions\ImportFactSheet;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * Staging-only smoke: Jamie (mail/trial 2), De Kwast (geen trial), MC van Galen (brief/aanvraag).
 */
final class SeedStagingPilotsCommand extends Command
{
    protected $signature = 'profielbeheer:seed-staging-pilots
                            {--as= : Creator e-mail; default eerste user}';

    protected $description = 'Maakt/vernieuwt de drie staging Profielbeheer-pilots (alleen local/staging).';

    public function handle(CreateProfielbeheerPilotCase $create, ImportFactSheet $import): int
    {
        if (app()->environment('production')) {
            $this->error('Geweigerd op production.');

            return self::FAILURE;
        }

        $as = trim((string) $this->option('as'));
        $creator = $as !== ''
            ? User::query()->where('email', $as)->first()
            : User::query()->orderBy('id')->first();

        if ($creator === null) {
            $this->error('Geen user gevonden om als creator te gebruiken.');

            return self::FAILURE;
        }

        $this->line('creator='.$creator->email);

        try {
            $jamie = $create->handle('jamie', $creator, 2)['case'];
            $this->emitCase('jamie', $jamie);

            $kwast = $create->handle('de-kwast', $creator, 0)['case'];
            $this->emitCase('de-kwast', $kwast);

            $sheetPath = database_path('data/profielbeheer/feitenbladen/01-mc-van-galen-heemstede.json');
            if (! is_file($sheetPath)) {
                $sheetPath = base_path('tests/fixtures/profielbeheer/feitenbladen/01-mc-van-galen-heemstede.json');
            }
            if (! is_file($sheetPath)) {
                $this->error('Feitenblad ontbreekt (database/data én tests/fixtures).');

                return self::FAILURE;
            }

            /** @var array<string, mixed> $sheet */
            $sheet = json_decode((string) File::get($sheetPath), true, 512, JSON_THROW_ON_ERROR);
            $mc = $import->handle($sheet, [
                'entry' => 'brief',
                'aanvraag_naam' => 'Mark van Galen',
                'aanvraag_telefoon' => '06 38113397',
                'aanvraag_keuze' => 'kennismaken',
                'aanvraag_at' => '2026-12-01T10:00:00+01:00',
                'trial_months' => 0,
            ], $creator)['case'];
            $this->emitCase('mc-van-galen', $mc);

            $payload = [
                'jamie' => $this->payload('mail', $jamie),
                'de_kwast' => $this->payload('mail', $kwast),
                'mc_van_galen' => $this->payload('brief', $mc),
            ];
            $out = storage_path('app/staging-profielbeheer-codes.json');
            File::ensureDirectoryExists(dirname($out));
            File::put($out, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
            $this->line('codes_json='.$out);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function emitCase(string $label, ProfielbeheerCase $case): void
    {
        $this->line("=== {$label} ===");
        $this->line($case->profielbeheerUrl());
        $this->line('Code: '.$case->code);
        $this->line('entry: '.$case->entry->value);
        $this->line('profile_presence: '.$case->profile_presence->value);
        $this->line('trial_months: '.$case->trialMonths());
        $this->line('accepted_via: '.($case->accepted_via === null ? 'null' : $case->accepted_via->value));
    }

    /**
     * @return array{entry: string, code: string, url: string, profile_presence: string, trial_months: int, accepted_via: string|null}
     */
    private function payload(string $entry, ProfielbeheerCase $case): array
    {
        return [
            'entry' => $entry,
            'code' => $case->code,
            'url' => $case->profielbeheerUrl(),
            'profile_presence' => $case->profile_presence->value,
            'trial_months' => $case->trialMonths(),
            'accepted_via' => $case->accepted_via === null ? null : $case->accepted_via->value,
        ];
    }
}
