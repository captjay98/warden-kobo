<?php

declare(strict_types=1);

namespace WardenKobo\Tests\Support;

use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Seeded generator for property tests. The seed comes from the WK_SEED env var,
 * else it is random; tests put it in the failure message so a run can be replayed
 * with WK_SEED=<seed>.
 */
final class Gen
{
    private Randomizer $rng;

    public function __construct(public readonly int $seed)
    {
        $this->rng = new Randomizer(new Mt19937($seed));
    }

    public static function fromEnv(): self
    {
        $env = getenv('WK_SEED');
        $seed = ($env !== false && ctype_digit($env)) ? (int) $env : random_int(1, 2_000_000_000);

        return new self($seed);
    }

    public function int(int $min, int $max): int
    {
        return $this->rng->getInt($min, $max);
    }

    public function bool(): bool
    {
        return $this->int(0, 1) === 1;
    }

    /** @param list<string> $items */
    public function pick(array $items): string
    {
        return $items[$this->int(0, count($items) - 1)];
    }

    /** A string of $length ASCII digits; the first one is never 0 when $noLeadingZero. */
    public function digits(int $length, bool $noLeadingZero = false): string
    {
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= (string) $this->int($i === 0 && $noLeadingZero ? 1 : 0, 9);
        }

        return $out;
    }
}
