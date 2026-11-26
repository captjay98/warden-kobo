<?php

declare(strict_types=1);

namespace App\Enums;

/** Verification tier of a listing (MG-R3.2, MG-R3.5): honest badge, never a soft claim. */
enum ListingVerificationStatus: string
{
    case PendingVerification = 'pending_verification';
    case Verified = 'verified';
    case ExternalUnverified = 'external_unverified';
}
