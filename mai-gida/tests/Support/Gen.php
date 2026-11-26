<?php

declare(strict_types=1);

namespace Tests\Support;

use Random\Engine\Mt19937;
use Random\Randomizer;

/** Seeded generator for the MaiGida property tests. The seed comes from WK_SEED, else it is random; every assertion prints it. */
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

        return new self(($env !== false && ctype_digit($env)) ? (int) $env : random_int(1, 2_000_000_000));
    }

    public function int(int $min, int $max): int
    {
        return $this->rng->getInt($min, $max);
    }

    public function digits(int $length): string
    {
        $out = (string) $this->int(1, 9);
        while (strlen($out) < $length) {
            $out .= (string) $this->int(0, 9);
        }

        return $out;
    }
}
