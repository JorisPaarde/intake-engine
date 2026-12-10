<?php

declare(strict_types=1);

namespace App\Console\Commands\Profielbeheer;

use App\Domains\Profielbeheer\Services\WebsitePageFetcher;
use App\Domains\Profielbeheer\Support\WebsiteHtmlExtractor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

final class ExtractCompareCommand extends Command
{
    protected $signature = 'profielbeheer:extract-compare {--live : Haal live pagina’s op i.p.v. fixtures}';

    protected $description = 'Vergelijk extractie met handmatige referentie (29 nov 2026).';

    /** @var array<string, mixed> */
    private array $expected = [
        'contact_phone' => '+31 6 15004360',
        'whatsapp' => 'wa.me/31615004360',
        'email' => 'elderenbos-installatietechniek@hotmail.com',
        'email_gone' => 'info@nuaircolatenplaatsen.nl',
        'opening_hours_on_site' => false,
        'work_area' => ['Weesp', 'Muiden', 'Muiderberg', 'Naarden', 'Bussum', 'Amsterdam', 'Haarlem', 'Gooi', 'Vechtstreek'],
        'work_area_not' => ['Hilversum'],
        'brands' => ['Vaillant', 'LG', 'Mitsubishi', 'Daikin', 'Haier'],
        'logo' => 'logo-geen-achtergrond.webp',
        'reviews_not_work_area' => ['Marieke de Boer'],
    ];

    public function handle(WebsitePageFetcher $fetcher, WebsiteHtmlExtractor $extractor): int
    {
        $live = (bool) $this->option('live');
        $pages = $live
            ? $fetcher->fetch('https://nuaircolatenplaatsen.nl')
            : $fetcher->fromFixtures('nuaircolatenplaatsen.nl');

        $corpus = '';
        $emails = [];
        $phones = [];
        $brands = [];
        $logos = [];
        $iconTexts = [];

        foreach ($pages as $page) {
            $corpus .= ' '.mb_strtolower((string) ($page['text'] ?? ''));
            $html = $page['html'];
            if ($html === '' && $live) {
                try {
                    $html = (string) Http::timeout(12)->get($page['url'])->body();
                } catch (\Throwable) {
                    $html = '';
                }
            }
            if ($html !== '') {
                $fileName = ($page['file'] ?? '') !== ''
                    ? (string) $page['file']
                    : basename((string) (parse_url($page['url'], PHP_URL_PATH) ?: 'page.html'));
                $bits = $extractor->extractFromHtml($fileName, $html, $page['url']);
                $emails = array_merge($emails, $bits['emails']);
                $phones = array_merge($phones, $bits['phones']);
                $brands = array_merge($brands, $bits['brands']);
                $logos = array_merge($logos, $bits['logo_urls']);
                $iconTexts = array_merge($iconTexts, $bits['icon_list_texts']);
            }
        }

        $emails = array_values(array_unique(array_map('strtolower', $emails)));
        $phones = array_values(array_unique($phones));
        $iconBlob = mb_strtolower(implode(' ', $iconTexts));

        $rows = [];
        $rows[] = $this->row('Telefoon', $this->expected['contact_phone'], $this->containsAny($phones, ['615004360', '15004360']) ? 'match' : 'missing');
        $rows[] = $this->row('WhatsApp', $this->expected['whatsapp'], str_contains($corpus, 'wa.me/31615004360') || str_contains($corpus, '15004360') ? 'match' : 'missing');
        $rows[] = $this->row('E-mail', $this->expected['email'], in_array(strtolower($this->expected['email']), $emails, true) ? 'match' : 'missing');
        $rows[] = $this->row('Oude info@ weg', 'niet op site', in_array('info@nuaircolatenplaatsen.nl', $emails, true) ? 'different' : 'match');
        $rows[] = $this->row('Openingstijden op site', 'afwezig', (str_contains($corpus, '08:00') && str_contains($corpus, '17:00')) ? 'different' : 'match');

        $areaHits = [];
        foreach ($this->expected['work_area'] as $city) {
            if (str_contains($iconBlob, mb_strtolower($city)) || str_contains($corpus, mb_strtolower($city))) {
                $areaHits[] = $city;
            }
        }
        $hilversum = str_contains($iconBlob, 'hilversum') || str_contains($corpus, 'hilversum');
        $rows[] = $this->row('Werkgebied', implode(', ', $areaHits), count($areaHits) >= 5 && ! $hilversum ? 'match' : ($hilversum ? 'different' : 'missing'));

        $brandHits = [];
        foreach ($this->expected['brands'] as $brand) {
            $needle = mb_strtolower($brand === 'Vaillant' ? 'vaillant' : $brand);
            $alt = $brand === 'Vaillant' ? 'valliant' : $needle;
            if (str_contains($corpus, $needle) || str_contains($corpus, $alt)) {
                $brandHits[] = $brand;
            }
        }
        $rows[] = $this->row('Merken', implode(', ', $brandHits), count($brandHits) >= 4 ? 'match' : 'missing');

        $logoOk = false;
        foreach ($logos as $logo) {
            if (str_contains($logo, $this->expected['logo'])) {
                $logoOk = true;
                break;
            }
        }
        $rows[] = $this->row('Logo', $this->expected['logo'], $logoOk ? 'match' : 'missing');

        $reviewLeak = false;
        foreach ($this->expected['reviews_not_work_area'] as $name) {
            // Reviews mogen in corpus, maar niet als enige werkgebied-bewijs in icon list.
            if (str_contains($iconBlob, mb_strtolower($name))) {
                $reviewLeak = true;
            }
        }
        $rows[] = $this->row('Geen reviews als werkgebied', 'Marieke niet in footer-lijst', $reviewLeak ? 'different' : 'match');

        $this->table(['Veld', 'Referentie 29 nov', 'Uitslag'], $rows);
        $this->comment($live ? 'Bron: live netwerk' : 'Bron: fixtures');

        return self::SUCCESS;
    }

    /**
     * @param  list<string>  $haystacks
     * @param  list<string>  $needles
     */
    private function containsAny(array $haystacks, array $needles): bool
    {
        $blob = implode(' ', $haystacks);
        foreach ($needles as $needle) {
            if (str_contains($blob, $needle)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function row(string $field, string $reference, string $result): array
    {
        return [$field, $reference, $result];
    }
}
