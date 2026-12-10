<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Actions;

use App\Domains\Profielbeheer\Contracts\BusinessProfileLookupInterface;
use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Services\WebsiteContentExtractor;
use App\Domains\Profielbeheer\Services\WebsitePageFetcher;

final class DetectAndStoreBusinessProfile
{
    public function __construct(
        private readonly BusinessProfileLookupInterface $businessProfileLookup,
        private readonly ApplyProfielbeheerProfilePresence $applyProfilePresence,
        private readonly IngestWebsiteFixturesForCase $ingestWebsiteFixturesForCase,
        private readonly WebsitePageFetcher $websitePageFetcher,
        private readonly WebsiteContentExtractor $websiteContentExtractor,
    ) {}

    public function handle(ProfielbeheerCase $case): ProfielbeheerCase
    {
        $case->loadMissing('intake');
        $intake = $case->intake;

        $lookup = $this->businessProfileLookup->lookup(
            $case->company_name,
            (string) $intake->address_line,
            (string) $intake->address_city,
            is_string($intake->address_postal_code) ? $intake->address_postal_code : null,
        );

        $case->place_id = $lookup->placeId;
        $case->profile_lookup_raw = [
            ...$lookup->toArray(),
            'formatted_address' => $lookup->formattedAddress,
            'display_name' => $lookup->displayName,
        ];

        $this->applyProfilePresence->handle($case, $lookup->presence, $lookup->isClaimed);

        $websiteUrl = is_string($case->website_url) ? trim($case->website_url) : '';
        if ($websiteUrl !== '') {
            $host = (string) parse_url($websiteUrl, PHP_URL_HOST);
            if ($host !== '' && $this->websitePageFetcher->shouldUseFixtures($host)) {
                $slug = str_starts_with(strtolower($host), 'www.')
                    ? substr(strtolower($host), 4)
                    : strtolower($host);
                $this->ingestWebsiteFixturesForCase->handle($case, $slug);
            } else {
                $pages = $this->websitePageFetcher->fetch($websiteUrl);
                $case->website_pages = $pages;

                $extractPages = array_map(
                    static fn (array $page): array => [
                        'url' => $page['url'],
                        'html' => $page['html'],
                    ],
                    $pages,
                );
                $case->extraction_sources = $this->websiteContentExtractor->extract($extractPages);
                $case->save();
            }
        }

        return $case->fresh(['intake']) ?? $case;
    }
}
