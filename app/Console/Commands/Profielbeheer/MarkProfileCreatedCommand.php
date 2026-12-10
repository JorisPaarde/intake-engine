<?php

declare(strict_types=1);

namespace App\Console\Commands\Profielbeheer;

use App\Domains\Profielbeheer\Actions\MarkProfileCreated;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use Illuminate\Console\Command;

final class MarkProfileCreatedCommand extends Command
{
    protected $signature = 'profielbeheer:profile-created
                            {code : Case-code}
                            {--force : Ook markeren als al gedaan (geen tweede mail)}';

    protected $description = 'Markeer Google-profiel als aangemaakt (Dagbord); stuurt follow-up mail één keer.';

    public function handle(MarkProfileCreated $markProfileCreated): int
    {
        $code = (string) $this->argument('code');
        $case = ProfielbeheerCase::query()->where('code', $code)->with('intake')->first();
        if ($case === null) {
            $this->error('Onbekende code: '.$code);

            return self::FAILURE;
        }

        $result = $markProfileCreated->handle($case);
        $this->info(($result['already_done'] ? 'Al gedaan' : 'Gemarkeerd').': '.$result['case']->code);
        $this->line('mail_sent='.($result['mail_sent'] ? 'yes' : 'no'));
        $this->line('profile_created_at='.(($result['case']->access_status['profile_created_at'] ?? '') ?: '—'));

        return self::SUCCESS;
    }
}
