<?php

declare(strict_types=1);

use WardenKobo\Escrow\DealState;
use WardenKobo\Escrow\MoneyPlan;
use WardenKobo\Escrow\PayoutPlanner;
use WardenKobo\Escrow\PlanInput;
use WardenKobo\Tests\TestCase;
use WardenKobo\Warden\Warden;

uses(TestCase::class); // previewPayload reads the deadline config for the deal windows

// 9A.6 (R19.6, design 18.5): planner functions take a plan input; projections reuse them.

/** @return array<string, mixed> */
function wkProjInput(int $item = 15_000_000, int $carrier = 500_000, int $bps = 150): array
{
    return [
        'parties' => ['approver' => 'buyer:1', 'proposer' => 'seller:1', 'seller' => 'seller:1', 'carrier' => 'carrier:1'],
        'locations' => ['origin' => 'origin:1', 'destination' => 'destination:1'],
        'item' => ['description' => 'Two bales of cloth', 'amount_minor' => $item],
        'carrier_fee_minor' => $carrier,
        'fee_bps' => $bps,
        'payout_accounts' => ['seller' => 'fp-seller', 'carrier' => 'fp-carrier'],
    ];
}

/** @return array<string, int> */
function wkProjPaid(MoneyPlan $plan): array
{
    $paid = [];
    foreach ($plan->captures as $leg) {
        $paid[$leg['role']] = ($paid[$leg['role']] ?? 0) + $leg['amount_minor'];
    }

    return $paid;
}

it('previewPayload builds the payload in memory: total 15,500,000, fee 225,000', function () {
    $payload = Warden::previewPayload(wkProjInput());

    expect($payload['total_minor'])->toBe(15_500_000)
        ->and($payload['platform_fee_minor'])->toBe(225_000)
        ->and($payload['return_fee_minor'])->toBe(500_000)
        ->and($payload['fee_bps'])->toBe(150)
        ->and($payload['version'])->toBe(2)
        ->and($payload['kind'])->toBe('deal')
        ->and($payload['extras'])->toBe([]);
});

it('previewPayload uses Fee::bps half-up (odd-kobo case)', function () {
    $payload = Warden::previewPayload(wkProjInput(15_000_100));

    expect($payload['platform_fee_minor'])->toBe(225_002)
        ->and($payload['total_minor'])->toBe(15_500_100);
});

it('previewPayload refuses a non-integer amount', function () {
    $input = wkProjInput();
    $input['carrier_fee_minor'] = '500000';

    Warden::previewPayload($input);
})->throws(InvalidArgumentException::class);

it('every 6.3 row from a plan input keeps the 5.2 payouts', function () {
    $p = Warden::previewPayload(wkProjInput());
    $in = fn (int $remaining) => new PlanInput($p, $remaining);

    $release = PayoutPlanner::plan(DealState::Arrived, 'pickup_expired', $in(15_500_000));
    expect(wkProjPaid($release))->toBe(['seller' => 14_775_000, 'carrier' => 500_000, 'platform' => 225_000]);

    $expire = PayoutPlanner::plan(DealState::Funded, 'dispatch_expired', $in(15_500_000));
    expect($expire->refundMinor)->toBe(15_500_000)->and($expire->captures)->toBe([]);

    foreach (['reject_parcel', 'dispute'] as $event) {
        $reject = PayoutPlanner::plan(DealState::Arrived, $event, $in(15_500_000));
        expect(wkProjPaid($reject))->toBe(['carrier' => 500_000])->and($reject->freezeMinor)->toBe(15_000_000);
    }

    $transit = PayoutPlanner::plan(DealState::Dispatched, 'transit_expired', $in(15_500_000));
    expect($transit->freezeMinor)->toBe(15_500_000)->and($transit->captures)->toBe([]);

    $notReturned = PayoutPlanner::plan(DealState::RejectedInReturnTransit, 'return_expired', $in(15_000_000));
    expect(wkProjPaid($notReturned))->toBe(['seller' => 14_775_000, 'platform' => 225_000])->and($notReturned->releaseFrozen)->toBeTrue();

    foreach (['seller_confirm', 'collection_expired'] as $event) {
        $returned = PayoutPlanner::plan(DealState::ReturnAtOrigin, $event, $in(15_000_000));
        expect(wkProjPaid($returned))->toBe(['carrier' => 500_000])->and($returned->refundMinor)->toBe(14_500_000);
    }

    $contest = PayoutPlanner::plan(DealState::ReturnAtOrigin, 'seller_contest', $in(15_000_000));
    expect($contest->freezeMinor)->toBe(15_000_000)->and($contest->captures)->toBe([]);

    $blocked = PayoutPlanner::plan(DealState::Dispatched, 'payment_blocked', $in(15_500_000));
    expect($blocked->freezeMinor)->toBe(15_500_000)->and($blocked->total())->toBe(0);
});

it('plan() refuses a (state, event) pair with no 6.3 row', function () {
    PayoutPlanner::plan(DealState::Funded, 'release', new PlanInput(Warden::previewPayload(wkProjInput()), 15_500_000));
})->throws(InvalidArgumentException::class);

it('projectDraft release gives seller 14,775,000, carrier 500,000, platform 225,000', function () {
    $plan = PayoutPlanner::projectDraft(Warden::previewPayload(wkProjInput()), 'release');

    expect(wkProjPaid($plan))->toBe(['seller' => 14_775_000, 'carrier' => 500_000, 'platform' => 225_000])
        ->and($plan->refundMinor)->toBe(0)
        ->and($plan->total())->toBe(15_500_000);
});

it('projectDraft cancel refunds the buyer 15,500,000', function () {
    $plan = PayoutPlanner::projectDraft(Warden::previewPayload(wkProjInput()), 'cancel');

    expect($plan->captures)->toBe([])
        ->and($plan->refundMinor)->toBe(15_500_000)
        ->and($plan->refundRef)->toBe('buyer:1');
});

it('projectDraft reject_returned pays the carrier both legs and refunds the buyer the rest', function () {
    $plan = PayoutPlanner::projectDraft(Warden::previewPayload(wkProjInput()), 'reject_returned');

    expect(wkProjPaid($plan))->toBe(['carrier' => 1_000_000])
        ->and($plan->refundMinor)->toBe(14_500_000)
        ->and($plan->total())->toBe(15_500_000);
});

it('InputRun reference: fee 0, reject then return refunds 17,700,000; release pays 18,200,000 + 500,000', function () {
    $payload = Warden::previewPayload(wkProjInput(18_200_000, 500_000, 0));

    expect($payload['platform_fee_minor'])->toBe(0)
        ->and(PayoutPlanner::projectDraft($payload, 'reject_returned')->refundMinor)->toBe(17_700_000)
        ->and(wkProjPaid(PayoutPlanner::projectDraft($payload, 'release')))->toBe(['seller' => 18_200_000, 'carrier' => 500_000]);
});

it('projectDraft refuses an unknown outcome', function () {
    PayoutPlanner::projectDraft(Warden::previewPayload(wkProjInput()), 'teleport');
})->throws(InvalidArgumentException::class);

it('projectDraft runs the same planner function as plan() for the release row', function () {
    $payload = Warden::previewPayload(wkProjInput());
    $direct = PayoutPlanner::plan(DealState::Arrived, 'release', new PlanInput($payload, 15_500_000));

    expect(PayoutPlanner::projectDraft($payload, 'release'))->toEqual($direct);
});
