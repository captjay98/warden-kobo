<?php

declare(strict_types=1);

namespace WardenKobo\Escrow;

/** Deal states (design 6). Transition rules live in TransitionTable (task 5.1). */
enum DealState: string
{
    case Drafted = 'drafted';
    case Funded = 'funded';
    case Dispatched = 'dispatched';
    case Arrived = 'arrived';
    case RejectedInReturnTransit = 'rejected_in_return_transit';
    case ReturnAtOrigin = 'return_at_origin';
    case DisputedPendingResolution = 'disputed_pending_resolution';
    case Resolved = 'resolved';
    case Cancelled = 'cancelled';
    case CancelledRefunded = 'cancelled_refunded';
    case ExpiredRefunded = 'expired_refunded';
    case CompletedReleased = 'completed_released';
    case CompletedAutoReleased = 'completed_auto_released';
    case CompletedNotReturned = 'completed_not_returned';
    case CompletedReturnedRefunded = 'completed_returned_refunded';
    case CompletedRejectedRefunded = 'completed_rejected_refunded';

    public function isTerminal(): bool
    {
        return match ($this) {
            self::Resolved, self::Cancelled, self::CancelledRefunded, self::ExpiredRefunded,
            self::CompletedReleased, self::CompletedAutoReleased, self::CompletedNotReturned,
            self::CompletedReturnedRefunded, self::CompletedRejectedRefunded => true,
            default => false,
        };
    }

    /** States in which the hold may still carry money. */
    public function holdsMoney(): bool
    {
        return match ($this) {
            self::Funded, self::Dispatched, self::Arrived, self::RejectedInReturnTransit, self::ReturnAtOrigin => true,
            default => false,
        };
    }
}
