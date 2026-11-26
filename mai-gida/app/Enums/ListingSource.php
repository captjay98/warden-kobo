<?php

declare(strict_types=1);

namespace App\Enums;

/** Where a listing row came from (design §3B `listings.source`, MG-R3). */
enum ListingSource: string
{
    case Direct = 'direct';
    case ExternalFeed = 'external_feed';
    case Imported = 'imported';
}
