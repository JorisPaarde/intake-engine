<?php

declare(strict_types=1);

namespace App\Domains\Profielbeheer\DTOs;

use App\Domains\Profielbeheer\Enums\ProfilePresence;

final class BusinessProfileLookupResult
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public readonly ProfilePresence $presence,
        public readonly ?string $placeId = null,
        public readonly ?string $displayName = null,
        public readonly ?string $formattedAddress = null,
        public readonly ?bool $isClaimed = null,
        public readonly string $provider = 'null',
        public readonly ?string $note = null,
        public readonly array $raw = [],
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'presence' => $this->presence->value,
            'place_id' => $this->placeId,
            'display_name' => $this->displayName,
            'formatted_address' => $this->formattedAddress,
            'is_claimed' => $this->isClaimed,
            'provider' => $this->provider,
            'note' => $this->note,
        ];
    }
}
