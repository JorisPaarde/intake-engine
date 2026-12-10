<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Support;

use RuntimeException;

final class WebsiteFixtureCatalog
{
    public function __construct(
        private readonly WebsiteHtmlExtractor $extractor,
    ) {}

    public function fixtureDirectory(string $slug): string
    {
        $root = rtrim((string) config('profielbeheer.fixtures_path'), '/\\');
        $path = $root.'/'.$slug;
        if (! is_dir($path)) {
            throw new RuntimeException("Fixture-map ontbreekt: {$path}");
        }

        return $path;
    }

    /**
     * @return list<array{path: string, file: string, source_url: string}>
     */
    public function listHtmlPages(string $slug): array
    {
        $dir = $this->fixtureDirectory($slug);
        $manifest = $this->manifestUrls($dir);

        $pages = [];
        foreach (glob($dir.'/*.html') ?: [] as $absolute) {
            $file = basename($absolute);
            $pages[] = [
                'path' => $absolute,
                'file' => $file,
                'source_url' => $manifest[$file] ?? '',
            ];
        }

        usort($pages, static fn (array $a, array $b): int => strcmp($a['file'], $b['file']));

        return $pages;
    }

    /**
     * @return array<string, mixed>
     */
    public function extractSiteBundle(string $slug): array
    {
        $dir = $this->fixtureDirectory($slug);
        $manifest = $this->manifestUrls($dir);
        $perFile = [];
        $aggregate = [
            'phones' => [],
            'emails' => [],
            'work_area_cities' => [],
            'brands' => [],
            'logo_urls' => [],
            'guarantee_snippets' => [],
        ];

        foreach ($this->listHtmlPages($slug) as $page) {
            $html = file_get_contents($page['path']);
            if (! is_string($html)) {
                continue;
            }
            $extracted = $this->extractor->extractFromHtml($page['file'], $html, $page['source_url']);
            $perFile[$page['file']] = ['source_url' => $page['source_url'], ...$extracted];

            $aggregate['phones'] = [...$aggregate['phones'], ...$extracted['phones']];
            $aggregate['emails'] = [...$aggregate['emails'], ...$extracted['emails']];
            $aggregate['brands'] = [...$aggregate['brands'], ...$extracted['brands']];
            $aggregate['logo_urls'] = [...$aggregate['logo_urls'], ...$extracted['logo_urls']];
            $aggregate['guarantee_snippets'] = [...$aggregate['guarantee_snippets'], ...$extracted['guarantee_snippets']];
            $aggregate['work_area_cities'] = [
                ...$aggregate['work_area_cities'],
                ...$this->extractor->guessWorkAreaCities($extracted['icon_list_texts']),
            ];
        }

        $homeIcons = $perFile['home.html']['icon_list_texts'] ?? [];
        $workFromHome = $this->extractor->guessWorkAreaCities($homeIcons);
        if ($workFromHome !== []) {
            $aggregate['work_area_cities'] = $workFromHome;
        }

        $logoUrls = $this->extractor->uniqueSorted($aggregate['logo_urls']);
        $companyLogo = null;
        foreach ($logoUrls as $url) {
            if (stripos($url, 'logo-geen-achtergrond') !== false && stripos($url, '-100x100') === false) {
                $companyLogo = $url;
                break;
            }
        }

        return [
            'site' => $slug,
            'extracted_from' => array_keys($perFile),
            'aggregate' => [
                'phones' => $this->extractor->uniqueSorted($aggregate['phones']),
                'emails' => $this->extractor->uniqueSorted($aggregate['emails']),
                'work_area_cities' => $this->extractor->uniqueSorted($aggregate['work_area_cities']),
                'brands' => $this->extractor->uniqueSorted($aggregate['brands']),
                'logo_urls' => $logoUrls,
                'company_logo_url' => $companyLogo,
                'guarantee_snippets' => array_slice($this->extractor->uniqueSorted($aggregate['guarantee_snippets']), 0, 30),
            ],
            'per_file' => $perFile,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function manifestUrls(string $dir): array
    {
        $manifestPath = $dir.'/manifest.json';
        if (! is_file($manifestPath)) {
            return [];
        }

        $data = json_decode((string) file_get_contents($manifestPath), true);
        if (! is_array($data)) {
            return [];
        }

        $map = [];
        foreach ($data['files'] ?? [] as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $file = $entry['file'] ?? null;
            $url = $entry['source_url'] ?? null;
            if (is_string($file) && is_string($url)) {
                $map[$file] = $url;
            }
        }

        return $map;
    }
}
