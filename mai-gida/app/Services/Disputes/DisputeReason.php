<?php

declare(strict_types=1);

namespace App\Services\Disputes;

/** The three reasons Screen 15 offers a tenant; the resolver reads them beside the evidence (MG-R7.4). */
enum DisputeReason: string
{
    case AnotherTenantInside = 'another_tenant_inside';
    case KeysDoNotOpen = 'keys_do_not_open';
    case FlatDoesNotMatchPhotos = 'flat_does_not_match_photos';
}
