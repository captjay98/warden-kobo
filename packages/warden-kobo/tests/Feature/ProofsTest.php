<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Escrow\Proofs;
use WardenKobo\Tests\Support\LedgerSeed;
use WardenKobo\Warden\Warden;

// 10.4 support: proofs are stored by the package (apps never write escrow_* tables, R12.2).

uses(DatabaseMigrations::class);

it('records a proof for a deal in the workspace and reads it back; another workspace cannot', function () {
    $ws = LedgerSeed::workspace();
    $clock = new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z'));
    $w = new Warden($ws, $clock);
    $d = $w->draft(['total_minor' => 100], 'p');
    $deal = $w->approve($d, $d->payloadHash, 'a');
    $proofs = new Proofs($ws, $clock);

    $id = $proofs->record($deal->id, 'dispatch', ['photo_path' => 'proofs/x.jpg', 'sealed' => true, 'carrier_phone' => '08012345678']);

    expect($proofs->forDeal($deal->id))->toHaveCount(1)
        ->and($proofs->find($id)['meta'])->toEqual(['photo_path' => 'proofs/x.jpg', 'sealed' => true, 'carrier_phone' => '08012345678'])
        ->and((new Proofs(LedgerSeed::workspace(), $clock))->find($id))->toBeNull();
    expect(fn () => $proofs->record($deal->id, 'teleport', []))->toThrow(InvalidArgumentException::class);
    expect(fn () => (new Proofs(LedgerSeed::workspace(), $clock))->record($deal->id, 'dispatch', []))->toThrow(RuntimeException::class);
});
