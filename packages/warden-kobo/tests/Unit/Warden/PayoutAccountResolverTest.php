<?php

declare(strict_types=1);

use WardenKobo\Tests\Support\ArrayPayoutAccountResolver;
use WardenKobo\Warden\PayoutAccountResolver;

it('returns the current fingerprint per payee and reflects a swap', function () {
    $r = new ArrayPayoutAccountResolver(['d1|seller' => 'fp-a', 'd1|carrier' => 'fp-c']);

    expect($r)->toBeInstanceOf(PayoutAccountResolver::class)
        ->and($r->fingerprint('d1', 'seller'))->toBe('fp-a')
        ->and($r->fingerprint('d1', 'carrier'))->toBe('fp-c');

    $r->set('d1', 'seller', 'fp-swapped');
    expect($r->fingerprint('d1', 'seller'))->toBe('fp-swapped')
        ->and($r->fingerprint('d1', 'carrier'))->toBe('fp-c');
});

it('fails loudly for an unknown payee', function () {
    (new ArrayPayoutAccountResolver)->fingerprint('d1', 'seller');
})->throws(RuntimeException::class);
