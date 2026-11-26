<?php

declare(strict_types=1);

namespace App\Enums;

/** Listing lifecycle (design §3B): held is flipped atomically inside the funded-hold transaction (MG-R3.4). */
enum ListingStatus: string
{
    case Available = 'available';
    case Held = 'held';
    case Let = 'let';
    case Archived = 'archived';
}
