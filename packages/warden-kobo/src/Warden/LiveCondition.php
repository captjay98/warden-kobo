<?php

declare(strict_types=1);

namespace WardenKobo\Warden;

use WardenKobo\Escrow\Deal;
use WardenKobo\Escrow\MoneyPlan;

/** An app-registered check that re-reads current data at commit time, never the payload (R5.4). */
interface LiveCondition
{
    /** Short stable name, reported as the failed check. */
    public function name(): string;

    /** @param array<string, mixed> $payload */
    public function check(Deal $deal, array $payload, MoneyPlan $plan): bool;
}
