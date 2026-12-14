<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Support;

/**
 * Dry-run renderer for Profielbeheer mail templates. No send.
 */
final class MailTemplateRenderer
{
    /**
     * @param  array<string, mixed>  $data
     * @return array{meta: array<string, string>, body: string, subject: string|null, html: string, plain: string, text: string}
     */
    public function render(string $rawTemplate, array $data): array
    {
        [$meta, $body] = $this->parseMailFile($rawTemplate);
        $merged = $this->mergeDefaults($data);
        if (isset($meta['button_label'])) {
            $merged['button_label'] = $this->fillText($meta['button_label'], $merged);
        }
        if (isset($meta['button_url'])) {
            $merged['button_url'] = $this->fillText($meta['button_url'], $merged);
        }
        $filledBody = $this->fillText($body, $merged);
        $subject = isset($meta['subject']) ? $this->fillText($meta['subject'], $merged) : null;
        $buttonLabel = isset($merged['button_label']) ? (string) $merged['button_label'] : null;
        $buttonUrl = isset($merged['button_url']) ? (string) $merged['button_url'] : null;

        return [
            'meta' => $meta,
            'body' => $filledBody,
            'subject' => $subject,
            'html' => $this->toHtmlPreview($subject, $filledBody, $buttonLabel, $buttonUrl, $meta['id'] ?? null, is_string($merged['_example_note'] ?? null) ? (string) $merged['_example_note'] : null),
            'plain' => $this->toPlainPreview($subject, $filledBody, $buttonLabel, $buttonUrl),
            // Mailbody: zelfde tekst zonder de preview-regel "Onderwerp: …" (die staat al in de header).
            'text' => $this->toPlainPreview(null, $filledBody, $buttonLabel, $buttonUrl),
        ];
    }

    /**
     * @return array{0: array<string, string>, 1: string}
     */
    public function parseMailFile(string $text): array
    {
        $raw = str_replace("\r\n", "\n", $text);
        if (! str_starts_with($raw, "---\n")) {
            return [[], $raw];
        }
        $end = strpos($raw, "\n---\n", 4);
        if ($end === false) {
            return [[], $raw];
        }
        $header = substr($raw, 4, $end - 4);
        $body = substr($raw, $end + 5);
        $meta = [];
        foreach (explode("\n", $header) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || ! str_contains($line, ':')) {
                continue;
            }
            [$key, $val] = explode(':', $line, 2);
            $meta[trim($key)] = trim($val);
        }

