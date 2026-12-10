<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Actions;

use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Support\MailTemplateRenderer;
use App\Mail\ProfielbeheerAccessMail;
use Illuminate\Support\Facades\Mail;

/**
 * Resend the «Eerst claim je je Google-profiel» day-0 mail after a route switch.
 */
final class SendClaimAccessMail
{
    public function __construct(
        private readonly MailTemplateRenderer $renderer,
    ) {}

    public function handle(ProfielbeheerCase $case): bool
    {
        $case->loadMissing('intake');
        $intake = $case->intake;
        if ($intake === null) {
            return false;
        }
        $email = trim((string) ($intake->customer_email ?? ''));
        if ($email === '') {
            return false;
        }

        $path = resource_path('profielbeheer/mail-templates/mail/toegang-niet-geclaimd.txt');
        $raw = is_file($path) ? (string) file_get_contents($path) : '';
        if ($raw === '') {
            return false;
        }

        $voornaam = trim((string) ($intake->customer_name ?? ''));
        if ($voornaam !== '' && str_contains($voornaam, ' ')) {
            $voornaam = explode(' ', $voornaam, 2)[0];
        }

        $customerUrl = $case->customerUrl();
        $rendered = $this->renderer->render($raw, [
            'voornaam' => $voornaam !== '' ? $voornaam : null,
            'uitleg_url' => $customerUrl,
            'terugbel_url' => $customerUrl.'#terugbellen',
            'telefoon' => (string) config('profielbeheer.phone'),
            'info_email' => (string) config('profielbeheer.manager_email'),
        ]);

        Mail::to($email)->send(new ProfielbeheerAccessMail($case, [
            'subject' => $rendered['subject'],
            'plain' => $rendered['plain'],
            'html' => $rendered['html'],
        ], 'toegang-niet-geclaimd'));

        $status = is_array($case->access_status) ? $case->access_status : [];
        $status['claim_access_mail_sent_at'] = now()->toIso8601String();
        $case->access_status = $status;
        $case->save();

        return true;
    }
}
