<?php

declare(strict_types=1);

namespace App\Console\Commands\Profielbeheer;

use App\Domains\Profielbeheer\Support\MailTemplateRenderer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Renders static HTML mail previews (Jamie + De Kwast). No send.
 */
final class RenderMailPreviewsCommand extends Command
{
    protected $signature = 'profielbeheer:render-mail-previews
                            {--force : Overschrijf bestaande HTML}';

    protected $description = 'Schrijft statische HTML-mailpreviews (Jamie/De Kwast) naar resources/profielbeheer/mail-previews.';

    public function handle(MailTemplateRenderer $renderer): int
    {
        $templatesRoot = resource_path('profielbeheer/mail-templates');
        $outDir = resource_path('profielbeheer/mail-previews');
        File::ensureDirectoryExists($outDir);

        $jamieBase = [
            '_example' => true,
            '_example_note' => 'Voorbeeld Jamie Elderenbos (trial 2).',
            'voornaam' => 'Jamie',
            'jamie_openingsregel' => true,
            'trial_months' => 2,
            'formulier_url' => 'https://staging.intake-engine.nl/profielbeheer/VOORBEELD-JAMIE',
            'uitleg_url' => 'https://staging.intake-engine.nl/profielbeheer/VOORBEELD-JAMIE#toegang',
            'terugbel_url' => 'https://staging.intake-engine.nl/profielbeheer/VOORBEELD-JAMIE#terugbellen',
            'upload_url' => 'https://staging.intake-engine.nl/profielbeheer/VOORBEELD-JAMIE#fotos',
            'doorgaan_url' => 'https://staging.intake-engine.nl/profielbeheer/VOORBEELD-JAMIE',
            'opzeg_url' => 'https://staging.intake-engine.nl/profielbeheer/VOORBEELD-JAMIE#opzeggen',
            'telefoon_wa' => '31621228884',
            'whatsapp_tekst' => 'Hoi Joris, hierbij foto\'s van een klus van Elderenbos Installatietechniek.',
            'maand' => 'november',
            'keer_gevonden' => '1.240',
            'keer_gebeld' => '18',
            'nieuwe_reviews' => '2',
            'cta_label' => 'Stuur foto\'s voor volgende maand',
            'review_link' => 'https://g.page/r/voorbeeld-reviewlink',
            'samenvatting_werk' => 'vier berichten en twee reviewantwoorden',
            'factuur_start' => '1 februari',
        ];

        $kwastBase = [
            '_example' => true,
            '_example_note' => 'Voorbeeld Schildersbedrijf De Kwast (geen trial).',
            'voornaam' => 'Mark',
            'jamie_openingsregel' => false,
            'trial_months' => 0,
            'formulier_url' => 'https://staging.intake-engine.nl/profielbeheer/VOORBEELD-KWAST',
            'uitleg_url' => 'https://staging.intake-engine.nl/profielbeheer/VOORBEELD-KWAST#toegang',
            'terugbel_url' => 'https://staging.intake-engine.nl/profielbeheer/VOORBEELD-KWAST#terugbellen',
            'upload_url' => 'https://staging.intake-engine.nl/profielbeheer/VOORBEELD-KWAST#fotos',
            'opzeg_url' => 'https://staging.intake-engine.nl/profielbeheer/VOORBEELD-KWAST#opzeggen',
            'telefoon_wa' => '31621228884',
            'whatsapp_tekst' => 'Hoi Joris, hierbij foto\'s van een klus van Schildersbedrijf De Kwast.',
            'maand' => 'november',
            'keer_gevonden' => '420',
            'keer_gebeld' => '9',
            'nieuwe_reviews' => '1',
            'cta_label' => 'Stuur foto\'s voor volgende maand',
            'review_link' => 'https://g.page/r/voorbeeld-kwast-reviewlink',
        ];

        /** @var list<array{file: string, out: string, data: array<string, mixed>, note?: string}> $jobs */
        $jobs = [
            ['file' => 'mail/aanbod.txt', 'out' => 'jamie-aanbod.html', 'data' => $jamieBase],
            ['file' => 'mail/aanbod.txt', 'out' => 'de-kwast-aanbod.html', 'data' => $kwastBase],
            ['file' => 'mail/start-brief.txt', 'out' => 'de-kwast-start-brief.html', 'data' => $kwastBase],
            ['file' => 'mail/toegang.txt', 'out' => 'jamie-toegang.html', 'data' => $jamieBase],
            ['file' => 'mail/toegang.txt', 'out' => 'de-kwast-toegang.html', 'data' => $kwastBase],
            ['file' => 'reminders/toegang-dag2-request-access.txt', 'out' => 'jamie-toegang-dag2.html', 'data' => $jamieBase],
            ['file' => 'reminders/toegang-dag2.txt', 'out' => 'de-kwast-toegang-dag2.html', 'data' => $kwastBase],
            ['file' => 'reminders/toegang-dag5-request-access.txt', 'out' => 'jamie-toegang-dag5.html', 'data' => $jamieBase],
            ['file' => 'reminders/toegang-dag5.txt', 'out' => 'de-kwast-toegang-dag5.html', 'data' => $kwastBase],
            ['file' => 'mail/maandelijks.txt', 'out' => 'jamie-maandelijks.html', 'data' => $jamieBase],
            ['file' => 'mail/maandelijks.txt', 'out' => 'de-kwast-maandelijks.html', 'data' => $kwastBase],
            ['file' => 'mail/fotos.txt', 'out' => 'jamie-fotos.html', 'data' => $jamieBase],
            ['file' => 'mail/einde-proef.txt', 'out' => 'jamie-einde-proef.html', 'data' => $jamieBase],
            ['file' => 'mail/einde-proef-bedankt.txt', 'out' => 'jamie-einde-proef-bedankt.html', 'data' => $jamieBase],
        ];

        $indexRows = [];
        foreach ($jobs as $job) {
            $src = $templatesRoot.'/'.$job['file'];
            if (! is_file($src)) {
                $this->error('Template ontbreekt: '.$job['file']);

                return self::FAILURE;
            }
            $target = $outDir.'/'.$job['out'];
            if (is_file($target) && ! $this->option('force')) {
                $this->line('skip '.$job['out'].' (bestaat; gebruik --force)');
            } else {
                $raw = (string) file_get_contents($src);
                $rendered = $renderer->render($raw, $job['data']);
                File::put($target, $rendered['html']);
                $this->info('wrote '.$job['out']);
            }
            $indexRows[] = [
                'name' => $job['out'],
                'template' => $job['file'],
                'status' => 'present',
                'path' => 'resources/profielbeheer/mail-previews/'.$job['out'],
                'staging_url' => '/internal/profielbeheer/mail-previews/'.$job['out'],
            ];
        }

        $index = [
            'generated_at' => now()->toIso8601String(),
            'source' => 'jpwebcreation-scripts templates/profielbeheer (branch cursor/profielbeheer-ad68), mirrored under resources/profielbeheer/mail-templates/',
            'note' => 'Dry-run HTML only. No send flow in intake-engine. Bearer PROFIELBEHEER_INTERNAL_TOKEN required for staging URLs (never log the token).',
            'previews' => $indexRows,
            'missing' => [],
        ];
        File::put($outDir.'/index.json', json_encode($index, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");

        $md = "# Profielbeheer mail-previews\n\n";
        $md .= "Bron: `jpwebcreation-scripts` `templates/profielbeheer/` (read-only mirror). Geen live verzending.\n\n";
        $md .= "| Preview | Template | Pad | Staging (Bearer) |\n|---|---|---|---|\n";
        foreach ($indexRows as $row) {
            $md .= '| '.$row['name'].' | `'.$row['template'].'` | `'.$row['path'].'` | `'.$row['staging_url']."` |\n";
        }
        $md .= "\n**Missing:** geen — alle gevraagde mails uit de keten (aanbod/start, toegang, dag2/dag5, maandelijks, foto’s, einde-proef) zijn aanwezig als template.\n";
        File::put($outDir.'/README.md', $md);

        $this->line('index: '.$outDir.'/index.json');

        return self::SUCCESS;
    }
}
