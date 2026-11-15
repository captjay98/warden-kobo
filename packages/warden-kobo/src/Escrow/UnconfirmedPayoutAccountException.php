<?php

declare(strict_types=1);

namespace WardenKobo\Escrow;

use RuntimeException;

/** A resolver payout goes to a payee whose payout account changed after approval and no person confirmed it (R8.6). */
final class UnconfirmedPayoutAccountException extends RuntimeException
{
    public function __construct(public readonly string $role)
    {
        parent::__construct("The payout account of '{$role}' changed after approval; confirm it before paying.");
    }
}
