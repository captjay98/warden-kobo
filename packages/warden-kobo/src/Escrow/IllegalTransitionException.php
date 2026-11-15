<?php

declare(strict_types=1);

namespace WardenKobo\Escrow;

use RuntimeException;

/** A (state, event) pair that R6.1 does not list. Also how the loser of a release-vs-reject race is refused (R6.7). */
final class IllegalTransitionException extends RuntimeException
{
    public function __construct(public readonly DealState $from, public readonly EscrowEvent $event)
    {
        parent::__construct("Event '{$event->value}' is not allowed from state '{$from->value}'.");
    }
}
