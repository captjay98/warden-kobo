<?php

declare(strict_types=1);

use WardenKobo\Escrow\DealWindows;
use WardenKobo\Escrow\InvalidWindowException;
use WardenKobo\Tests\TestCase;

uses(TestCase::class);

// deal-deadlines D1.1 (DL-R3.1 to R3.4, R4.5, R5.1)

it('fills every missing step from the config defaults', function () {
    expect(DealWindows::fromInput([])->toArray())->toBe(['collection' => 48, 'dispatch' => 24, 'pickup' => 48, 'return' => 72, 'transit' => 72])
        ->and(DealWindows::fromInput(['transit' => 96])->hours('transit'))->toBe(96)
        ->and(DealWindows::fromInput(['transit' => 96])->hours('dispatch'))->toBe(24);
});

it('refuses an unknown step, a string, a float, zero and a negative by name', function (array $given, string $step) {
    try {
        DealWindows::fromInput($given);
        $this->fail('expected a refusal');
    } catch (InvalidWindowException $e) {
        expect($e->step)->toBe($step)->and($e->getMessage())->toContain($step);
    }
})->with([
    'unknown' => [['teleport' => 5], 'teleport'],
    'string' => [['transit' => '24'], 'transit'],
    'float' => [['dispatch' => 24.0], 'dispatch'],
    'zero' => [['dispatch' => 0], 'dispatch'],
    'negative' => [['transit' => -3], 'transit'],
]);

it('refuses an adjustable step outside its bounds and a fixed step that is not its default', function () {
    foreach ([['dispatch' => 11], ['dispatch' => 73], ['transit' => 11], ['transit' => 169], ['pickup' => 49], ['return' => 1], ['collection' => 47]] as $given) {
        expect(fn () => DealWindows::fromInput($given))->toThrow(InvalidWindowException::class);
    }
    expect(DealWindows::fromInput(['dispatch' => 12, 'transit' => 168, 'pickup' => 48])->hours('transit'))->toBe(168)
        ->and(DealWindows::fromInput(['dispatch' => 72, 'transit' => 12])->hours('dispatch'))->toBe(72);
});

it('every adjustable default lies inside its bounds', function () {
    foreach (['dispatch', 'transit'] as $step) {
        $b = DealWindows::bounds($step);
        $d = DealWindows::defaults()->hours($step);
        expect($d >= $b['min'] && $d <= $b['max'])->toBeTrue();
    }
    expect(DealWindows::bounds('pickup'))->toBeNull();
});

it('a payload of version 1 or without windows_hours gives null', function () {
    $w = DealWindows::fromInput(['transit' => 96])->toArray();
    expect(DealWindows::fromPayload(['version' => 1, 'windows_hours' => $w]))->toBeNull()
        ->and(DealWindows::fromPayload(['version' => 2]))->toBeNull()
        ->and(DealWindows::fromPayload(['version' => 2, 'windows_hours' => ['dispatch' => 24]]))->toBeNull()
        ->and(DealWindows::fromPayload(['version' => 2, 'windows_hours' => $w])?->hours('transit'))->toBe(96);
});
