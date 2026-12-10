<?php

declare(strict_types=1);

namespace App\Console\Commands\Profielbeheer;

use App\Domains\Profielbeheer\Actions\OverrideProfilePresence;
use App\Domains\Profielbeheer\Enums\ProfilePresence;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use Illuminate\Console\Command;
use ValueError;

final class ProfileCommand extends Command
{
    protected $signature = 'profielbeheer:profile {code} {presence : heeft_profiel|niet_geclaimd|geen_profiel|onbekend}';

    protected $description = 'Overschrijf handmatig de Google-profieltak.';

    public function handle(OverrideProfilePresence $override): int
    {
        $case = ProfielbeheerCase::query()->where('code', (string) $this->argument('code'))->first();
        if ($case === null) {
            $this->error('Onbekende code.');

            return self::FAILURE;
        }

        try {
            $presence = ProfilePresence::from((string) $this->argument('presence'));
        } catch (ValueError) {
            $this->error('Onbekende presence-waarde.');

            return self::FAILURE;
        }

        $override->handle($case, $presence);
        $this->info('Profieltak bijgewerkt.');

        return self::SUCCESS;
    }
}
