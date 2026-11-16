<?php

declare(strict_types=1);

namespace WardenKobo\Invites;

use RuntimeException;

/**
 * Why an invite was refused: unknown, unverified, used, expired, revoked, mismatch, issuer, approved, not_proposer, self.
 * The messages are plain and say nothing about the deal (R23.5).
 */
final class InviteRefusedException extends RuntimeException
{
    private const MESSAGES = [
        'unknown' => 'This link is not valid.',
        'unverified' => 'Verify your phone number first.',
        'used' => 'This link has already been used.',
        'expired' => 'This link has expired.',
        'revoked' => 'This link is no longer valid.',
        'mismatch' => 'This link was sent to a different phone number.',
        'issuer' => 'You cannot take this role on a deal you made.',
        'approved' => 'The deal is already approved, so its link can no longer change.',
        'not_proposer' => 'Only the person who made the deal can change its link.',
        'self' => 'You cannot add yourself.',
    ];

    public function __construct(public readonly string $reason)
    {
        parent::__construct(self::MESSAGES[$reason] ?? 'This invite cannot be used.');
    }
}
