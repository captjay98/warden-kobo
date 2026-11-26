<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/** A hold may only be placed on an `available` listing (MG-R3.4). */
final class ListingNotAvailableException extends RuntimeException
{
    public static function forId(int $listingId): self
    {
        return new self("Listing {$listingId} is not available for a hold.");
    }
}
