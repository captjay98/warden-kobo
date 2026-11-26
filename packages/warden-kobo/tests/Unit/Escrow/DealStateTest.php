<?php

declare(strict_types=1);

use WardenKobo\Escrow\DealState;

it('has exactly the sixteen states of design 6, string-backed', function () {
    $expected = [
        'drafted', 'funded', 'dispatched', 'arrived', 'rejected_in_return_transit', 'return_at_origin',
        'disputed_pending_resolution', 'resolved', 'cancelled', 'cancelled_refunded', 'expired_refunded',
        'completed_released', 'completed_auto_released', 'completed_not_returned', 'completed_returned_refunded',
        'completed_rejected_refunded',
    ];

    expect(array_map(fn (DealState $s) => $s->value, DealState::cases()))->toBe($expected);
});

it('marks terminal states and money-holding states', function () {
    foreach (['resolved', 'cancelled', 'cancelled_refunded', 'expired_refunded', 'completed_released', 'completed_auto_released', 'completed_not_returned', 'completed_returned_refunded', 'completed_rejected_refunded'] as $v) {
        expect(DealState::from($v)->isTerminal())->toBeTrue();
    }
    foreach (['drafted', 'funded', 'dispatched', 'arrived', 'rejected_in_return_transit', 'return_at_origin', 'disputed_pending_resolution'] as $v) {
        expect(DealState::from($v)->isTerminal())->toBeFalse();
    }
    foreach (['funded', 'dispatched', 'arrived', 'rejected_in_return_transit', 'return_at_origin'] as $v) {
        expect(DealState::from($v)->holdsMoney())->toBeTrue();
    }
    expect(DealState::Drafted->holdsMoney())->toBeFalse()
        ->and(DealState::Resolved->holdsMoney())->toBeFalse();
});

it('rejects an unknown state value', function () {
    expect(DealState::tryFrom('paid'))->toBeNull();
});
