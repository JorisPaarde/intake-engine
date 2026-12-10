<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Support;

/**
 * Hand-verificeerbare snippets uit HTML (zelfde regels als tests/fixtures/.../extract_hand_reference.py).
 */
final class WebsiteHtmlExtractor
{
    /**
     * @return array{
     *   phones: list<string>,
     *   emails: list<string>,
     *   icon_list_texts: list<string>,
     *   logo_urls: list<string>,
     *   logo_alts: list<string>,
     *   guarantee_snippets: list<string>,
     *   brands: list<string>
     * }
     */
    public function extractFromHtml(string $filename, string $html, string $sourceUrl = ''): array
    {
        $phones = [];
        if (preg_match_all('/href=["\']tel:([^"\']+)["\']/i', $html, $telMatches)) {
            foreach ($telMatches[1] as $raw) {
                $phones[] = html_entity_decode(trim((string) $raw), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
        }

        $emails = [];
        if (preg_match_all('/href=["\']mailto:([^"\']+)["\']/i', $html, $mailMatches)) {
            foreach ($mailMatches[1] as $raw) {
                $emails[] = html_entity_decode(explode('?', (string) $raw)[0], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
        }
        if (preg_match_all('/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/', $html, $inlineMail)) {
            foreach ($inlineMail[0] as $raw) {
                $emails[] = (string) $raw;
            }
        }

        $logoUrls = [];
        $logoAlts = [];
        if (preg_match_all('/<img[^>]+src=["\']([^"\']*logo[^"\']*)["\'][^>]*(?:alt=["\']([^"\']*)["\'])?/i', $html, $imgMatches, PREG_SET_ORDER)) {
            foreach ($imgMatches as $match) {
                $logoUrls[] = html_entity_decode(trim((string) $match[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if (! empty($match[2])) {
                    $logoAlts[] = html_entity_decode(trim((string) $match[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                }
            }
        }
        if (preg_match_all('/<link[^>]+rel=["\'](?:icon|apple-touch-icon)["\'][^>]+href=["\']([^"\']+)["\']/i', $html, $linkMatches)) {
            foreach ($linkMatches[1] as $raw) {
                $logoUrls[] = html_entity_decode(trim((string) $raw), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
        }
        if (preg_match_all('/background-image:\s*url\(["\']?([^"\')\s]*logo[^"\')\s]*)["\']?\)/i', $html, $cssMatches)) {
            foreach ($cssMatches[1] as $raw) {
                $logoUrls[] = html_entity_decode(trim((string) $raw), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
        }

        $iconListTexts = [];
        if (preg_match_all('/<span class="elementor-icon-list-text">([^<]+)<\/span>/i', $html, $iconMatches)) {
            foreach ($iconMatches[1] as $raw) {
                $iconListTexts[] = html_entity_decode(trim((string) $raw), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
        }

        $guaranteeSnippets = [];
        if (preg_match_all('/<p[^>]*>([^<]*garantie[^<]*)<\/p>/i', $html, $pMatches)) {
            foreach ($pMatches[1] as $raw) {
                $snippet = $this->stripTags((string) $raw);
                if ($snippet !== '') {
                    $guaranteeSnippets[] = $snippet;
                }
            }
        }
        if ($guaranteeSnippets === [] && preg_match_all('/.{0,120}garantie.{0,120}/ius', $html, $wideMatches)) {
            foreach ($wideMatches[0] as $raw) {
                $snippet = $this->stripTags((string) $raw);
                if ($snippet !== '' && strlen($snippet) >= 8 && stripos($snippet, 'garantie') !== false) {
                    $guaranteeSnippets[] = $snippet;
                }
            }
        }

        $brands = [];
        if (str_starts_with($filename, 'product-')) {
            if (preg_match('#/product/([a-z0-9-]+)/#i', $sourceUrl, $slugMatch)) {
                $brands[] = str_replace('-', ' ', str_replace('-airco', '', $slugMatch[1]));
            }
            if (preg_match('/<title>([^<]+)<\/title>/i', $html, $titleMatch)) {
                $brands[] = $this->stripTags($titleMatch[1]);
            }
        }

        return [
            'phones' => $this->uniqueSorted($phones),
            'emails' => $this->uniqueSorted($emails),
            'icon_list_texts' => $this->uniqueSorted($iconListTexts),
            'logo_urls' => $this->uniqueSorted($logoUrls),
            'logo_alts' => $this->uniqueSorted($logoAlts),
            'guarantee_snippets' => array_slice($this->uniqueSorted($guaranteeSnippets), 0, 25),
            'brands' => $this->uniqueSorted($brands),
        ];
    }

    /**
     * @param  list<string>  $iconTexts
     * @return list<string>
     */
    public function guessWorkAreaCities(array $iconTexts): array
    {
        $skipPrefixes = ['adres:', 'postcode:', 'plaats:', 'email:', 'kvk:'];
        $cities = [];

        foreach ($iconTexts as $text) {
            $lower = mb_strtolower($text);
            foreach ($skipPrefixes as $prefix) {
                if (str_starts_with($lower, $prefix)) {
                    continue 2;
                }
            }
            if (str_contains($text, '@') || preg_match('/\d{3,}/', $text)) {
                continue;
            }
            if (mb_strlen($text) > 40) {
                continue;
            }
            $cities[] = $text;
        }

        return $this->uniqueSorted($cities);
    }

    /**
     * @param  list<string>  $items
     * @return list<string>
     */
    public function uniqueSorted(array $items): array
    {
        $seen = [];
        $out = [];
        foreach ($items as $item) {
            $key = trim((string) $item);
            if ($key === '') {
                continue;
            }
            $fold = mb_strtolower($key);
            if (isset($seen[$fold])) {
                continue;
            }
            $seen[$fold] = true;
            $out[] = $key;
        }

        usort($out, static fn (string $a, string $b): int => strcasecmp($a, $b));

        return $out;
    }

    private function stripTags(string $html): string
    {
        $text = preg_replace('/<[^>]+>/', ' ', $html) ?? $html;
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }
}
