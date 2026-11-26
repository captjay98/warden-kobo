<?php

declare(strict_types=1);

use WardenKobo\Escrow\DealState;
use WardenKobo\Escrow\MoneyPlan;
use WardenKobo\Escrow\PayoutPlanner;
use WardenKobo\Escrow\PlanInput;

// Task 5.2 (R6.3, R6.4, R4.8): one example per design 6.3 row, exact kobo, plus conservation.

/** @return array<string, mixed> */
function wkPlanPayload(int $item, int $carrier, int $fee): array
{
    return [
        'version' => 1,
        'kind' => 'deal',
        'parties' => ['approver' => 'buyer:1', 'proposer' => 'seller:1', 'seller' => 'seller:1', 'carrier' => 'carrier:1'],
        'item' => ['description' => 'x', 'amount_minor' => $item],
        'carrier_fee_minor' => $carrier,
        'return_fee_minor' => $carrier,
        'platform_fee_minor' => $fee,
        'fee_bps' => 0,
        'total_minor' => $item + $carrier,
        'extras' => [],
    ];
}

/** WaybillSafe reference: I 15,000,000, C=R 500,000, F 225,000. */
function wkWs(int $remaining = 15_500_000): PlanInput
{
    return new PlanInput(wkPlanPayload(15_000_000, 500_000, 225_000), $remaining);
}

/** @return array<string, int> */
function wkPaidBy(MoneyPlan $plan): array
{
    $paid = [];
    foreach ($plan->captures as $leg) {
        $paid[$leg['role']] = ($paid[$leg['role']] ?? 0) + $leg['amount_minor'];
    }

    return $paid;
}

it('release and pickup_expired pay seller 14,775,000, carrier 500,000, platform 225,000', function (string $event) {
    $plan = PayoutPlanner::plan(DealState::Arrived, $event, wkWs());

    expect(wkPaidBy($plan))->toBe(['seller' => 14_775_000, 'carrier' => 500_000, 'platform' => 225_000])
        ->and($plan->refundMinor)->toBe(0)
        ->and($plan->freezeMinor)->toBe(0)
        ->and($plan->total())->toBe(15_500_000);
})->with(['release', 'pickup_expired']);

it('cancel and dispatch_expired refund the buyer 15,500,000', function (string $event) {
    $plan = PayoutPlanner::plan(DealState::Funded, $event, wkWs());

    expect($plan->captures)->toBe([])
        ->and($plan->refundMinor)->toBe(15_500_000)
        ->and($plan->refundRef)->toBe('buyer:1')
        ->and($plan->total())->toBe(15_500_000);
})->with(['cancel', 'dispatch_expired']);

it('reject_parcel and dispute capture the carrier 500,000 and freeze the item', function (string $event) {
    $plan = PayoutPlanner::plan(DealState::Arrived, $event, wkWs());

    expect(wkPaidBy($plan))->toBe(['carrier' => 500_000])
        ->and($plan->freezeMinor)->toBe(15_000_000)
        ->and($plan->refundMinor)->toBe(0);
})->with(['reject_parcel', 'dispute']);

it('transit_expired captures nothing and freezes item plus carrier fee', function () {
    $plan = PayoutPlanner::plan(DealState::Dispatched, 'transit_expired', wkWs());

    expect($plan->captures)->toBe([])
        ->and($plan->freezeMinor)->toBe(15_500_000)
        ->and($plan->total())->toBe(0);
});

it('return_expired releases the frozen item to seller 14,775,000 and platform 225,000', function () {
    $plan = PayoutPlanner::plan(DealState::RejectedInReturnTransit, 'return_expired', wkWs(15_000_000));

    expect($plan->releaseFrozen)->toBeTrue()
        ->and(wkPaidBy($plan))->toBe(['seller' => 14_775_000, 'platform' => 225_000])
        ->and($plan->total())->toBe(15_000_000);
});

it('seller_confirm and collection_expired pay the carrier 500,000 and refund the buyer 14,500,000', function (string $event) {
    $plan = PayoutPlanner::plan(DealState::ReturnAtOrigin, $event, wkWs(15_000_000));

    expect($plan->releaseFrozen)->toBeTrue()
        ->and(wkPaidBy($plan))->toBe(['carrier' => 500_000])
        ->and($plan->refundMinor)->toBe(14_500_000)
        ->and($plan->refundRef)->toBe('buyer:1')
        ->and($plan->total())->toBe(15_000_000);
})->with(['seller_confirm', 'collection_expired']);

