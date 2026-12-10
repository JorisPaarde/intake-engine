<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Haalt tot maximaal 10 HTML-pagina's van een klantwebsite op.
 * Voor bekende fixture-hosts worden lokale HTML-bestanden gebruikt (Http::fake blijft bruikbaar voor andere hosts).
 */
final class WebsitePageFetcher
{
    /**
     * @return list<array{
     *     url: string,
     *     content_type: string,
     *     html: string,
     *     fetched_at: string,
     *     source: string
     * }>
     */
    public function fetch(string $websiteUrl): array
    {
        $websiteUrl = $this->normalizeUrl($websiteUrl);
        if ($websiteUrl === '') {
            return [];
        }

        $host = parse_url($websiteUrl, PHP_URL_HOST);
        if (! is_string($host) || $host === '') {
            return [];
        }

        if ($this->shouldUseFixtures($host)) {
            return $this->fetchFromFixtures($host);
        }

        return $this->fetchLive($websiteUrl);
    }

    public function shouldUseFixtures(string $host): bool
    {
        $host = strtolower($host);

        return in_array($host, array_map('strtolower', (array) config('profielbeheer.fixture_hosts', [])), true);
    }

    /**
     * @return list<array{url: string, path: string|null, text: string, content_type: string, html: string, fetched_at: string, source: string, file?: string|null}>
     */
    public function fromFixtures(string $siteKey): array
    {
        $pages = $this->fetchFromFixtures($siteKey);

        return array_map(static function (array $page): array {
            $html = $page['html'];

            return [
                'url' => $page['url'],
                'path' => $page['path'],
                'file' => $page['file'],
                'content_type' => $page['content_type'],
                'html' => $html,
                'fetched_at' => $page['fetched_at'],
                'source' => $page['source'],
                'text' => trim(preg_replace('/\s+/u', ' ', strip_tags($html)) ?? ''),
            ];
        }, $pages);
    }

    /**
     * @return list<array{url: string, path: string, file: string, content_type: string, html: string, fetched_at: string, source: string}>
     */
    private function fetchFromFixtures(string $host): array
    {
        $siteKey = str_starts_with($host, 'www.') ? substr($host, 4) : $host;
        $baseDir = rtrim((string) config('profielbeheer.fixtures_root', config('profielbeheer.fixtures_path')), '/\\').'/'.$siteKey;
        $manifestPath = $baseDir.'/manifest.json';

        if (! File::isFile($manifestPath)) {
            return [];
        }

        $manifest = json_decode((string) File::get($manifestPath), true);
        if (! is_array($manifest)) {
            return [];
        }

        $max = max(1, (int) config('profielbeheer.max_website_pages', 10));
        $pages = [];
        $fetchedAt = now()->toIso8601String();

        foreach ($manifest['files'] ?? [] as $entry) {
            if (count($pages) >= $max) {
                break;
            }
            if (! is_array($entry)) {
                continue;
            }

            $contentType = is_string($entry['content_type'] ?? null) ? $entry['content_type'] : 'text/html';
            if (! str_contains($contentType, 'html')) {
                continue;
            }

            $file = is_string($entry['file'] ?? null) ? $entry['file'] : null;
            $sourceUrl = is_string($entry['source_url'] ?? null) ? $entry['source_url'] : null;
            if ($file === null || $sourceUrl === null) {
                continue;
            }

            $path = $baseDir.'/'.$file;
            if (! File::isFile($path)) {
                continue;
            }

            $pages[] = [
                'url' => $sourceUrl,
                'path' => $path,
                'file' => $file,
                'content_type' => $contentType,
                'html' => (string) File::get($path),
                'fetched_at' => $fetchedAt,
                'source' => 'fixture',
            ];
        }

        return $pages;
    }

    /**
     * @return list<array{url: string, content_type: string, html: string, fetched_at: string, source: string}>
     */
    private function fetchLive(string $websiteUrl): array
    {
        $max = max(1, (int) config('profielbeheer.max_website_pages', 10));
        $timeout = max(3, (int) config('profielbeheer.website_fetch_timeout_seconds', 12));
        $discovered = $this->discoverUrls($websiteUrl, $timeout);
        $pages = [];

        foreach (array_slice($discovered, 0, $max) as $url) {
            try {
                $response = Http::timeout($timeout)
                    ->withHeaders(['User-Agent' => 'IntakeEngine-Profielbeheer/1.0 (+https://intake-engine.nl)'])
                    ->get($url);

                if (! $response->successful()) {
                    continue;
                }

                $body = $response->body();
                if ($body === '' || ! $this->looksLikeHtml($body)) {
                    continue;
                }

                $contentType = trim($response->header('Content-Type'));
                $pages[] = [
                    'url' => $url,
                    'content_type' => $contentType !== '' ? $contentType : 'text/html',
                    'html' => $body,
                    'fetched_at' => now()->toIso8601String(),
                    'source' => 'http',
                ];
            } catch (Throwable) {
                continue;
            }
        }

        return $pages;
    }

