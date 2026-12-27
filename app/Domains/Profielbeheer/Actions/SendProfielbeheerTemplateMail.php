<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Actions;

use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Support\AccessMailGate;
use App\Domains\Profielbeheer\Support\MailTemplateRenderer;
use App\Domains\Profielbeheer\Support\SchildersMaandoverzicht;
use App\Domains\Profielbeheer\Support\SchildersProfielbeheer;
use App\Mail\ProfielbeheerAccessMail;
use App\Mail\ProfielbeheerProfileReady;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;

/**
 * Manually send one Profielbeheer template mail for a case (staging chain test).
 */
final class SendProfielbeheerTemplateMail
{
    /** @var list<string> */
    public const MAIL_KEYS = [
        'day0',
        'day2',
        'day5',
        'profile-ready',
        'claim',
        'aanbod',
        'start-brief',
        'fotos',
        'maandelijks',
        'einde-proef',
        'einde-proef-bedankt',
    ];

    public function __construct(
        private readonly MailTemplateRenderer $renderer,
    ) {}

    /**
     * @return array{sent: bool, to: string, template: string, subject: string|null}
     */
    public function handle(ProfielbeheerCase $case, string $mailKey): array
    {
        $mailKey = strtolower(trim($mailKey));
        if (! in_array($mailKey, self::MAIL_KEYS, true)) {
            throw new InvalidArgumentException(
                'Onbekende mail ['.$mailKey.']. Kies: '.implode(', ', self::MAIL_KEYS)
            );
        }

        $case->loadMissing('intake');
        $intake = $case->intake;
        if ($intake === null) {
            throw new InvalidArgumentException('Case heeft geen intake.');
        }

        $to = trim((string) ($intake->customer_email ?? ''));
        if ($to === '') {
            throw new InvalidArgumentException('Case heeft geen customer_email.');
        }

        if ($mailKey === 'profile-ready') {
            Mail::to($to)->send(new ProfielbeheerProfileReady($case));

            return [
                'sent' => true,
                'to' => $to,
                'template' => 'ProfielbeheerProfileReady',
                'subject' => 'Je Google-profiel staat klaar',
            ];
        }

        $relative = $this->resolveTemplatePath($case, $mailKey);
        if ($relative === null) {
            throw new InvalidArgumentException(
                "Geen template voor mail [{$mailKey}] bij presence [{$case->profile_presence->value}] (AccessMailGate)."
            );
        }

        $path = resource_path('profielbeheer/mail-templates/'.$relative);
        if (! is_file($path)) {
            throw new InvalidArgumentException("Templatebestand ontbreekt: {$relative}");
        }

        $raw = (string) file_get_contents($path);
        $data = $this->mergeData($case);
        if ($mailKey === 'maandelijks' && SchildersProfielbeheer::matches($case) && ($data['heeft_werk'] ?? false) !== true) {
            throw new InvalidArgumentException('Geen maandwerk bekend. De mail wordt niet als «Dit deed ik» verstuurd.');
        }
        if ($mailKey === 'maandelijks' && SchildersProfielbeheer::matches($case)) {
            $stored = SchildersMaandoverzicht::stored($case);
            if (! SchildersMaandoverzicht::isValidMonth(is_array($stored) ? ($stored['maand'] ?? null) : null)) {
                throw new InvalidArgumentException('Geen geldige maand opgeslagen. De schildersmaandmail wordt niet verstuurd.');
            }
        }
        $rendered = $this->renderer->render($raw, $data);

        Mail::to($to)->send(new ProfielbeheerAccessMail($case, [
            'subject' => $rendered['subject'],
            'plain' => $rendered['plain'],
            'html' => $rendered['html'],
        ], pathinfo($relative, PATHINFO_FILENAME)));

        return [
            'sent' => true,
            'to' => $to,
            'template' => $relative,
            'subject' => $rendered['subject'],
        ];
    }

