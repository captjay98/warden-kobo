<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Mcp\Gateway\DraftGateway;
use WardenKobo\Tests\Support\LedgerSeed;
use WardenKobo\Warden\DraftRef;
use WardenKobo\Warden\Warden;

// 11B.2 (design 19.5, R20.17): a revision names its replacement before the old draft is cancelled, so the open-draft
// cap is not tripped at the cap and the cancel event can say which draft replaced it.

uses(DatabaseMigrations::class);

it('generates a 12-character Crockford ref', function () {
    expect(DraftRef::generate())->toMatch('/\A[0-9A-HJKMNP-TV-Z]{12}\z/');
});

it('uses a ref chosen by the caller and refuses one that is already taken', function () {
    $ws = LedgerSeed::workspace();
    $warden = new Warden($ws, new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z')));
    $ref = DraftRef::generate();

    $draft = $warden->draft(['total_minor' => 100], 'p', DraftOrigin::Mcp, 'x', null, $ref);

    expect($draft->ref)->toBe($ref);
    expect(fn () => $warden->draft(['total_minor' => 100], 'p', DraftOrigin::Mcp, 'x', null, $ref))->toThrow(RuntimeException::class);
});

it('cancel then redraft through the gateway works at the cap and records replaced_by', function () {
    config()->set('warden-kobo.mcp.max_open_drafts', 1);
    $ws = LedgerSeed::workspace();
    $clock = new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z'));
    $gw = DraftGateway::forWorkspace($ws, $clock, 'Kiro', null, 'mcp:1');
    $old = $gw->draft(['parties' => [], 'item' => ['amount_minor' => 100], 'carrier_fee_minor' => 0, 'fee_bps' => 0], DraftOrigin::Mcp);
    $new = DraftRef::generate();

    DB::transaction(function () use ($gw, $old, $new) {
        $gw->cancel($old, DraftOrigin::Mcp, $new);
        $gw->draft(['parties' => [], 'item' => ['amount_minor' => 200], 'carrier_fee_minor' => 0, 'fee_bps' => 0], DraftOrigin::Mcp, $new);
    });

    expect(DB::table('warden_drafts')->whereNull('cancelled_at')->pluck('ref')->all())->toBe([$new])
        ->and(json_decode((string) DB::table('escrow_events')->where('event', 'reject_draft')->value('meta'), true))->toBe(['replaced_by' => $new]);
});
