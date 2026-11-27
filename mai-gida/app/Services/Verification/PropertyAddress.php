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
        ]);
        $parts[] = self::normalizeUnit($this->unitLabel);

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

    /**
     * "No. 12, Barnawa G.R.A." and "12 barnawa gra" are one place (R-08): lower case, no "No." or "number" before a digit,
     * dots inside abbreviations removed (G.R.A. is GRA), other punctuation a space, common road words made one spelling.
     */
    public static function normalize(string $value): string
    {
        $v = strtolower(trim($value));
        $v = (string) preg_replace('/(?<=\p{L})\.(?=\p{L}|\s|$)/u', '', $v);          // G.R.A. -> GRA
        $v = (string) preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $v);                     // punctuation -> space
        $v = (string) preg_replace('/\b(?:no|number|nr)\s*(?=\d)/u', '', $v);           // "no 12" -> "12"
        $v = (string) preg_replace('/\s+/', ' ', trim($v));
        $words = ['rd' => 'road', 'st' => 'street', 'ave' => 'avenue', 'cres' => 'crescent', 'est' => 'estate'];

        return implode(' ', array_map(static fn (string $w): string => $words[$w] ?? $w, explode(' ', $v)));
    }

    /** The unit as the landlord names it: "Flat B", "flat b" and "B" are one unit (R-08). */
    public static function normalizeUnit(?string $unit): string
    {
        $v = self::normalize((string) $unit);
        $v = (string) preg_replace('/^(?:flat|apartment|apt|unit|room|block)\s+/u', '', $v);

        return str_replace(' ', '', $v);
    }
}
