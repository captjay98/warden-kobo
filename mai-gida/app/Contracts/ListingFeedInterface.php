<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Services\Listings\ExternalListingDto;

/**
 * The external listing bridge (design §5, MG-R3.5): a partner portal feed ingests as
 * `ExternalListingDto`s, honestly badged `external_unverified` by the importer.
 */
interface ListingFeedInterface
{
    /** @return list<ExternalListingDto> */
    public function fetch(?string $city = null): array;
}