it('seller_contest freezes whatever remains', function () {
    $plan = PayoutPlanner::plan(DealState::ReturnAtOrigin, 'seller_contest', wkWs(15_000_000));

    expect($plan->captures)->toBe([])
        ->and($plan->freezeMinor)->toBe(15_000_000)
        ->and($plan->total())->toBe(0);
});

it('payment_blocked moves no money and freezes the remaining hold', function (DealState $state, int $remaining) {
    $plan = PayoutPlanner::plan($state, 'payment_blocked', wkWs($remaining));

    expect($plan->total())->toBe(0)
        ->and($plan->freezeMinor)->toBe($remaining);
})->with([
    [DealState::Funded, 15_500_000],
    [DealState::Dispatched, 15_500_000],
    [DealState::Arrived, 15_500_000],
    [DealState::RejectedInReturnTransit, 15_000_000],
    [DealState::ReturnAtOrigin, 15_000_000],
]);

it('InputRun reference: fee 0, reject then return refunds 17,700,000; release pays 18,200,000 + 500,000', function () {
    $in = fn (int $remaining) => new PlanInput(wkPlanPayload(18_200_000, 500_000, 0), $remaining);

    $returned = PayoutPlanner::plan(DealState::ReturnAtOrigin, 'seller_confirm', $in(18_200_000));
    expect($returned->refundMinor)->toBe(17_700_000)->and(wkPaidBy($returned))->toBe(['carrier' => 500_000]);

    $release = PayoutPlanner::plan(DealState::Arrived, 'release', $in(18_700_000));
    expect(wkPaidBy($release))->toBe(['seller' => 18_200_000, 'carrier' => 500_000]);
});

it('odd-kobo item: fee 225,002 and seller share still sum to the item', function () {
    $in = new PlanInput(wkPlanPayload(15_000_100, 500_000, 225_002), 15_500_100);
    $plan = PayoutPlanner::plan(DealState::Arrived, 'release', $in);

    expect(wkPaidBy($plan))->toBe(['seller' => 14_775_098, 'carrier' => 500_000, 'platform' => 225_002])
        ->and($plan->total())->toBe(15_500_100);
});

it('every plan conserves: payouts plus freeze never exceed the hold, exact rows sum to it', function () {
    $rows = [
        [DealState::Arrived, 'release', 15_500_000],
        [DealState::Arrived, 'pickup_expired', 15_500_000],
        [DealState::Funded, 'cancel', 15_500_000],
        [DealState::Funded, 'dispatch_expired', 15_500_000],
        [DealState::Arrived, 'reject_parcel', 15_500_000],
        [DealState::Arrived, 'dispute', 15_500_000],
        [DealState::Dispatched, 'transit_expired', 15_500_000],
        [DealState::RejectedInReturnTransit, 'return_expired', 15_000_000],
        [DealState::ReturnAtOrigin, 'seller_confirm', 15_000_000],
        [DealState::ReturnAtOrigin, 'collection_expired', 15_000_000],
        [DealState::ReturnAtOrigin, 'seller_contest', 15_000_000],
    ];
    foreach ($rows as [$state, $event, $held]) {
        $plan = PayoutPlanner::plan($state, $event, wkWs($held));
        expect($plan->total() + $plan->freezeMinor)->toBe($held, "{$state->value}/{$event}");
    }
});

it('refuses a plan larger than the remaining hold', function () {
    PayoutPlanner::plan(DealState::Arrived, 'release', wkWs(15_499_999));
})->throws(InvalidArgumentException::class);

it('refuses a (state, event) pair that has no 6.3 row', function (DealState $state, string $event) {
    PayoutPlanner::plan($state, $event, wkWs());
})->throws(InvalidArgumentException::class)->with([
    [DealState::Funded, 'release'],
    [DealState::Arrived, 'cancel'],
    [DealState::Dispatched, 'dispatch'],
]);

it('row 18 reject_no_return refunds item plus carrier fee and pays no leg', function () {
    $plan = PayoutPlanner::plan(DealState::Arrived, 'reject_no_return', wkWs());

    expect($plan->refundMinor)->toBe(15_500_000)
        ->and($plan->refundRef)->toBe('buyer:1')
        ->and($plan->captures)->toBe([])
        ->and($plan->freezeMinor)->toBe(0);
    expect(PayoutPlanner::projectDraft(wkPlanPayload(15_000_000, 500_000, 225_000), 'reject_no_return')->refundMinor)->toBe(15_500_000);
});