        return [$meta, $body];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function mergeDefaults(array $data): array
    {
        $out = [
            'telefoon' => (string) config('profielbeheer.phone', '06 21 22 88 84'),
            'telefoon_tel' => (string) config('profielbeheer.phone_tel', '+31621228884'),
            'info_email' => (string) config('profielbeheer.manager_email', 'info@jpwebcreation.nl'),
            'prijs_maand_excl' => '€'.(string) config('profielbeheer.offer.monthly_price_excl_btw', 79),
            'btw' => 'excl. btw',
            'trial_months' => 0,
        ];
        foreach ($data as $key => $value) {
            if ($value !== null) {
                $out[$key] = $value;
            }
        }

        $trial = max(0, (int) ($out['trial_months'] ?? 0));
        $out['trial_months'] = $trial;
        $out['has_trial'] = $trial > 0;
        $out['no_trial'] = $trial <= 0;
        if ($trial > 0) {
            if ($trial === 2) {
                $out['aanbod_subject'] ??= 'Je Google-profiel – twee maanden gratis';
                $out['aanbod_button'] ??= 'Ja, probeer het twee maanden gratis';
                $out['trial_label'] ??= 'twee maanden';
            } else {
                $out['aanbod_subject'] ??= 'Je Google-profiel – '.$trial.' maanden gratis';
                $out['aanbod_button'] ??= 'Ja, probeer het '.$trial.' maanden gratis';
                $out['trial_label'] ??= $trial.' maanden';
            }
        } else {
            $out['aanbod_subject'] ??= 'Je Google-profiel bijhouden';
            $out['aanbod_button'] ??= 'Ja, ik doe mee';
            $out['trial_label'] ??= '';
        }

        if (! isset($out['begroeting']) || $out['begroeting'] === '') {
            $voornaam = is_string($out['voornaam'] ?? null) ? trim((string) $out['voornaam']) : '';
            $out['begroeting'] = $voornaam !== '' ? 'Hoi '.$voornaam.',' : 'Goedendag,';
        }

        if (! isset($out['whatsapp_url']) && isset($out['telefoon_wa'])) {
            $wa = (string) $out['telefoon_wa'];
            $tekst = isset($out['whatsapp_tekst']) ? (string) $out['whatsapp_tekst'] : '';
            $out['whatsapp_url'] = $tekst !== ''
                ? 'https://wa.me/'.$wa.'?text='.rawurlencode($tekst)
                : 'https://wa.me/'.$wa;
        }
        if (! isset($out['cta_url']) && isset($out['whatsapp_url'])) {
            $out['cta_url'] = $out['whatsapp_url'];
        }

        // Reviewregel: 1 nieuwe review / N nieuwe reviews (geen «1 nieuwe reviews»).
        if (! isset($out['nieuwe_reviews_regel']) && isset($out['nieuwe_reviews'])) {
            $raw = trim((string) $out['nieuwe_reviews']);
            if ($raw !== '' && preg_match('/^\d+$/', $raw) === 1) {
                $count = (int) $raw;
                $out['nieuwe_reviews_regel'] = $count === 1
                    ? '1 nieuwe review'
                    : $count.' nieuwe reviews';
            } elseif ($raw !== '') {
                $out['nieuwe_reviews_regel'] = $raw;
            }
        }

        $accessJustReceived = $this->truthy($out['access_just_received'] ?? false);
        $noAccessStep = $this->truthy($out['no_access_step'] ?? false);
        if (! $accessJustReceived && ! $noAccessStep) {
            // Default: schilder/brief (toegang net binnen) tenzij expliciet no_access_step.
            $accessJustReceived = true;
        }
        $out['access_just_received'] = $accessJustReceived;
        $out['no_access_step'] = $noAccessStep && ! $accessJustReceived;
        $out['fotos_subject'] ??= $accessJustReceived
            ? 'Je toegang is binnen. Stuur me nu foto\'s van je werk'
            : 'Stuur me foto\'s van je werk';

        return $out;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function fillText(string $template, array $data): string
    {
        $text = $this->applyConditionals($template, $data);
        $text = (string) preg_replace_callback(
            '/\{\{\s*([a-zA-Z0-9_.-]+)\s*\}\}/',
            static function (array $m) use ($data): string {
                $key = $m[1];
                if (! array_key_exists($key, $data) || $data[$key] === null) {
                    return $m[0];
                }

                return (string) $data[$key];
            },
            $text,
        );

        return $text;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function applyConditionals(string $template, array $data): string
    {
        $prev = null;
        $text = $template;
        while ($prev !== $text) {
            $prev = $text;
            $text = (string) preg_replace_callback(
                '/\{\{#if\s+([a-zA-Z0-9_.-]+)\s*\}\}(.*?)\{\{\/if\}\}/s',
                function (array $m) use ($data): string {
                    return $this->truthy($data[$m[1]] ?? null) ? $m[2] : '';
                },
                $text,
            );
        }

        return (string) preg_replace("/\n{3,}/", "\n\n", $text);
    }

    private function truthy(mixed $value): bool
    {
        if ($value === null || $value === false) {
            return false;
        }
        if (is_bool($value)) {
            return $value;
        }
        if (is_int($value) || is_float($value)) {
            return $value != 0;
        }
        $text = trim((string) $value);

        return $text !== '' && ! in_array(strtolower($text), ['0', 'false', 'none', 'null'], true);
    }

    private function toHtmlPreview(
        ?string $subject,
        string $body,
        ?string $buttonLabel,
        ?string $buttonUrl,
        ?string $id,
        ?string $exampleNote,
    ): string {
        $safeSubject = e($subject ?? '(geen onderwerp)');
        $paragraphs = preg_split("/\n{2,}/", trim($body)) ?: [];
        $parts = [];
        $primaryUsed = false;
        foreach ($paragraphs as $p) {
            $trimmed = trim($p);
            // Primary CTA paragraph: only [Label](url) → button once
            if (
                ! $primaryUsed
                && $buttonLabel !== null
                && $buttonUrl !== null
                && preg_match('/^\[([^\]]+)\]\((https?:\/\/[^)]+)\)$/u', $trimmed, $m) === 1
                && $m[1] === $buttonLabel
            ) {
                $parts[] = '<p><a class="btn" href="'.e($m[2]).'">'.e($m[1]).'</a></p>';
                $primaryUsed = true;

                continue;
            }

            $lines = array_map(
                static fn (string $line): string => e($line),
                explode("\n", $p),
            );
            $html = implode('<br>', $lines);
            $html = (string) preg_replace(
                '/\[([^\]]+)\]\((https?:\/\/[^)]+)\)/',
                '<a class="text-link" href="$2">$1</a>',
                $html,
            );
            // Losse https-URL’s (eigen regel) ook klikbaar maken.
            $html = (string) preg_replace(
                '/(?<!["\'>])(https?:\/\/[^\s<]+)/',
                '<a class="text-link" href="$1">$1</a>',
                $html,
            );
            $parts[] = '<p>'.$html.'</p>';
        }

        if (! $primaryUsed && $buttonLabel !== null && $buttonUrl !== null && $buttonUrl !== '') {
            array_unshift($parts, '<p><a class="btn" href="'.e($buttonUrl).'">'.e($buttonLabel).'</a></p>');
        }

        $note = $exampleNote !== null
            ? '<p class="note">'.e($exampleNote).' Geen live verzending.</p>'
            : '<p class="note">Voorbeeldweergave. Geen live verzending.</p>';
        $idLine = $id !== null ? '<p class="meta">template: '.e($id).'</p>' : '';
        $bodyHtml = implode("\n", $parts);

        return <<<HTML
<!DOCTYPE html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$safeSubject}</title>
<style>
body{font-family:Georgia,serif;line-height:1.5;max-width:40rem;margin:1.5rem auto;padding:0 1rem;color:#18201d;background:#f7f8f6}
.meta,.note{font-family:system-ui,sans-serif;font-size:.85rem;color:#5e6862}
.card{background:#fff;border:1px solid #dde2da;border-radius:12px;padding:1.25rem}
h1{font-size:1.15rem;margin:0 0 .75rem}
.btn{display:block;box-sizing:border-box;width:100%;min-height:44px;line-height:44px;padding:0 1rem;background:#1f6b4a;color:#fff!important;text-decoration:none;border-radius:10px;font-family:system-ui,sans-serif;font-size:1rem;font-weight:600;text-align:center}
@media (min-width:768px){.btn{display:inline-block;width:auto;min-width:12rem}}
a.text-link{display:inline-flex;align-items:center;min-height:44px;color:#1f6b4a;font-size:1rem;text-decoration:underline;text-underline-offset:2px}
</style>
</head>
<body>
{$note}
{$idLine}
<div class="card">
<h1>{$safeSubject}</h1>
{$bodyHtml}
</div>
</body>
</html>
HTML;
    }

    private function toPlainPreview(
        ?string $subject,
        string $body,
        ?string $buttonLabel,
        ?string $buttonUrl,
    ): string {
        $lines = [];
        if ($subject !== null && $subject !== '') {
            $lines[] = 'Onderwerp: '.$subject;
            $lines[] = '';
        }

        $plainBody = preg_replace_callback(
            '/\[([^\]]+)\]\((https?:\/\/[^)]+)\)/',
            static function (array $m): string {
                return $m[1].":\n".$m[2];
            },
            $body,
        ) ?? $body;

        $lines[] = trim($plainBody);
        if (
            $buttonLabel !== null
            && $buttonUrl !== null
            && $buttonUrl !== ''
            && ! str_contains($plainBody, $buttonUrl)
        ) {
            $lines[] = '';
            $lines[] = $buttonLabel.':';
            $lines[] = $buttonUrl;
        }

        return implode("\n", $lines)."\n";
    }
}
