<?php

declare(strict_types=1);

use WardenKobo\Escrow\DealState as S;
use WardenKobo\Escrow\EscrowEvent as E;
use WardenKobo\Escrow\IllegalTransitionException;
use WardenKobo\Escrow\TransitionTable;
use WardenKobo\Escrow\UnauthorizedActorException;

/*
 * Task 5.1 (R6.1, design 6.1). One example per R6.1 row: [row number, from states, events, target, allowed actors].
 * A row with two triggers ("rejected, or 24h", "seller confirms, or 48h") lists both events; the 17th row
 * (payment_blocked) lists its five money-holding from-states.
 */
dataset('r61_rows', [
    'row 1 drafted -approve-> funded' => [1, [S::Drafted], [E::Approve], S::Funded, ['approver']],
    'row 2 drafted -reject/expire-> cancelled' => [2, [S::Drafted], [E::RejectDraft, E::DraftExpired], S::Cancelled, null],
    'row 3 funded -dispatch-> dispatched' => [3, [S::Funded], [E::Dispatch], S::Dispatched, ['seller']],
    'row 4 funded -cancel-> cancelled_refunded' => [4, [S::Funded], [E::Cancel], S::CancelledRefunded, ['buyer']],
    'row 5 funded -24h-> expired_refunded' => [5, [S::Funded], [E::DispatchExpired], S::ExpiredRefunded, ['system']],
    'row 6 dispatched -arrive-> arrived' => [6, [S::Dispatched], [E::Arrive], S::Arrived, ['carrier']],
    'row 7 dispatched -72h-> disputed' => [7, [S::Dispatched], [E::TransitExpired], S::DisputedPendingResolution, ['system']],
    'row 8 arrived -release-> completed_released' => [8, [S::Arrived], [E::Release], S::CompletedReleased, ['carrier']],
    'row 9 arrived -48h-> completed_auto_released' => [9, [S::Arrived], [E::PickupExpired], S::CompletedAutoReleased, ['system']],
    'row 10 arrived -reject code-> rejected_in_return_transit' => [10, [S::Arrived], [E::RejectParcel], S::RejectedInReturnTransit, ['carrier']],
    'row 11 arrived -dispute-> disputed' => [11, [S::Arrived], [E::Dispute], S::DisputedPendingResolution, ['buyer']],
    'row 12 return transit -logged-> return_at_origin' => [12, [S::RejectedInReturnTransit], [E::ReturnLogged], S::ReturnAtOrigin, ['origin', 'carrier']],
    'row 13 return transit -72h-> completed_not_returned' => [13, [S::RejectedInReturnTransit], [E::ReturnExpired], S::CompletedNotReturned, ['system']],
    'row 14 return_at_origin -confirm/48h-> completed_returned_refunded' => [14, [S::ReturnAtOrigin], [E::SellerConfirm, E::CollectionExpired], S::CompletedReturnedRefunded, null],
    'row 15 return_at_origin -contest-> disputed' => [15, [S::ReturnAtOrigin], [E::SellerContest], S::DisputedPendingResolution, ['seller']],
    'row 16 disputed -resolve-> resolved' => [16, [S::DisputedPendingResolution], [E::Resolve], S::Resolved, ['resolver']],
    'row 17 money-holding -payment_blocked-> disputed' => [17, [S::Funded, S::Dispatched, S::Arrived, S::RejectedInReturnTransit, S::ReturnAtOrigin], [E::PaymentBlocked], S::DisputedPendingResolution, ['system']],
    'row 18 arrived -reject, no return-> completed_rejected_refunded' => [18, [S::Arrived], [E::RejectNoReturn], S::CompletedRejectedRefunded, ['carrier', 'buyer']],
]);

it('reaches the R6.1 target state for each row', function (int $row, array $froms, array $events, S $to, ?array $actors) {
    foreach ($froms as $from) {
        foreach ($events as $event) {
            expect(TransitionTable::target($from, $event))->toBe($to);
        }
    }
    if ($actors !== null) {
        foreach ($events as $event) {
            expect(TransitionTable::actorsFor($event))->toBe($actors);
        }
    }
})->with('r61_rows');

