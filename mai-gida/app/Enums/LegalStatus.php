<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * A State Rule Pack's legal honesty label (MG-R2.1): every cap is explicitly either statutory `law`,
 * a MaiGida `platform_rule` (never presented as law), or a `proposed_off` cap that is off by default.
 */
enum LegalStatus: string
{
    case Law = 'law';
    case PlatformRule = 'platform_rule';
    case ProposedOff = 'proposed_off';

    /** The exact badge copy rendered on /about and in-app rule strips (MG-R2.2/MG-R2.3). */
    public function label(): string
    {
        return match ($this) {
            self::Law => 'LAW',
            self::PlatformRule => 'PLATFORM RULE · NOT LAW',
            self::ProposedOff => 'PROPOSED · OFF',
        };
    }

    public function isLaw(): bool
    {
        return $this === self::Law;
    }

    public function isPlatformRule(): bool
    {
        return $this === self::PlatformRule;
    }
}
