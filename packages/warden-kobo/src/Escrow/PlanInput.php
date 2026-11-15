<?php

declare(strict_types=1);

namespace WardenKobo\Escrow;

/** What a planner function needs: the approved payload and the hold still remaining (design 6.3, 18.5). */
final readonly class PlanInput
{
    /** @param array<string, mixed> $payload */
    public function __construct(
        public array $payload,
        public int $remainingMinor,
    ) {}
}
