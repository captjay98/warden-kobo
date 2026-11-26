<?php

declare(strict_types=1);

namespace App\Services\Listings;

/** One external/partner listing as ingested by `ListingFeedInterface` (design §5). Honest badge applied downstream. */
final readonly class ExternalListingDto
{
    public function __construct(
        public string $title,
        public string $sourceName,
        public string $sourceUrl,
        public string $state,
        public string $city,
        public ?string $neighborhood,
        public ?string $streetAddress,
        public ?int $bedrooms,
        public int $rentMinor,
        public int $agencyFeeMinor,
        public int $legalFeeMinor,
        public int $cautionMinor,
    ) {}
}
