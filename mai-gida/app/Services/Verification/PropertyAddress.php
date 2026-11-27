<?php

declare(strict_types=1);

namespace App\Services\Verification;

/**
 * The address a property proof is asserted against (MG-R4.3). For Options B and C the canonical
 * `property_fingerprint` is the SHA-256 of the normalized `(state | lga | street | unit)` tuple,
 * so the same flat keys the same value no matter which of the two paths verified it.
 */
final readonly class PropertyAddress
{
    public function __construct(
        public string $state,
        public string $lga,
        public string $streetAddress,
        public ?string $unitLabel = null,
    ) {}

    /** SHA-256 of the normalized address tuple; identical input always hashes identically. */
    public function fingerprint(): string
    {
        $parts = array_map(self::normalize(...), [
            $this->state,
            $this->lga,
            $this->streetAddress,
            (string) $this->unitLabel,
        ]);

        return hash('sha256', implode('|', $parts));
    }

    /** The human-readable address string stored as `verified_address`. */
    public function __toString(): string
    {
        return implode(', ', array_filter([
            $this->streetAddress,
            $this->unitLabel,
            $this->lga,
            $this->state,
        ], static fn (?string $p): bool => trim((string) $p) !== ''));
    }

    public function locality(): string
    {
        return trim($this->lga);
    }

    private static function normalize(string $value): string
    {
        return strtolower((string) preg_replace('/\s+/', ' ', trim($value)));
    }
}