    private function resolveTemplatePath(ProfielbeheerCase $case, string $mailKey): ?string
    {
        $schilder = SchildersProfielbeheer::matches($case);

        return match ($mailKey) {
            'day0' => AccessMailGate::templateRelativePath($case, 'day0'),
            'day2' => AccessMailGate::templateRelativePath($case, 'day2'),
            'day5' => AccessMailGate::templateRelativePath($case, 'day5'),
            'claim' => 'mail/toegang-niet-geclaimd.txt',
            'aanbod' => $schilder ? 'mail/aanbod-schilder.txt' : 'mail/aanbod.txt',
            'start-brief' => $schilder ? 'mail/start-brief-schilder.txt' : 'mail/start-brief.txt',
            'fotos' => $schilder ? 'mail/fotos-schilder.txt' : 'mail/fotos.txt',
            'maandelijks' => $schilder ? 'mail/maandoverzicht-schilder.txt' : 'mail/maandelijks.txt',
            'einde-proef' => 'mail/einde-proef.txt',
            'einde-proef-bedankt' => 'mail/einde-proef-bedankt.txt',
            default => null,
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function mergeData(ProfielbeheerCase $case): array
    {
        $case->loadMissing('intake');
        $intake = $case->intake;
        $name = trim((string) ($intake !== null ? $intake->customer_name : ''));
        $voornaam = $name;
        if ($voornaam !== '' && str_contains($voornaam, ' ')) {
            $voornaam = explode(' ', $voornaam, 2)[0];
        }

        $customerUrl = $case->customerUrl();
        $company = (string) $case->company_name;

        return [
            'voornaam' => $voornaam !== '' ? $voornaam : null,
            'trial_months' => $case->trialMonths(),
            'formulier_url' => $customerUrl,
            'uitleg_url' => $case->accessStepUrl(),
            'terugbel_url' => $customerUrl.'#terugbellen',
            'upload_url' => $customerUrl.'?stap=fotos',
            'doorgaan_url' => $customerUrl,
            'opzeg_url' => $customerUrl.'#opzeggen',
            'telefoon' => (string) config('profielbeheer.phone'),
            'info_email' => (string) config('profielbeheer.manager_email'),
            'telefoon_wa' => ltrim((string) config('profielbeheer.phone_tel', '+31621228884'), '+'),
            'whatsapp_tekst' => $company !== ''
                ? 'Hoi Joris, hierbij foto\'s van een klus van '.$company
                : 'Hoi Joris, hierbij foto\'s van een klus',
            'jamie_openingsregel' => false,
            'maand' => now()->translatedFormat('F'),
            ...$this->maandoverzichtData($case),
            'cta_label' => 'Stuur foto\'s voor volgende maand',
            'samenvatting_werk' => 'het werk van deze maand',
            'factuur_start' => now()->addMonth()->startOfMonth()->translatedFormat('j F'),
            '_access_done' => AccessMailGate::accessStepDone($case),
            'no_access_step' => AccessMailGate::accessStepDone($case),
            'access_just_received' => ! AccessMailGate::accessStepDone($case),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function maandoverzichtData(ProfielbeheerCase $case): array
    {
        $schilder = SchildersProfielbeheer::matches($case);
        $stored = $schilder ? SchildersMaandoverzicht::stored($case) : null;
        $heeftWerk = is_array($stored) && ($stored['heeft_werk'] ?? false) === true;
        $heeftCijfers = is_array($stored) && ($stored['heeft_cijfers'] ?? false) === true;

        $data = [
            'keer_gevonden' => $schilder ? null : '—',
            'keer_gebeld' => $schilder ? null : '—',
            'nieuwe_reviews' => $schilder ? null : '—',
            'heeft_werk' => $heeftWerk,
            'werk_regels' => $heeftWerk ? (string) ($stored['werk_regels'] ?? '') : '',
            'heeft_cijfers' => $heeftCijfers,
            'geen_cijfers' => $schilder && ! $heeftCijfers,
            'cijfer_regels' => $heeftCijfers ? (string) ($stored['cijfer_regels'] ?? '') : '',
            'periode' => $heeftCijfers ? (string) ($stored['periode'] ?? '') : '',
        ];

        if ($schilder) {
            $data['maand'] = self::storedMonthName(is_array($stored) ? ($stored['maand'] ?? null) : null);
        }

        return $data;
    }

    private static function storedMonthName(mixed $maand): string
    {
        if (! is_string($maand) && ! is_numeric($maand)) {
            return '';
        }
        $maand = trim((string) $maand);
        if ($maand === '') {
            return '';
        }
        if (preg_match('/^(\d{4})-(\d{2})$/', $maand, $parts) === 1) {
            return Carbon::createFromDate((int) $parts[1], (int) $parts[2], 1)
                ->locale('nl')
                ->translatedFormat('F');
        }

        return $maand;
    }
}
