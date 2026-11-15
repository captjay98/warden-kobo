<?php

declare(strict_types=1);

namespace WardenKobo\Warden;

/**
 * App-provided: the CURRENT payout-account fingerprint of a payee (design section 5, execute step 2).
 * Warden compares it with payload.payout_accounts at commit time to detect an account swap.
 */
interface PayoutAccountResolver
{
    public function fingerprint(string $dealRef, string $role): string;
}
