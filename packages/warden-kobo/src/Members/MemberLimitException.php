<?php

declare(strict_types=1);

namespace WardenKobo\Members;

use RuntimeException;

/** A per-member limit of the live workspace (R26.6): live_deals, open_drafts or ai_calls. */
final class MemberLimitException extends RuntimeException
{
    private const MESSAGES = [
        'live_deals' => 'You have reached the number of live deals allowed. Finish or cancel one first.',
        'open_drafts' => 'You have too many open drafts. Cancel one or wait for it to expire.',
        'ai_calls' => 'You have used your AI calls for this hour. Try again later.',
    ];

    public function __construct(public readonly string $reason)
    {
        parent::__construct(self::MESSAGES[$reason] ?? 'A limit was reached.');
    }
}
