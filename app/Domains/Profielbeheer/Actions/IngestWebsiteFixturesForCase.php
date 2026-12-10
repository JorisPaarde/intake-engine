<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Actions;

use App\Domains\Profielbeheer\Models\ProfielbeheerCase;
use App\Domains\Profielbeheer\Support\ExtractionReviewSourcesBuilder;
use App\Domains\Profielbeheer\Support\WebsiteFixtureCatalog;

final class IngestWebsiteFixturesForCase
{
    public function __construct(
        private readonly WebsiteFixtureCatalog $catalog,
        private readonly ExtractionReviewSourcesBuilder $reviewSourcesBuilder,
    ) {}

    public function handle(ProfielbeheerCase $case, string $fixtureSlug): ProfielbeheerCase
    {
        $bundle = $this->catalog->extractSiteBundle($fixtureSlug);
        $pages = [];
        foreach ($this->catalog->listHtmlPages($fixtureSlug) as $page) {
            $pages[] = [
                'file' => $page['file'],
                'source_url' => $page['source_url'],
                'kind' => str_starts_with($page['file'], 'product-') ? 'product' : 'page',
            ];
        }

        $case->website_pages = $pages;
        $case->extraction_sources = $this->reviewSourcesBuilder->build($bundle);
        $case->save();

        return $case->fresh() ?? $case;
    }
}
