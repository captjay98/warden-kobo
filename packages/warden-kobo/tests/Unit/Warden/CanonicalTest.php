<?php

declare(strict_types=1);

use WardenKobo\Warden\Canonical;
use WardenKobo\Warden\NonCanonicalPayloadException;

it('sorts keys recursively and emits compact JSON', function () {
    expect(Canonical::encode(['b' => 1, 'a' => ['z' => 2, 'y' => [3, 1]]]))
        ->toBe('{"a":{"y":[3,1],"z":2},"b":1}');
});

it('gives the same bytes whatever the key order', function () {
    $a = ['amount_minor' => 15_500_000, 'parties' => ['seller' => 's', 'buyer' => 'b']];
    $b = ['parties' => ['buyer' => 'b', 'seller' => 's'], 'amount_minor' => 15_500_000];
    expect(Canonical::encode($a))->toBe(Canonical::encode($b))
        ->and(Canonical::hash($a))->toBe(Canonical::hash($b));
});

it('keeps list order', function () {
    expect(Canonical::encode(['l' => [2, 1]]))->not->toBe(Canonical::encode(['l' => [1, 2]]));
});

it('does not escape slashes or unicode', function () {
    expect(Canonical::encode(['a' => 'x/y é']))->toBe('{"a":"x/y é"}');
});

it('rejects floats at any depth', function () {
    expect(fn () => Canonical::encode(['a' => 1.5]))->toThrow(NonCanonicalPayloadException::class);
    expect(fn () => Canonical::encode(['a' => ['b' => [2.0]]]))->toThrow(NonCanonicalPayloadException::class);
});

it('rejects non-finite numbers', function () {
    expect(fn () => Canonical::encode(['a' => NAN]))->toThrow(NonCanonicalPayloadException::class);
    expect(fn () => Canonical::encode(['a' => INF]))->toThrow(NonCanonicalPayloadException::class);
});

it('rejects values it cannot encode stably', function () {
    expect(fn () => Canonical::encode(['a' => new stdClass()]))->toThrow(NonCanonicalPayloadException::class);
    expect(fn () => Canonical::encode(['a' => "\xB1\x31"]))->toThrow(NonCanonicalPayloadException::class);
});

it('keeps null and bool', function () {
    expect(Canonical::encode(['n' => null, 't' => true, 'f' => false]))->toBe('{"f":false,"n":null,"t":true}');
});

it('matches the golden hash fixtures', function () {
    expect(Canonical::hash([]))->toBe(hash('sha256', '[]'));
    expect(Canonical::hash(['b' => 1, 'a' => 2]))
        ->toBe('d3626ac30a87e6f7a6428233b3c68299976865fa5508e4267c5415c76af7a772');
    expect(Canonical::hash(['amount_minor' => 15_500_000, 'items' => [['sku' => 'a/b', 'qty' => 2]]]))
        ->toBe('d0b3a8a154c5278e42adc20ba49c9b6ead83c4a2bd65ac037323278ce2d65805');
});