    /**
     * @return list<string>
     */
    private function discoverUrls(string $startUrl, int $timeout): array
    {
        $host = (string) parse_url($startUrl, PHP_URL_HOST);
        $scheme = (string) parse_url($startUrl, PHP_URL_SCHEME);
        if ($scheme === '') {
            $scheme = 'https';
        }

        $queue = [$this->normalizeUrl($startUrl)];
        $seen = [];
        $out = [];

        while ($queue !== [] && count($out) < max(1, (int) config('profielbeheer.max_website_pages', 10)) * 3) {
            $url = array_shift($queue);
            if (isset($seen[$url])) {
                continue;
            }
            $seen[$url] = true;

            try {
                $response = Http::timeout($timeout)
                    ->withHeaders(['User-Agent' => 'IntakeEngine-Profielbeheer/1.0 (+https://intake-engine.nl)'])
                    ->get($url);
            } catch (Throwable) {
                continue;
            }

            if (! $response->successful()) {
                continue;
            }

            $body = $response->body();
            if ($this->looksLikeHtml($body)) {
                $out[] = $url;
            }

            if (str_ends_with(strtolower($url), '.xml') || str_contains((string) $response->header('Content-Type'), 'xml')) {
                foreach ($this->urlsFromSitemap($body, $scheme, $host) as $sitemapUrl) {
                    if (! isset($seen[$sitemapUrl])) {
                        $queue[] = $sitemapUrl;
                    }
                }

                continue;
            }

            foreach ($this->urlsFromHtml($body, $scheme, $host) as $link) {
                if (! isset($seen[$link])) {
                    $queue[] = $link;
                }
            }
        }

        return array_values(array_unique($this->prioritizeUrls($out, $startUrl)));
    }

    /**
     * @param  list<string>  $urls
     * @return list<string>
     */
    private function prioritizeUrls(array $urls, string $preferredHome): array
    {
        $homeHost = parse_url($preferredHome, PHP_URL_HOST);
        $scored = [];

        foreach ($urls as $url) {
            if (parse_url($url, PHP_URL_HOST) !== $homeHost) {
                continue;
            }

            $path = strtolower((string) parse_url($url, PHP_URL_PATH));
            $score = 10;
            if ($path === '/' || $path === '') {
                $score = 100;
            } elseif (str_contains($path, 'contact') || str_contains($path, 'afspraak')) {
                $score = 90;
            } elseif (str_contains($path, 'over') || str_contains($path, 'about')) {
                $score = 80;
            } elseif (str_contains($path, 'dienst') || str_contains($path, 'service') || str_contains($path, 'product')) {
                $score = 70;
            }

            $scored[] = ['url' => $url, 'score' => $score];
        }

        usort($scored, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        return array_map(static fn (array $row): string => $row['url'], $scored);
    }

    /**
     * @return list<string>
     */
    private function urlsFromSitemap(string $xml, string $scheme, string $host): array
    {
        $urls = [];
        if (preg_match_all('#<loc>([^<]+)</loc>#i', $xml, $matches) !== false) {
            foreach ($matches[1] as $loc) {
                $normalized = $this->normalizeUrl(html_entity_decode(trim($loc)));
                if ($normalized !== '' && parse_url($normalized, PHP_URL_HOST) === $host) {
                    $urls[] = $normalized;
                }
            }
        }

        return $urls;
    }

    /**
     * @return list<string>
     */
    private function urlsFromHtml(string $html, string $scheme, string $host): array
    {
        $urls = [];
        if (preg_match_all('#href=["\']([^"\']+)#i', $html, $matches) === false) {
            return [];
        }

        foreach ($matches[1] as $href) {
            $href = trim(html_entity_decode($href));
            if ($href === '' || str_starts_with($href, '#') || str_starts_with($href, 'mailto:') || str_starts_with($href, 'tel:')) {
                continue;
            }

            if (str_starts_with($href, '//')) {
                $href = $scheme.':'.$href;
            } elseif (str_starts_with($href, '/')) {
                $href = $scheme.'://'.$host.$href;
            } elseif (! preg_match('#^https?://#i', $href)) {
                continue;
            }

            $normalized = $this->normalizeUrl($href);
            if ($normalized !== '' && parse_url($normalized, PHP_URL_HOST) === $host) {
                $urls[] = $normalized;
            }
        }

        return $urls;
    }

    private function looksLikeHtml(string $body): bool
    {
        return str_contains(strtolower($body), '<html') || str_contains(strtolower($body), '<body');
    }

    private function normalizeUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }

        if (! preg_match('#^https?://#i', $url)) {
            $url = 'https://'.$url;
        }

        $parts = parse_url($url);
        if (! is_array($parts) || ! isset($parts['host'])) {
            return '';
        }

        $scheme = isset($parts['scheme']) ? strtolower($parts['scheme']) : 'https';
        $host = strtolower($parts['host']);
        $path = $parts['path'] ?? '/';
        if ($path === '') {
            $path = '/';
        }

        $query = isset($parts['query']) ? '?'.$parts['query'] : '';

        return $scheme.'://'.$host.$path.$query;
    }
}
