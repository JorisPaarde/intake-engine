<?php

declare(strict_types=1);

namespace App\Console\Commands\Profielbeheer;

use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Support\AccessMailGate;
use App\Domains\Profielbeheer\Support\MailTemplateRenderer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Renders static HTML + plain-text mail previews. No send.
 * URLs use /p/{code} so plain text never shows the path segment "profielbeheer".
 */
final class RenderMailPreviewsCommand extends Command
{
    protected $signature = 'profielbeheer:render-mail-previews
                            {--force : Overschrijf bestaande previews}';

    protected $description = 'Schrijft HTML+TXT mailpreviews (Jamie/De Kwast) naar resources/profielbeheer/mail-previews.';

    public function handle(MailTemplateRenderer $renderer): int
    {
        $templatesRoot = resource_path('profielbeheer/mail-templates');
        $outDir = resource_path('profielbeheer/mail-previews');
        File::ensureDirectoryExists($outDir);

        // /p/… alias: zichtbare URL zonder "profielbeheer" in het pad.
        $jamieBase = [
            '_example' => true,
            '_example_note' => 'Voorbeeld Jamie Elderenbos (trial 2).',
            'voornaam' => 'Jamie',
            'jamie_openingsregel' => true,
            'trial_months' => 2,
            'formulier_url' => 'https://staging.intake-engine.nl/p/VOORBEELD-JAMIE',
            'uitleg_url' => 'https://staging.intake-engine.nl/p/VOORBEELD-JAMIE?stap=toegang',
            'terugbel_url' => 'https://staging.intake-engine.nl/p/VOORBEELD-JAMIE#terugbellen',
            'upload_url' => 'https://staging.intake-engine.nl/p/VOORBEELD-JAMIE?stap=fotos',
            'doorgaan_url' => 'https://staging.intake-engine.nl/p/VOORBEELD-JAMIE',
            'opzeg_url' => 'https://staging.intake-engine.nl/p/VOORBEELD-JAMIE#opzeggen',
            'telefoon_wa' => '31621228884',
            'whatsapp_tekst' => 'Hoi Joris, hierbij foto\'s van een klus van Elderenbos Installatietechniek',
            'maand' => 'november',
            'keer_gevonden' => '1.240',
            'keer_gebeld' => '18',
            'nieuwe_reviews' => '2',
            'cta_label' => 'Stuur foto\'s voor volgende maand',
            'review_link' => 'https://g.page/r/voorbeeld-reviewlink',
            'samenvatting_werk' => 'vier berichten en twee reviewantwoorden',
            'factuur_start' => '1 februari',
            '_access_done' => true,
            'no_access_step' => true,
            'access_just_received' => false,
        ];

        $kwastBase = [
            '_example' => true,
            '_example_note' => 'Voorbeeld Schildersbedrijf De Kwast (geen trial).',
            'voornaam' => 'Mark',
            'jamie_openingsregel' => false,
            'trial_months' => 0,
            'formulier_url' => 'https://staging.intake-engine.nl/p/VOORBEELD-KWAST',
            'uitleg_url' => 'https://staging.intake-engine.nl/p/VOORBEELD-KWAST?stap=toegang',
            'terugbel_url' => 'https://staging.intake-engine.nl/p/VOORBEELD-KWAST#terugbellen',
            'upload_url' => 'https://staging.intake-engine.nl/p/VOORBEELD-KWAST?stap=fotos',
            'opzeg_url' => 'https://staging.intake-engine.nl/p/VOORBEELD-KWAST#opzeggen',
            'telefoon_wa' => '31621228884',
            'whatsapp_tekst' => 'Hoi Joris, hierbij foto\'s van een klus van Schildersbedrijf De Kwast',
            'maand' => 'november',
            'keer_gevonden' => '420',
            'keer_gebeld' => '9',
            'nieuwe_reviews' => '1',
            'cta_label' => 'Stuur foto\'s voor volgende maand',
            'review_link' => 'https://g.page/r/voorbeeld-kwast-reviewlink',
            '_access_done' => false,
            'access_just_received' => true,
            'no_access_step' => false,
        ];

        $bibalieBase = [
            '_example' => true,
            '_example_note' => 'Voorbeeld Bibalie (brief, geen trial).',
            'voornaam' => 'Bibalie',
            'jamie_openingsregel' => false,
            'trial_months' => 0,
            'formulier_url' => 'https://staging.intake-engine.nl/p/VOORBEELD-BIBALIE',
            'uitleg_url' => 'https://staging.intake-engine.nl/p/VOORBEELD-BIBALIE?stap=toegang',
            'terugbel_url' => 'https://staging.intake-engine.nl/p/VOORBEELD-BIBALIE#terugbellen',
            'upload_url' => 'https://staging.intake-engine.nl/p/VOORBEELD-BIBALIE?stap=fotos',
            'opzeg_url' => 'https://staging.intake-engine.nl/p/VOORBEELD-BIBALIE#opzeggen',
            'telefoon_wa' => '31621228884',
            'whatsapp_tekst' => 'Hoi Joris, hierbij foto\'s van een klus van Bibalie.',
            'access_just_received' => true,
            'no_access_step' => false,
            '_access_done' => false,
        ];

        /** @var list<array{file: string, out: string, data: array<string, mixed>, access_mail?: bool}> $jobs */
        $jobs = [
            ['file' => 'mail/aanbod.txt', 'out' => 'jamie-aanbod', 'data' => $jamieBase],
            ['file' => 'mail/aanbod.txt', 'out' => 'de-kwast-aanbod', 'data' => $kwastBase],
            ['file' => 'mail/start-brief.txt', 'out' => 'de-kwast-start-brief', 'data' => $kwastBase],
            ['file' => 'mail/toegang.txt', 'out' => 'jamie-toegang', 'data' => $jamieBase, 'access_mail' => true],
            ['file' => 'mail/toegang.txt', 'out' => 'de-kwast-toegang', 'data' => $kwastBase, 'access_mail' => true],
            ['file' => 'reminders/toegang-dag2.txt', 'out' => 'jamie-toegang-dag2', 'data' => $jamieBase, 'access_mail' => true],
            ['file' => 'reminders/toegang-dag2.txt', 'out' => 'de-kwast-toegang-dag2', 'data' => $kwastBase, 'access_mail' => true],
            ['file' => 'reminders/toegang-dag5.txt', 'out' => 'jamie-toegang-dag5', 'data' => $jamieBase, 'access_mail' => true],
            ['file' => 'reminders/toegang-dag5.txt', 'out' => 'de-kwast-toegang-dag5', 'data' => $kwastBase, 'access_mail' => true],
            ['file' => 'mail/maandelijks.txt', 'out' => 'jamie-maandelijks', 'data' => $jamieBase],
            ['file' => 'mail/maandelijks.txt', 'out' => 'de-kwast-maandelijks', 'data' => $kwastBase],
            ['file' => 'mail/fotos.txt', 'out' => 'jamie-fotos', 'data' => $jamieBase],
            ['file' => 'mail/fotos.txt', 'out' => 'de-kwast-fotos', 'data' => $kwastBase],
            ['file' => 'mail/fotos.txt', 'out' => 'bibalie-fotos', 'data' => $bibalieBase],
            ['file' => 'mail/einde-proef.txt', 'out' => 'jamie-einde-proef', 'data' => $jamieBase],
            ['file' => 'mail/einde-proef-bedankt.txt', 'out' => 'jamie-einde-proef-bedankt', 'data' => $jamieBase],
        ];

        $indexRows = [];
        foreach ($jobs as $job) {
            $src = $templatesRoot.'/'.$job['file'];
            if (! is_file($src)) {
                $this->error('Template ontbreekt: '.$job['file']);

                return self::FAILURE;
            }

            $accessMail = (bool) ($job['access_mail'] ?? false);
            $accessDone = (bool) ($job['data']['_access_done'] ?? false);
            $skipSend = $accessMail && $accessDone;

            $htmlName = $job['out'].'.html';
            $txtName = $job['out'].'.txt';
            $htmlPath = $outDir.'/'.$htmlName;
            $txtPath = $outDir.'/'.$txtName;

            if ((is_file($htmlPath) || is_file($txtPath)) && ! $this->option('force')) {
                $this->line('skip '.$job['out'].' (bestaat; gebruik --force)');
            } else {
                $raw = (string) file_get_contents($src);
                $rendered = $renderer->render($raw, $job['data']);
                if ($skipSend) {
                    $banner = "<!-- send:skipped access step already done (manager_confirmed / gbp received) -->\n";
                    File::put($htmlPath, $banner.$rendered['html']);
                    File::put($txtPath, "SEND: SKIPPED (access step already done)\n\n".$rendered['plain']);
                } else {
                    File::put($htmlPath, $rendered['html']);
                    File::put($txtPath, $rendered['plain']);
                }
                $this->info('wrote '.$job['out'].'.html + .txt'.($skipSend ? ' [send skipped]' : ''));
            }

            $indexRows[] = [
                'name' => $job['out'],
                'template' => $job['file'],
                'status' => $skipSend ? 'present_send_skipped' : 'present',
                'path_html' => 'resources/profielbeheer/mail-previews/'.$htmlName,
                'path_txt' => 'resources/profielbeheer/mail-previews/'.$txtName,
                'staging_url' => '/internal/profielbeheer/mail-previews/'.$htmlName,
                'send_note' => $skipSend
                    ? 'Access mails worden niet verstuurd als case-data access al gedaan heeft (manager_confirmed of gbp.received).'
                    : null,
            ];
        }

        // Document gate behaviour without inventing a send flow.
        $gateNote = 'AccessMailGate::shouldSend(case) = false wanneer access_status.manager_confirmed of gbp.received true is.';

        $index = [
            'generated_at' => now()->toIso8601String(),
            'source' => 'resources/profielbeheer/mail-templates/ (mirror jpwebcreation-scripts + UX round 3 copy)',
            'note' => 'Dry-run HTML+TXT. No send. Bearer required on staging. Plain URLs use /p/{code} (no "profielbeheer" path segment). '.$gateNote,
            'previews' => $indexRows,
            'missing' => [],
        ];
        File::put($outDir.'/index.json', json_encode($index, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");

        $md = "# Profielbeheer mail-previews\n\n";
        $md .= "HTML + plain text. URLs via `/p/{code}`. Geen live verzending.\n\n";
        $md .= "| Preview | Status | HTML | TXT |\n|---|---|---|---|\n";
        foreach ($indexRows as $row) {
            $md .= '| '.$row['name'].' | '.$row['status'].' | `'.$row['path_html'].'` | `'.$row['path_txt']."` |\n";
        }
        $md .= "\n**Missing:** geen.\n\n**Access-mails:** overgeslagen bij case-data `manager_confirmed` / `gbp.received` (Jamie-pilot heeft dit gezet per 2026-11-29).\n";
        File::put($outDir.'/README.md', $md);

        // Sanity: AccessMailGate on a synthetic case shape (no DB).
        $probe = new ProfielbeheerCase;
        $probe->access_status = [
            'manager_confirmed' => true,
            'gbp' => ['received' => true, 'received_at' => '2026-11-29T00:00:00+01:00'],
        ];
        if (AccessMailGate::shouldSend($probe)) {
            $this->error('AccessMailGate zou moeten skippen bij manager_confirmed.');

            return self::FAILURE;
        }

        $this->line('index: '.$outDir.'/index.json');

        return self::SUCCESS;
    }
}
