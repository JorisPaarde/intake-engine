<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\Contracts;

use App\Domains\Profielbeheer\DTOs\BusinessProfileLookupResult;

interface BusinessProfileLookupInterface
{
    /**
     * Zoekt een Google Bedrijfsprofiel op naam + adres.
     * Soft-fail: bij ontbrekende key of storing → null-achtig resultaat met status geen_profiel/unknown.
     */
    public function lookup(string $companyName, string $addressLine, string $city, ?string $postalCode = null): BusinessProfileLookupResult;
}
