<?php

declare(strict_types=1);

namespace WardenKobo\Parties;

use RuntimeException;

/** Why a member could not be made a party: unverified, no_payout_account, not_a_linked_carrier, seller_first, conflict, role_taken, draft_closed. */
final class PartyRefusedException extends RuntimeException
{
    private const MESSAGES = [
        'unverified' => 'Verify your phone number first.',
        'no_payout_account' => 'A payout account must be saved first.',
        'not_a_linked_carrier' => 'That driver has not accepted you as a contact.',
        'seller_first' => 'Name the seller before the driver.',
        'conflict' => 'One person cannot hold both of those roles on the same deal.',
        'role_taken' => 'That role on this deal is already taken.',
        'draft_closed' => 'This deal can no longer change who is in it.',
        'wrong_workspace' => 'That member belongs to another workspace.',
    ];

    public function __construct(public readonly string $reason)
    {
        parent::__construct(self::MESSAGES[$reason] ?? 'That person cannot take that role.');
    }
}
