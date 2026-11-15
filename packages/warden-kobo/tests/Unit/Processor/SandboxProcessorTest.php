<?php

declare(strict_types=1);

use WardenKobo\Money\Money;
use WardenKobo\Processor\ChargeResult;
use WardenKobo\Processor\PayoutResult;
use WardenKobo\Processor\ProcessorDriver;
use WardenKobo\Processor\ProcessorException;
use WardenKobo\Processor\SandboxProcessor;

it('implements the driver interface', function () {
    expect(new SandboxProcessor)->toBeInstanceOf(ProcessorDriver::class);
});

it('derives a deterministic charge id from the reference', function () {
    $p = new SandboxProcessor;
    $a = $p->charge(Money::kobo(15_500_000), 'draft-1');
    $b = $p->charge(Money::kobo(15_500_000), 'draft-1');

    expect($a)->toBeInstanceOf(ChargeResult::class)
        ->and($a->chargeId)->toBe('sbx_'.substr(hash('sha256', 'draft-1'), 0, 16))
        ->and($b->chargeId)->toBe($a->chargeId)
        ->and($a->reference)->toBe('draft-1')
        ->and($a->amount->minor())->toBe(15_500_000)
        ->and($a->status)->toBe('success');
});

it('gives different references different charge ids', function () {
    $p = new SandboxProcessor;
    expect($p->charge(Money::kobo(1), 'a')->chargeId)->not->toBe($p->charge(Money::kobo(1), 'b')->chargeId);
});

it('emits a charge.success event naming the charge and reference', function () {
    $r = (new SandboxProcessor)->charge(Money::kobo(100), 'ref-9');

    expect($r->event['type'])->toBe('charge.success')
        ->and($r->event['id'])->toBe('evt_'.$r->chargeId)
        ->and($r->event['data']['charge_id'])->toBe($r->chargeId)
        ->and($r->event['data']['reference'])->toBe('ref-9')
        ->and($r->event['data']['amount_minor'])->toBe(100);
});

it('refuses zero, negative and blank-reference charges', function (Money $m, string $ref) {
    (new SandboxProcessor)->charge($m, $ref);
})->with([
    'zero' => [fn () => Money::zero(), 'r'],
    'negative' => [fn () => Money::kobo(-5), 'r'],
    'blank ref' => [fn () => Money::kobo(5), ''],
])->throws(ProcessorException::class);

it('stubs a deterministic payout', function () {
    $p = new SandboxProcessor;
    $a = $p->payout(Money::kobo(14_775_000), 'pay-1', 'fp-seller');
    $b = $p->payout(Money::kobo(14_775_000), 'pay-1', 'fp-seller');

    expect($a)->toBeInstanceOf(PayoutResult::class)
        ->and($a->payoutId)->toBe('sbx_po_'.substr(hash('sha256', 'pay-1'), 0, 16))
        ->and($b->payoutId)->toBe($a->payoutId)
        ->and($a->amount->minor())->toBe(14_775_000)
        ->and($a->status)->toBe('success');
});

it('refuses a zero payout or blank payout reference', function (Money $m, string $ref) {
    (new SandboxProcessor)->payout($m, $ref, 'fp');
})->with([
    'zero' => [fn () => Money::zero(), 'r'],
    'blank ref' => [fn () => Money::kobo(5), ''],
])->throws(ProcessorException::class);

it('uses no floats, randomness or wall clock', function () {
    $src = file_get_contents(dirname(__DIR__, 3).'/src/Processor/SandboxProcessor.php');
    expect($src)->not->toMatch('/\bnow\s*\(|floatval|\bfloat\b|random_|mt_rand|\brand\s*\(/');
});
