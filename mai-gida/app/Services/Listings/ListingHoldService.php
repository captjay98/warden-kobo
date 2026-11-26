<?php

declare(strict_types=1);

namespace App\Services\Listings;

use App\Enums\ListingStatus;
use App\Exceptions\ListingNotAvailableException;
use App\Models\Listing;

/**
 * MG-R3.4: an escrow hold funded on a Direct Listing atomically transitions
 * `listings.status` available -> held, and it reverts to `available` on cancel/refund.
 * The letting flow (M1.4) calls `markHeld` inside the funded-hold transaction; each flip
 * is a single conditional `UPDATE`, so a race loses cleanly instead of double-holding.
 */
final class ListingHoldService
{
    public function markHeld(int $listingId): void
    {
        $flipped = Listing::query()
            ->whereKey($listingId)
            ->where('status', ListingStatus::Available->value)
            ->update(['status' => ListingStatus::Held->value]);

        if ($flipped === 0) {
            throw ListingNotAvailableException::forId($listingId);
        }
    }

    /** Cancel/refund path: the flat goes back on the active Explore feed. */
    public function markAvailable(int $listingId): void
    {
        $flipped = Listing::query()
            ->whereKey($listingId)
            ->where('status', ListingStatus::Held->value)
            ->update(['status' => ListingStatus::Available->value]);

        if ($flipped === 0) {
            throw ListingNotAvailableException::forId($listingId);
        }
    }
}
