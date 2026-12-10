<?php

declare(strict_types=1);

namespace App\Console\Commands\Profielbeheer;

use App\Domains\Profielbeheer\Actions\SendProfielbeheerTemplateMail;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Support\Mail\StagingMailGuard;
use Illuminate\Console\Command;
use InvalidArgumentException;
use Throwable;

final class SendMailCommand extends Command
{
    protected $signature = 'profielbeheer:send-mail
                            {code : Case-code}
                            {mail : day0|day2|day5|profile-ready|claim|aanbod|start-brief|fotos|maandelijks|einde-proef|einde-proef-bedankt}';

    protected $description = 'Stuurt één Profielbeheer-mail voor een case (staging-test; sink via StagingMailGuard).';

    public function handle(SendProfielbeheerTemplateMail $send): int
    {
        if (! app()->environment(['staging', 'local', 'testing'])) {
            $this->error('profielbeheer:send-mail mag niet op production.');

            return self::FAILURE;
        }

        $code = trim((string) $this->argument('code'));
        $mail = trim((string) $this->argument('mail'));

        $case = ProfielbeheerCase::query()->where('code', $code)->first();
        if ($case === null) {
            $this->error("Geen case met code [{$code}].");

            return self::FAILURE;
        }

        try {
            $result = $send->handle($case, $mail);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Verstuurd.');
        $this->line('mail: '.$mail);
        $this->line('template: '.$result['template']);
        $this->line('intended_to: '.$result['to']);
        if (StagingMailGuard::applies()) {
            $this->line('staging_sink: '.StagingMailGuard::sinkAddress());
        }
        if (is_string($result['subject']) && $result['subject'] !== '') {
            $this->line('subject: '.$result['subject']);
        }
        $this->line('mailer: '.(string) config('mail.default'));

        return self::SUCCESS;
    }
}
