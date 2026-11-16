<?php

declare(strict_types=1);

use WardenKobo\Testing\PartyRouteMatrix;

// 16B.1 (R27.1, R27.4): every read route that shows a deal runs the package's SweepOnRead middleware first, so a deadline
// that passed with no visitor is applied before the page renders. A new deal route without it turns this red.

it('runs sweep-on-read on every GET route that shows a deal', function () {
    $prefixes = ['orders.', 'console', 'chat', 'proofs.'];
    $listed = collect(app('router')->getRoutes()->getRoutes())->filter(fn ($r) => in_array('GET', $r->methods(), true)
        && array_filter($prefixes, fn (string $p): bool => str_starts_with((string) $r->getName(), $p)))->count();

    expect($listed)->toBeGreaterThan(5)
        ->and(PartyRouteMatrix::routesWithoutSweep($prefixes))->toBe([]);
});
