<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Services;

/**
 * Eenvoudige HTML-extractie voor profielbeheer (geen LLM): telefoon, mail, merken, werkgebied-hints.
 */
final class WebsiteContentExtractor
{
    /**
     * @param  list<array{url: string, html: string}>  $pages
     * @return array<string, mixed>
     */
    public function extract(array $pages): array
    {
        $fields = [
            'phones' => [],
            'emails' => [],
            'brands' => [],
            'work_area_cities' => [],
            'guarantee_snippets' => [],
        ];

        foreach ($pages as $page) {
            $url = $page['url'];
            $html = $page['html'];
            if ($url === '' || $html === '') {
                continue;
            }

            $text = $this->htmlToText($html);
            if ($text === '') {
                continue;
            }

            foreach ($this->matchPhones($text) as $phone) {
                $fields['phones'][] = $this->sourceRow($phone, $url, $text, $phone);
            }

            foreach ($this->matchEmails($text) as $email) {
                $fields['emails'][] = $this->sourceRow($email, $url, $text, $email);
            }

            foreach ($this->matchBrands($html, $text) as $brand) {
                $fields['brands'][] = $this->sourceRow($brand, $url, $text, $brand);
            }

            foreach ($this->matchWorkAreaTokens($text) as $city) {
                $fields['work_area_cities'][] = $this->sourceRow($city, $url, $text, $city);
            }

            foreach ($this->matchGuaranteeLines($text) as $line) {
                $fields['guarantee_snippets'][] = $this->sourceRow($line, $url, $text, $line);
            }
        }

        foreach ($fields as $key => $rows) {
            $fields[$key] = $this->dedupeRows($rows);
        }

        return [
            'fields' => $fields,
            'aggregated_at' => now()->toIso8601String(),
        ];
    }

    /**
     * @return array{value: string, sources: list<array{url: string, quote: string}>}
     */
    private function sourceRow(string $value, string $url, string $text, string $needle): array
    {
        return [
            'value' => $value,
            'sources' => [
                [
                    'url' => $url,
                    'quote' => $this->quoteAround($text, $needle),
                ],
            ],
        ];
    }

    /**
     * @param  list<array{value: string, sources: list<array{url: string, quote: string}>}>  $rows
     * @return list<array{value: string, sources: list<array{url: string, quote: string}>}>
     */
    private function dedupeRows(array $rows): array
    {
        $byValue = [];
        foreach ($rows as $row) {
            $value = strtolower(trim($row['value']));
            if ($value === '') {
                continue;
            }
            if (! isset($byValue[$value])) {
                $byValue[$value] = $row;

                continue;
            }

            $byValue[$value]['sources'] = array_values(array_unique(
                array_merge($byValue[$value]['sources'], $row['sources']),
                SORT_REGULAR,
            ));
        }

        return array_values($byValue);
    }

    private function htmlToText(string $html): string
    {
        $html = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', ' ', $html) ?? $html;
        $text = strip_tags($html);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }

    /**
     * @return list<string>
     */
    private function matchPhones(string $text): array
    {
        if (preg_match_all('/(?:\+31|0)\s?[1-9](?:[\s\-]?\d){8}/', $text, $matches) === false) {
            return [];
        }

        return array_values(array_unique(array_map(static fn (string $v): string => preg_replace('/\s+/', ' ', trim($v)) ?? $v, $matches[0])));
    }

    /**
     * @return list<string>
     */
    private function matchEmails(string $text): array
    {
        if (preg_match_all('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $text, $matches) === false) {
            return [];
        }

        return array_values(array_unique(array_map('strtolower', $matches[0])));
    }

    /**
     * @return list<string>
     */
    private function matchBrands(string $html, string $text): array
    {
        $brands = [];
        $needles = ['daikin', 'mitsubishi', 'lg', 'haier', 'vaillant', 'valliant'];
        $haystack = strtolower($text.' '.$html);

        foreach ($needles as $brand) {
            if (str_contains($haystack, $brand)) {
                $brands[] = ucfirst($brand === 'lg' ? 'LG' : $brand);
            }
        }

        return array_values(array_unique($brands));
    }

    /**
     * @return list<string>
     */
    private function matchWorkAreaTokens(string $text): array
    {
        $cities = [];
        if (preg_match_all('/\b(Amsterdam|Haarlem|Utrecht|Rotterdam|Bussum|Naarden|Weesp|Muiden|Muiderberg|Almere|Hilversum)\b/u', $text, $matches) !== false) {
            $cities = $matches[1];
        }

        if (str_contains($text, 'Gooi') || str_contains($text, '’t Gooi') || str_contains($text, "'t Gooi")) {
            $cities[] = '’t Gooi';
        }

        return array_values(array_unique($cities));
    }

    /**
     * @return list<string>
     */
    private function matchGuaranteeLines(string $text): array
    {
        $lines = [];
        if (preg_match_all('/[^.]{0,80}\bgarantie\b[^.]{0,80}\./ui', $text, $matches) !== false) {
            foreach ($matches[0] as $line) {
                $trimmed = trim($line);
                if (mb_strlen($trimmed) >= 20) {
                    $lines[] = $trimmed;
                }
            }
        }

        return array_slice(array_values(array_unique($lines)), 0, 5);
    }

    private function quoteAround(string $text, string $needle, int $radius = 90): string
    {
        $pos = mb_stripos($text, $needle);
        if ($pos === false) {
            return mb_substr($text, 0, min(mb_strlen($text), $radius * 2));
        }

        $start = max(0, $pos - $radius);
        $length = min(mb_strlen($text) - $start, mb_strlen($needle) + ($radius * 2));

        return trim(mb_substr($text, $start, $length));
    }
}
