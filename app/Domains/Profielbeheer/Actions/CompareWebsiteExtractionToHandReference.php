<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Actions;

use App\Domains\Profielbeheer\Support\WebsiteFixtureCatalog;
use RuntimeException;

final class CompareWebsiteExtractionToHandReference
{
    public function __construct(
        private readonly WebsiteFixtureCatalog $catalog,
    ) {}

    /**
     * @return list<string> diffs (leeg = gelijk)
     */
    public function handle(string $fixtureSlug): array
    {
        $dir = $this->catalog->fixtureDirectory($fixtureSlug);
        $referencePath = $dir.'/hand-reference.json';
        if (! is_file($referencePath)) {
            throw new RuntimeException("hand-reference.json ontbreekt in {$dir}");
        }

        $reference = json_decode((string) file_get_contents($referencePath), true);
        if (! is_array($reference)) {
            throw new RuntimeException('hand-reference.json is ongeldig.');
        }

        $actual = $this->catalog->extractSiteBundle($fixtureSlug);
        $diffs = [];

        $refAgg = is_array($reference['aggregate'] ?? null) ? $reference['aggregate'] : [];
        $actAgg = is_array($actual['aggregate'] ?? null) ? $actual['aggregate'] : [];

        foreach (['phones', 'emails', 'work_area_cities', 'brands', 'logo_urls', 'guarantee_snippets'] as $key) {
            $diffs = [...$diffs, ...$this->diffList($key, $refAgg[$key] ?? [], $actAgg[$key] ?? [])];
        }

        $refLogo = $refAgg['company_logo_url'] ?? null;
        $actLogo = $actAgg['company_logo_url'] ?? null;
        if ($refLogo !== $actLogo) {
            $diffs[] = 'company_logo_url: verwacht '.json_encode($refLogo).' kreeg '.json_encode($actLogo);
        }

        return $diffs;
    }

    /**
     * @return list<string>
     */
    private function diffList(string $key, mixed $expected, mixed $actual): array
    {
        $exp = $this->normalizeList($expected);
        $act = $this->normalizeList($actual);
        if ($exp === $act) {
            return [];
        }

        return ["aggregate.{$key}: verwacht ".json_encode($exp).' kreeg '.json_encode($act)];
    }

    /**
     * @return list<string>
     */
    private function normalizeList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $items = array_map(static fn ($v): string => (string) $v, array_values($value));
        sort($items, SORT_FLAG_CASE | SORT_STRING);

        return $items;
    }
}
