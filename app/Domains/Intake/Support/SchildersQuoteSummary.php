<?php

declare(strict_types=1);

namespace App\Domains\Intake\Support;

use App\Domains\Intake\Models\Intake;
use App\Domains\Intake\Services\InstallerPhotoGalleryBuilder;

/**
 * Kopieerbare platte-tekstsamenvatting van een schildersopname voor de offerte (BL-186, K2).
 *
 * Bevat adres/klant, de antwoorden van de klant per vraag (“Label: antwoord”, met optielabels
 * zoals de werkplek ze toont) en een telling van de foto’s per onderwerp. Geen bestandsnamen of
 * URL’s (geen tokens in de tekst).
 */
final class SchildersQuoteSummary
{
    public function __construct(
        private readonly InstallerPhotoGalleryBuilder $photoGalleryBuilder,
    ) {}

    public function build(Intake $intake): string
    {
        $intake->loadMissing(['review']);

        $lines = [];
        $lines[] = SurveyTemplates::requestSummaryNoun(SurveyTemplates::SCHILDERS)
            .' voor '.$intake->fullAddress().'.';

        $customerLine = $this->contactLine($intake);
        if ($customerLine !== '') {
            $lines[] = $customerLine;
        }

        $answerLines = $this->answerLines($intake);
        if ($answerLines !== []) {
            $lines[] = '';
            $lines[] = 'Antwoorden van de klant';
            foreach ($answerLines as $answerLine) {
                $lines[] = $answerLine;
            }
        }

        $photoLines = $this->photoLines($intake);
        $lines[] = '';
        if ($photoLines === []) {
            $lines[] = 'Foto’s: nog geen foto’s.';
        } else {
            foreach ($photoLines as $photoLine) {
                $lines[] = $photoLine;
            }
        }

        $reviewSummary = $intake->review?->summary;
        if (is_string($reviewSummary) && trim($reviewSummary) !== '') {
            $lines[] = '';
            $lines[] = 'Notitie: '.$this->flatten($reviewSummary);
        }

        return implode("\n", $lines);
    }

    private function contactLine(Intake $intake): string
    {
        $parts = [];

        if (is_string($intake->customer_name) && trim($intake->customer_name) !== '') {
            $parts[] = 'Klant: '.trim($intake->customer_name);
        }
        if (is_string($intake->customer_email) && trim($intake->customer_email) !== '') {
            $parts[] = trim($intake->customer_email);
        }
        if (is_string($intake->customer_phone) && trim($intake->customer_phone) !== '') {
            $parts[] = trim($intake->customer_phone);
        }

        return implode(' · ', $parts);
    }

    /**
     * @return list<string>
     */
    private function answerLines(Intake $intake): array
    {
        $lines = [];

        foreach (CustomerAnswerBlocks::forIntake($intake) as $block) {
            $heading = trim($block['heading']);
            if ($heading !== '') {
                $lines[] = $heading;
            }

            foreach ($block['items'] as $item) {
                $lines[] = '- '.$item['label'].': '.$this->flatten($item['value']);
            }
        }

        return $lines;
    }

    /**
     * @return list<string>
     */
    private function photoLines(Intake $intake): array
    {
        $perGroup = [];
        $total = 0;

        foreach ($this->photoGalleryBuilder->handle($intake) as $group) {
            $count = 0;
            foreach ($group['uploads'] as $item) {
                if (($item['superseded'] ?? false) === true) {
                    continue;
                }
                $count++;
            }

            if ($count === 0) {
                continue;
            }

            $total += $count;
            $perGroup[] = '- '.$group['heading'].': '.$count.' '.($count === 1 ? 'foto' : 'foto’s');
        }

        if ($total === 0) {
            return [];
        }

        return array_merge(
            ['Foto’s: '.$total.' in het dossier'],
            $perGroup,
        );
    }

    private function flatten(string $value): string
    {
        $flat = preg_replace('/\s+/u', ' ', $value) ?? $value;
        $flat = preg_replace('/\bm2\b/u', 'm²', $flat) ?? $flat;

        return trim($flat);
    }
}
