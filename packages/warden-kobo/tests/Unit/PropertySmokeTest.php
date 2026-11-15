<?php

declare(strict_types=1);

use Eris\Generators;
use Eris\TestTrait;

uses(TestTrait::class);

// Smoke property test (R2.3, R11.6): the property library runs under the pinned PHP and PHPUnit.
it('adds integers commutatively and associatively', function () {
    $this->limitTo(50)->forAll(
        Generators::choose(-1_000_000, 1_000_000),
        Generators::choose(-1_000_000, 1_000_000),
        Generators::choose(-1_000_000, 1_000_000),
    )->then(function (int $a, int $b, int $c): void {
        expect($a + $b)->toBe($b + $a)
            ->and(($a + $b) + $c)->toBe($a + ($b + $c));
    });
});
