<?php

declare(strict_types=1);

namespace App\Console\Commands\Profielbeheer;

use App\Domains\Intake\Models\Intake;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Support\Mail\StagingMailGuard;
use Illuminate\Console\Command;

/**
 * Reports mail config presence + case/intake counts. Never prints secret values.
 */
final class MailStatusCommand extends Command
{
    protected $signature = 'profielbeheer:mail-status';

    protected $description = 'Toont MAIL_*-aanwezigheid (geen waarden) + tellingen voor staging-mailveiligheid.';

    public function handle(): int
    {
        $keys = [
            'MAIL_MAILER' => (string) config('mail.default'),
            'MAIL_HOST' => (string) config('mail.mailers.smtp.host'),
            'MAIL_PORT' => (string) config('mail.mailers.smtp.port'),
            'MAIL_USERNAME' => (string) config('mail.mailers.smtp.username'),
            'MAIL_PASSWORD' => (string) config('mail.mailers.smtp.password'),
            'MAIL_ENCRYPTION' => (string) (config('mail.mailers.smtp.scheme') ?: ''),
            'MAIL_FROM_ADDRESS' => (string) config('mail.from.address'),
        ];

        $this->line('app_env: '.app()->environment());
        $this->line('staging_guard: '.(StagingMailGuard::applies() ? 'on' : 'off'));
        if (StagingMailGuard::applies()) {
            $this->line('staging_sink: '.StagingMailGuard::sinkAddress());
        }

        foreach ($keys as $name => $value) {
            $this->line($name.'='.$this->presence($name, $value));
        }

        $smtpReady = $this->smtpReady($keys);
        $this->line('smtp_credentials_ready: '.($smtpReady ? 'yes' : 'no'));
        $this->line('would_deliver_real_mail: '.(
            (string) config('mail.default') === 'smtp' && $smtpReady ? 'yes' : 'no'
        ));

        $cases = ProfielbeheerCase::query()->count();
        $this->line('profielbeheer_cases: '.$cases);

        // Intake reminders (daily scheduler) — not Profielbeheer day2/5.
        $openCustomerIntakes = Intake::query()
            ->whereNotNull('customer_email')
            ->where('customer_email', '!=', '')
            ->whereNull('completed_at')
            ->whereNull('reminder_sent_at')
            ->count();
        $this->line('intake_reminder_candidates: '.$openCustomerIntakes);
        $this->comment('Profielbeheer day0/2/5/maandelijks zitten niet in de Laravel-scheduler van deze app (deels jpwebcreation-scripts).');

        return self::SUCCESS;
    }

    private function presence(string $name, string $value): string
    {
        $trimmed = trim($value);
        if ($trimmed === '' || strtolower($trimmed) === 'null') {
            return 'EMPTY';
        }
        if (in_array($name, ['MAIL_PASSWORD', 'MAIL_USERNAME'], true)) {
            return 'SET';
        }
        // Non-secret operational values are safe to show (mailer name / host presence only).
        if ($name === 'MAIL_MAILER') {
            return 'SET:'.$trimmed;
        }
        if ($name === 'MAIL_HOST') {
            return 'SET';
        }
        if ($name === 'MAIL_PORT') {
            return 'SET:'.$trimmed;
        }
        if ($name === 'MAIL_FROM_ADDRESS') {
            return 'SET';
        }
        if ($name === 'MAIL_ENCRYPTION') {
            return 'SET';
        }

        return 'SET';
    }

    /**
     * @param  array<string, string>  $keys
     */
    private function smtpReady(array $keys): bool
    {
        foreach (['MAIL_HOST', 'MAIL_USERNAME', 'MAIL_PASSWORD'] as $required) {
            $v = trim($keys[$required] ?? '');
            if ($v === '' || strtolower($v) === 'null') {
                return false;
            }
        }

        return true;
    }
}
