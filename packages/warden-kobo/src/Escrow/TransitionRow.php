<?php

declare(strict_types=1);

namespace WardenKobo\Escrow;

/** One row of the R6.1 table: any of $from, on any of $events, goes to $to. */
final class TransitionRow
{
    /**
     * @param list<DealState> $from
     * @param list<EscrowEvent> $events
     */
    public function __construct(
        public readonly int $number,
        public readonly array $from,
        public readonly array $events,
        public readonly DealState $to,
    ) {
    }
}
