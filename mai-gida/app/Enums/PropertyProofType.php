<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The three interchangeable property-proof paths (MG-R4.2). A landlord passes any ONE of them.
 */
enum PropertyProofType: string
{
    case PrepaidMeter = 'prepaid_meter';
    case UtilityBill = 'utility_bill';
    case LiveVideo = 'live_video';
}
