<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use WardenKobo\Deals\DealRow;
use WardenKobo\Deals\MyDeals;

// Tour B5: open drafts are their own group; expired drafts and finished deals are out of the live list.

function wkRow(string $ref, string $state, ?string $deadline, string $kind = 'deal'): DealRow
{
    return new DealRow($kind, $ref, 'x', 'buyer', $state, null, null, $deadline === null ? null : CarbonImmutable::parse($deadline), null);
}

it('B5: live deals, open drafts and finished deals are separate, and an expired draft is in none', function () {
    $now = CarbonImmutable::parse('2026-11-21T12:00:00Z');
    $g = MyDeals::groups([
        wkRow('LIVE', 'funded', '2026-11-22T12:00:00Z'),
        wkRow('DRAFT', 'drafted', '2026-11-22T10:00:00Z'),
        wkRow('OLD', 'drafted', '2026-11-21T11:59:59Z'),
        wkRow('DONE', 'completed_released', null),
        wkRow('INV', 'invited', '2026-11-23T12:00:00Z', 'invite'),
    ], $now);

    expect(array_map(fn ($r) => $r->ref, $g['live']))->toBe(['LIVE', 'INV'])
        ->and(array_map(fn ($r) => $r->ref, $g['drafts']))->toBe(['DRAFT'])
        ->and(array_map(fn ($r) => $r->ref, $g['finished']))->toBe(['DONE']);
});
