<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domains\Profielbeheer\Contracts\BusinessProfileLookupInterface;
use App\Domains\Profielbeheer\Contracts\ClaimedFlagLookupInterface;
use App\Domains\Profielbeheer\Providers\DataForSeoClaimedFlagLookup;
use App\Domains\Profielbeheer\Providers\GooglePlacesBusinessProfileLookup;
use App\Domains\Profielbeheer\Providers\NullBusinessProfileLookup;
use App\Domains\Profielbeheer\Providers\NullClaimedFlagLookup;
use Illuminate\Support\ServiceProvider;

final class ProfielbeheerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ClaimedFlagLookupInterface::class, function (): ClaimedFlagLookupInterface {
            if (! (bool) config('services.dataforseo.enabled', false)) {
                return new NullClaimedFlagLookup;
            }

            return $this->app->make(DataForSeoClaimedFlagLookup::class);
        });

        $this->app->bind(BusinessProfileLookupInterface::class, function (): BusinessProfileLookupInterface {
            if (trim((string) config('services.google_places.api_key', '')) === '') {
                return new NullBusinessProfileLookup;
            }

            return $this->app->make(GooglePlacesBusinessProfileLookup::class);
        });
    }
}
