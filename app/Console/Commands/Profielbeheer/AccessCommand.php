<?php

declare(strict_types=1);

namespace App\Console\Commands\Profielbeheer;

use App\Domains\Profielbeheer\Actions\RecordProfielbeheerAccess;
use App\Domains\Profielbeheer\Actions\UpdateAccessStatus;
use App\Domains\Profielbeheer\Enums\AccessType;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use Illuminate\Console\Command;
use InvalidArgumentException;
use Throwable;
use ValueError;

final class AccessCommand extends Command
{
    protected $signature = 'profielbeheer:access {code} {type : gbp|photos|search_console|analytics} {received : binnen|ja|1|true|nog-niet|nee|0|false}';

    protected $description = 'Zet toegangstatus (bot na controle van info@).';

    public function handle(UpdateAccessStatus $update, RecordProfielbeheerAccess $record): int
    {
        $case = ProfielbeheerCase::query()->where('code', (string) $this->argument('code'))->first();
        if ($case === null) {
            $this->error('Onbekende code.');

            return self::FAILURE;
        }

        try {
            $type = AccessType::from(strtolower(trim((string) $this->argument('type'))));
            $received = $record->parseReceived($this->normalizeReceived((string) $this->argument('received')));
        } catch (ValueError|InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        try {
            $update->handle($case, $type, $received);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Bijgewerkt.');

        return self::SUCCESS;
    }

    private function normalizeReceived(string $raw): string
    {
        $value = strtolower(trim($raw));

        return match ($value) {
            'binnen', 'ja', 'yes', 'y', '1', 'true' => 'ja',
            'nog-niet', 'nee', 'no', 'n', '0', 'false' => 'nee',
            default => $value,
        };
    }
}