it('holds exactly the 18 rows of R6.1, in order', function () {
    $rows = TransitionTable::rows();
    expect($rows)->toHaveCount(18);
    expect(array_map(fn ($r) => $r->to, $rows))->toBe([
        S::Funded, S::Cancelled, S::Dispatched, S::CancelledRefunded, S::ExpiredRefunded, S::Arrived,
        S::DisputedPendingResolution, S::CompletedReleased, S::CompletedAutoReleased, S::RejectedInReturnTransit,
        S::DisputedPendingResolution, S::ReturnAtOrigin, S::CompletedNotReturned, S::CompletedReturnedRefunded,
        S::DisputedPendingResolution, S::Resolved, S::DisputedPendingResolution, S::CompletedRejectedRefunded,
    ]);
});

it('authorises per event: the two-trigger rows split their actors', function () {
    expect(TransitionTable::actorsFor(E::RejectDraft))->toBe(['approver']);
    expect(TransitionTable::actorsFor(E::DraftExpired))->toBe(['system']);
    expect(TransitionTable::actorsFor(E::SellerConfirm))->toBe(['seller']);
    expect(TransitionTable::actorsFor(E::CollectionExpired))->toBe(['system']);
});

it('refuses an actor role not listed for the event', function (E $event, string $role) {
    expect(fn () => TransitionTable::authorize($event, $role))->toThrow(UnauthorizedActorException::class);
})->with([
    'carrier cannot dispatch' => [E::Dispatch, 'carrier'],
    'seller cannot release' => [E::Release, 'seller'],
    'buyer cannot resolve' => [E::Resolve, 'buyer'],
    'proposer cannot approve' => [E::Approve, 'proposer'],
    'buyer cannot trigger a sweep event' => [E::DispatchExpired, 'buyer'],
    'seller cannot report a blocked payment' => [E::PaymentBlocked, 'seller'],
    'unknown role' => [E::Arrive, 'driver'],
]);

it('allows every listed actor role', function () {
    foreach (E::cases() as $event) {
        foreach (TransitionTable::actorsFor($event) as $role) {
            TransitionTable::authorize($event, $role);
        }
    }
    expect(true)->toBeTrue();
});

it('throws IllegalTransitionException for every (state, event) pair not in R6.1', function () {
    $legal = [];
    foreach (TransitionTable::rows() as $r) {
        foreach ($r->from as $f) {
            foreach ($r->events as $e) {
                $legal[$f->value . '|' . $e->value] = true;
            }
        }
    }
    expect($legal)->toHaveCount(24);

    $checked = 0;
    foreach (S::cases() as $state) {
        foreach (E::cases() as $event) {
            if (isset($legal[$state->value . '|' . $event->value])) {
                continue;
            }
            try {
                TransitionTable::target($state, $event);
                $this->fail("{$state->value} + {$event->value} should be illegal");
            } catch (IllegalTransitionException $ex) {
                expect($ex->from)->toBe($state)->and($ex->event)->toBe($event);
            }
            $checked++;
        }
    }
    expect($checked)->toBe(count(S::cases()) * count(E::cases()) - 24);
});

it('has no exit from any terminal state', function () {
    foreach (S::cases() as $state) {
        if ($state->isTerminal()) {
            expect(TransitionTable::eventsFrom($state))->toBe([]);
        }
    }
});

it('knows the 20 events of design 6.1', function () {
    expect(array_map(fn (E $e) => $e->value, E::cases()))->toBe([
        'approve', 'reject_draft', 'draft_expired', 'dispatch', 'cancel', 'dispatch_expired', 'arrive',
        'transit_expired', 'release', 'pickup_expired', 'reject_parcel', 'dispute', 'return_logged',
        'return_expired', 'seller_confirm', 'collection_expired', 'seller_contest', 'resolve', 'payment_blocked', 'reject_no_return',
    ]);
});
