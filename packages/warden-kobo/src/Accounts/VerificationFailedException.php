<?php

declare(strict_types=1);

namespace WardenKobo\Accounts;

use RuntimeException;

/** Why a phone check or a new code was refused: wrong, expired, used, none, locked or too_many_sends. */
final class VerificationFailedException extends RuntimeException
{
    private const MESSAGES = [
        'wrong' => 'That code is not right.',
        'expired' => 'That code has expired. Ask for a new one.',
        'used' => 'That code was already used. Ask for a new one.',
        'none' => 'There is no code waiting. Ask for a new one.',
        'locked' => 'Too many wrong codes. Try again in 15 minutes.',
        'too_many_sends' => 'Too many codes sent this hour. Try again later.',
    ];

    public function __construct(public readonly string $reason)
    {
        parent::__construct(self::MESSAGES[$reason] ?? 'The code could not be checked.');
    }
}
