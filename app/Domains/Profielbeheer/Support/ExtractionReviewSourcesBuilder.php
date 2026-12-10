<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Support;

/**
 * Zet geëxtraheerde sitedata om naar velden met bronvermelding voor klantcontrole.
 */
final class ExtractionReviewSourcesBuilder
{
    /**
     * @param  array<string, mixed>  $siteBundle  output van WebsiteFixtureCatalog::extractSiteBundle
     * @return array<string, mixed>
     */
    public function build(array $siteBundle): array
    {
        /** @var array<string, mixed> $aggregate */
        $aggregate = is_array($siteBundle['aggregate'] ?? null) ? $siteBundle['aggregate'] : [];
        /** @var array<string, mixed> $perFile */
        $perFile = is_array($siteBundle['per_file'] ?? null) ? $siteBundle['per_file'] : [];

        return [
            'reference_date' => '2026-11-29',
            'site' => $siteBundle['site'] ?? null,
            'fields' => [
                'phones' => $this->fieldWithSources('phones', $aggregate['phones'] ?? [], $perFile),
                'emails' => $this->fieldWithSources('emails', $aggregate['emails'] ?? [], $perFile),
                'work_area_cities' => $this->fieldWithSources('icon_list_texts', $aggregate['work_area_cities'] ?? [], $perFile, true),
                'brands' => $this->fieldWithSources('brands', $aggregate['brands'] ?? [], $perFile),
                'company_logo_url' => [
                    'value' => $aggregate['company_logo_url'] ?? null,
                    'sources' => $this->sourcesForKey('logo_urls', $perFile),
                ],
            ],
        ];
    }

    /**
     * @param  list<mixed>|mixed  $values
     * @param  array<string, mixed>  $perFile
     * @return array{value: mixed, sources: list<array<string, string>>}
     */
    private function fieldWithSources(string $key, mixed $values, array $perFile, bool $isDerivedFromIcons = false): array
    {
        $list = is_array($values) ? array_values($values) : ($values !== null ? [$values] : []);

        return [
            'value' => $list,
            'sources' => $isDerivedFromIcons
                ? $this->sourcesForKey('icon_list_texts', $perFile)
                : $this->sourcesForKey($key, $perFile),
        ];
    }

    /**
     * @param  array<string, mixed>  $perFile
     * @return list<array<string, string>>
     */
    private function sourcesForKey(string $key, array $perFile): array
    {
        $sources = [];
        foreach ($perFile as $file => $row) {
            if (! is_array($row)) {
                continue;
            }
            $values = $row[$key] ?? null;
            if (! is_array($values) || $values === []) {
                continue;
            }
            $sources[] = [
                'kind' => 'website_fixture',
                'page' => (string) $file,
                'url' => is_string($row['source_url'] ?? null) ? $row['source_url'] : '',
            ];
        }

        return $sources;
    }
}
