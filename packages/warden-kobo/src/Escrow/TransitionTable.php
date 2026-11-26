<?php

declare(strict_types=1);

namespace WardenKobo\Escrow;

use WardenKobo\Escrow\DealState as S;
use WardenKobo\Escrow\EscrowEvent as E;

/**
 * The escrow state machine of R6.1 (design 6.1): exactly 18 rows, the 17th being the blocked-payment row and the 18th
 * the reject with no return leg (everything back to the buyer, nothing to the carrier).
 * Payout plans (5.2) and deadline rules (5.4) are attached by their own tasks; this class answers only
 * "where does this event lead from this state" and "who may trigger it". Anything not listed is refused.
 */
final class TransitionTable
{
    /** Neutral package roles allowed to trigger each event; 'system' is the sweeper / engine. */
    private const ACTORS = [
        'approve' => ['approver'],
        'reject_draft' => ['approver'],
        'draft_expired' => ['system'],
        'dispatch' => ['seller'],
        'cancel' => ['buyer'],
        'dispatch_expired' => ['system'],
        'arrive' => ['carrier'],
        'transit_expired' => ['system'],
        'release' => ['carrier'],
        'pickup_expired' => ['system'],
        'reject_parcel' => ['carrier'],
        'dispute' => ['buyer'],
        'return_logged' => ['origin', 'carrier'],
        'return_expired' => ['system'],
        'seller_confirm' => ['seller'],
        'collection_expired' => ['system'],
        'seller_contest' => ['seller'],
        'resolve' => ['resolver'],
        'payment_blocked' => ['system'],
        'reject_no_return' => ['carrier', 'buyer'],
    ];

    /** @var list<TransitionRow>|null */
    private static ?array $rows = null;

    /** @var array<string, DealState>|null keyed "from|event" */
    private static ?array $index = null;

    /** @return list<TransitionRow> */
    public static function rows(): array
    {
        return self::$rows ??= [
            new TransitionRow(1, [S::Drafted], [E::Approve], S::Funded),
            new TransitionRow(2, [S::Drafted], [E::RejectDraft, E::DraftExpired], S::Cancelled),
            new TransitionRow(3, [S::Funded], [E::Dispatch], S::Dispatched),
            new TransitionRow(4, [S::Funded], [E::Cancel], S::CancelledRefunded),
            new TransitionRow(5, [S::Funded], [E::DispatchExpired], S::ExpiredRefunded),
            new TransitionRow(6, [S::Dispatched], [E::Arrive], S::Arrived),
            new TransitionRow(7, [S::Dispatched], [E::TransitExpired], S::DisputedPendingResolution),
            new TransitionRow(8, [S::Arrived], [E::Release], S::CompletedReleased),
            new TransitionRow(9, [S::Arrived], [E::PickupExpired], S::CompletedAutoReleased),
            new TransitionRow(10, [S::Arrived], [E::RejectParcel], S::RejectedInReturnTransit),
            new TransitionRow(11, [S::Arrived], [E::Dispute], S::DisputedPendingResolution),
            new TransitionRow(12, [S::RejectedInReturnTransit], [E::ReturnLogged], S::ReturnAtOrigin),
            new TransitionRow(13, [S::RejectedInReturnTransit], [E::ReturnExpired], S::CompletedNotReturned),
            new TransitionRow(14, [S::ReturnAtOrigin], [E::SellerConfirm, E::CollectionExpired], S::CompletedReturnedRefunded),
            new TransitionRow(15, [S::ReturnAtOrigin], [E::SellerContest], S::DisputedPendingResolution),
            new TransitionRow(16, [S::DisputedPendingResolution], [E::Resolve], S::Resolved),
            new TransitionRow(
                17,
                [S::Funded, S::Dispatched, S::Arrived, S::RejectedInReturnTransit, S::ReturnAtOrigin],
                [E::PaymentBlocked],
                S::DisputedPendingResolution,
            ),
            new TransitionRow(18, [S::Arrived], [E::RejectNoReturn], S::CompletedRejectedRefunded),
        ];
    }

    /** @throws IllegalTransitionException when R6.1 lists no such transition */
    public static function target(DealState $from, EscrowEvent $event): DealState
    {
        return self::index()[$from->value . '|' . $event->value]
            ?? throw new IllegalTransitionException($from, $event);
    }

    public static function allows(DealState $from, EscrowEvent $event): bool
    {
        return isset(self::index()[$from->value . '|' . $event->value]);
    }

    /** @return list<EscrowEvent> events legal from $from, in table order */
    public static function eventsFrom(DealState $from): array
    {
        $out = [];
        foreach (self::rows() as $row) {
            if (in_array($from, $row->from, true)) {
                array_push($out, ...$row->events);
            }
        }
        return $out;
    }

    /** @return list<string> */
    public static function actorsFor(EscrowEvent $event): array
    {
        return self::ACTORS[$event->value];
    }

    /** @throws UnauthorizedActorException */
    public static function authorize(EscrowEvent $event, string $role): void
    {
        if (!in_array($role, self::ACTORS[$event->value], true)) {
            throw new UnauthorizedActorException($event, $role);
        }
    }

    /** @return array<string, DealState> */
    private static function index(): array
    {
        if (self::$index === null) {
            self::$index = [];
            foreach (self::rows() as $row) {
                foreach ($row->from as $f) {
                    foreach ($row->events as $e) {
                        self::$index[$f->value . '|' . $e->value] = $row->to;
                    }
                }
            }
        }
        return self::$index;
    }
}
