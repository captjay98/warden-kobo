<?php

declare(strict_types=1);

namespace WardenKobo\Tests\Support;

use WardenKobo\Warden\PayoutAccountResolver;

/** Test double: fingerprints held in memory, changeable to simulate an account swap. */
final class ArrayPayoutAccountResolver implements PayoutAccountResolver
{
    /** @param array<string,string> $fingerprints "<dealRef>|<role>" => fingerprint */
    public function __construct(private array $fingerprints = []) {}

    public function set(string $dealRef, string $role, string $fingerprint): void
    {
        $this->fingerprints[$dealRef.'|'.$role] = $fingerprint;
    }

    public function fingerprint(string $dealRef, string $role): string
    {
        return $this->fingerprints[$dealRef.'|'.$role]
            ?? throw new \RuntimeException("no payout account for {$role} on {$dealRef}");
    }
}
