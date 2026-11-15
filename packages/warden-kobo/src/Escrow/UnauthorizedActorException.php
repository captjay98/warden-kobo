<?php

declare(strict_types=1);

namespace WardenKobo\Escrow;

use RuntimeException;

/** The acting role is not one the TransitionTable lists for the event (design 6.2 step 2). */
final class UnauthorizedActorException extends RuntimeException
{
    public function __construct(public readonly EscrowEvent $event, public readonly string $role)
    {
        parent::__construct("Role '{$role}' may not trigger '{$event->value}'.");
    }
}
