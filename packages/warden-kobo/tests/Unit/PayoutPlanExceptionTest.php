<?php

declare(strict_types=1);

use WardenKobo\Escrow\DealState;
use WardenKobo\Escrow\PayoutPlanException;
use WardenKobo\Escrow\PayoutPlanner;
use WardenKobo\Escrow\PlanInput;

// The planner refuses a plan it cannot build with its own exception, so callers need not catch every InvalidArgumentException.
it('a plan larger than the hold throws PayoutPlanException', function () {
    $payload = ['parties' => ['seller' => 's', 'carrier' => 'c', 'approver' => 'a'], 'item' => ['amount_minor' => 1000], 'carrier_fee_minor' => 100, 'platform_fee_minor' => 0];

    PayoutPlanner::plan(DealState::Arrived, 'release', new PlanInput($payload, 500));
})->throws(PayoutPlanException::class);

it('a payload field that is not an integer throws PayoutPlanException', function () {
    PayoutPlanner::plan(DealState::Funded, 'cancel', new PlanInput(['parties' => ['approver' => 'a'], 'item' => ['amount_minor' => '10'], 'carrier_fee_minor' => 1], 100));
})->throws(PayoutPlanException::class);

it('stays an InvalidArgumentException for older callers', function () {
    expect(is_subclass_of(PayoutPlanException::class, InvalidArgumentException::class))->toBeTrue();
});
