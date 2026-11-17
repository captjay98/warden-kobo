<?php

declare(strict_types=1);

use WardenKobo\Queries\PayoutRows;

// Gates 10A.7 / 11A.7: "Where the money went" names each paid-out row by the deal's own parties (payload refs), not by a guess
// from the account name. A ref may be anything an app chose ("supplier:kano", "user:12"); the platform fee is its own kind.

$credit = fn (string $account, int $minor): array => ['account' => $account, 'direction' => 'credit', 'amount_minor' => $minor];
$parties = ['seller' => 'user:12', 'carrier' => 'supplier:kano-driver'];
$payer = 'payer:ws1:7'; // Warden::payerReference: the account a refund goes back to

it('maps each credit to the neutral role that holds that ref', function () use ($credit, $parties, $payer) {
    $rows = PayoutRows::from([
        $credit('party:user:12', 14_775_000), $credit('party:supplier:kano-driver', 500_000), $credit('platform_fee:platform', 225_000),
        ['account' => 'hold:hold:3', 'direction' => 'credit', 'amount_minor' => 15_500_000],
        ['account' => 'party:user:12', 'direction' => 'debit', 'amount_minor' => 1],
    ], $parties, $payer);

    expect($rows)->toBe([
        ['role' => 'seller', 'leg' => null, 'amount_minor' => 14_775_000],
        ['role' => 'carrier', 'leg' => null, 'amount_minor' => 500_000],
        ['role' => 'platform', 'leg' => null, 'amount_minor' => 225_000],
    ]);
});

it('calls the approver\'s row a refund and tells two carrier legs apart', function () use ($credit, $parties, $payer) {
    $rows = PayoutRows::from([$credit('party:supplier:kano-driver', 500_000), $credit('party:supplier:kano-driver', 500_000), $credit('party:payer:ws1:7', 14_500_000)], $parties, $payer);

    expect($rows)->toBe([
        ['role' => 'carrier', 'leg' => 'outbound', 'amount_minor' => 500_000],
        ['role' => 'carrier', 'leg' => 'return', 'amount_minor' => 500_000],
        ['role' => 'refund', 'leg' => null, 'amount_minor' => 14_500_000],
    ]);
});

it('never names a party row the platform fee', function () use ($credit) {
    expect(PayoutRows::from([$credit('party:someone-else', 100)], ['seller' => 'a', 'carrier' => 'b'], 'c'))
        ->toBe([['role' => 'other', 'leg' => null, 'amount_minor' => 100]]);
});
