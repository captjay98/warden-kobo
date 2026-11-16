<?php

declare(strict_types=1);

namespace WardenKobo\Ui;

use Carbon\CarbonImmutable;
use WardenKobo\Escrow\DealState;

/**
 * One place that knows what each role does next in each state (design 18.7, 19). Screens and status tools both ask it, so
 * they cannot disagree. Terminal states have no next step.
 */
final class NextStepResolver
{
    /** @var array<string, list<string>> state => the roles that have something to do */
    private const ACTORS = [
        'funded' => ['seller', 'buyer'],
        'dispatched' => ['carrier', 'seller', 'buyer'],
        'arrived' => ['buyer', 'carrier'],
        'rejected_in_return_transit' => ['carrier', 'seller'],
        'return_at_origin' => ['seller', 'origin'],
        'disputed_pending_resolution' => ['resolver'],
    ];

    public static function forState(DealState $state, string $role, ?CarbonImmutable $deadlineAt): ?NextStepData
    {
        if (! in_array($role, self::ACTORS[$state->value] ?? [], true)) {
            return null;
        }

        return new NextStepData("next.{$state->value}.{$role}", $role, $state === DealState::DisputedPendingResolution ? null : $deadlineAt);
    }

    /** An unapproved draft: only the approver has something to do, and the draft's expiry is the deadline (R25.2). */
    public static function forDraft(string $role, CarbonImmutable $expiresAt): ?NextStepData
    {
        return $role === 'approver' ? new NextStepData('next.drafted.approver', 'approver', $expiresAt) : null;
    }
}
