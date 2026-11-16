<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Mcp\Gateway\DraftGateway as WardenDraftGateway;
use WardenKobo\Tests\Support\LedgerSeed;
use WardenKobo\Warden\DraftExpiredException;
use WardenKobo\Warden\DraftLimitException;
use WardenKobo\Warden\DraftNotOpenException;
use WardenKobo\Warden\Warden;

// 9B.3 (cancelDraft, approve refuses cancelled) and 9B.4 (origin metadata, limits, gateway). R20.1, R20.14, R20.18, R5.2.

uses(DatabaseMigrations::class);

/** @return array{ws:int, clock:FakeClock, warden:Warden} */
function wkDraftWorld(): array
{
    $ws = LedgerSeed::workspace();
    $clock = new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z'));

    return ['ws' => $ws, 'clock' => $clock, 'warden' => new Warden($ws, $clock)];
}

function wkLedgerRows(): int
{
    return DB::table('kobo_postings')->count() + DB::table('kobo_entries')->count() + DB::table('kobo_holds')->count();
}

it('cancels an open draft, writes a reject_draft event and touches no ledger row', function () {
    $t = wkDraftWorld();
    $draft = $t['warden']->draft(['total_minor' => 100], 'p');
    $before = wkLedgerRows();

    $t['warden']->cancelDraft($draft, 'proposer:mcp', "cancel:{$draft->id}");

    expect(DB::table('warden_drafts')->where('id', $draft->id)->value('cancelled_at'))->not->toBeNull()
        ->and(wkLedgerRows())->toBe($before);
    $event = DB::table('escrow_events')->where('draft_id', $draft->id)->first();
    expect($event->event)->toBe('reject_draft')->and($event->from_state)->toBe('drafted')->and($event->to_state)->toBe('cancelled')
        ->and($event->deal_id)->toBeNull();
});

it('records what replaced a cancelled draft in the event meta', function () {
    $t = wkDraftWorld();
    $old = $t['warden']->draft(['total_minor' => 100], 'p');

    $t['warden']->cancelDraft($old, 'proposer:mcp', 'k', replacedByRef: 'ABCDEFGHJKMN');

    expect(json_decode((string) DB::table('escrow_events')->where('draft_id', $old->id)->value('meta'), true))->toBe(['replaced_by' => 'ABCDEFGHJKMN']);
});

it('replays a cancel by key without a second event', function () {
    $t = wkDraftWorld();
    $draft = $t['warden']->draft(['total_minor' => 100], 'p');

    $t['warden']->cancelDraft($draft, 'proposer:mcp', 'same');
    $t['warden']->cancelDraft($draft, 'proposer:mcp', 'same');

    expect(DB::table('escrow_events')->where('draft_id', $draft->id)->count())->toBe(1);
});

it('refuses to cancel an approved, an already cancelled and an expired draft', function () {
    $t = wkDraftWorld();
    $approved = $t['warden']->draft(['total_minor' => 100], 'p');
    $t['warden']->approve($approved, $approved->payloadHash, 'a');
    $cancelled = $t['warden']->draft(['total_minor' => 200], 'p');
    $t['warden']->cancelDraft($cancelled, 'p', 'c1');
    $expired = $t['warden']->draft(['total_minor' => 300], 'p');
    $t['clock']->advanceHours(25);

    expect(fn () => $t['warden']->cancelDraft($approved, 'p', 'x1'))->toThrow(DraftNotOpenException::class);
    expect(fn () => $t['warden']->cancelDraft($cancelled, 'p', 'x2'))->toThrow(DraftNotOpenException::class);
    expect(fn () => $t['warden']->cancelDraft($expired, 'p', 'x3'))->toThrow(DraftNotOpenException::class);
});

it('approve refuses a cancelled draft and leaves nothing behind', function () {
    $t = wkDraftWorld();
    $draft = $t['warden']->draft(['total_minor' => 100], 'p');
    $t['warden']->cancelDraft($draft, 'p', 'c');
    $before = wkLedgerRows();

    expect(fn () => $t['warden']->approve($draft, $draft->payloadHash, 'a'))->toThrow(DraftNotOpenException::class);
    expect(wkLedgerRows())->toBe($before)->and(DB::table('escrow_deals')->count())->toBe(0)->and(DB::table('kobo_holds')->count())->toBe(0);
});

it('an expired draft is a DraftNotOpenException too', function () {
    expect(is_subclass_of(DraftExpiredException::class, DraftNotOpenException::class))->toBeTrue();
});

it('writes ref, origin, a cleaned label and the token id without changing payload or hash', function () {
    $t = wkDraftWorld();
    $payload = ['total_minor' => 15_500_000, 'item' => ['amount_minor' => 15_000_000]];

    $app = $t['warden']->draft($payload, 'p');
    $mcp = $t['warden']->draft($payload, 'p', DraftOrigin::Mcp, "My\x00 AI\n".str_repeat('x', 100), 77);

    expect($app->payloadHash)->toBe($mcp->payloadHash);
    $row = DB::table('warden_drafts')->where('id', $mcp->id)->first();
    expect($row->origin)->toBe('mcp')->and((int) $row->origin_token_id)->toBe(77)->and($row->ref)->toMatch('/^[0-9A-HJKMNP-TV-Z]{12}$/')
        ->and($row->origin_label)->not->toContain("\x00")->not->toContain("\n")->and(mb_strlen($row->origin_label))->toBe(80);
    $appRow = DB::table('warden_drafts')->where('id', $app->id)->first();
    expect($appRow->origin)->toBe('app')->and($appRow->origin_label)->toBeNull()->and($appRow->ref)->not->toBe($row->ref);
});

it('the gateway refuses a draft over the open cap and counts every origin together', function () {
    $t = wkDraftWorld();
    config()->set('warden-kobo.mcp.max_open_drafts', 2);
    $gw = new WardenDraftGateway($t['warden'], $t['clock'], 'my ai', 5, 'mcp:5');
    $input = ['parties' => ['approver' => 'b'], 'item' => ['description' => 'x', 'amount_minor' => 1000], 'carrier_fee_minor' => 100, 'fee_bps' => 0, 'payout_accounts' => []];

    $t['warden']->draft(['total_minor' => 1], 'app'); // an app draft counts toward the same cap
    $gw->draft($input, DraftOrigin::Mcp);

    expect(fn () => $gw->draft($input, DraftOrigin::Mcp))->toThrow(DraftLimitException::class);
});

it('the gateway previews without storing and cancels through the same facade', function () {
    $t = wkDraftWorld();
    $gw = new WardenDraftGateway($t['warden'], $t['clock'], 'my ai', 5, 'mcp:5');
    $input = ['parties' => ['approver' => 'b'], 'item' => ['description' => 'x', 'amount_minor' => 1000], 'carrier_fee_minor' => 100, 'fee_bps' => 0, 'payout_accounts' => []];

    expect($gw->preview($input)['total_minor'])->toBe(1100)->and(DB::table('warden_drafts')->count())->toBe(0);
    $draft = $gw->draft($input, DraftOrigin::Mcp);
    $gw->cancel($draft, DraftOrigin::Mcp);

    expect(DB::table('warden_drafts')->where('id', $draft->id)->value('cancelled_at'))->not->toBeNull();
});

it('a cancelled draft frees its place under the cap', function () {
    $t = wkDraftWorld();
    config()->set('warden-kobo.mcp.max_open_drafts', 1);
    $a = $t['warden']->draft(['total_minor' => 1], 'p');
    $t['warden']->cancelDraft($a, 'p', 'c');

    \WardenKobo\Warden\DraftLimit::assertRoom($t['ws'], $t['clock']);
    expect(true)->toBeTrue();
});

it('the cap is enforced by Warden::draft itself, so every door (app screen, chat, MCP) meets the same rule', function () {
    $t = wkDraftWorld();
    config()->set('warden-kobo.mcp.max_open_drafts', 2);
    $t['warden']->draft(['total_minor' => 1], 'app');
    $t['warden']->draft(['total_minor' => 2], 'app');

    expect(fn () => $t['warden']->draft(['total_minor' => 3], 'app'))->toThrow(DraftLimitException::class);
    expect(DB::table('warden_drafts')->count())->toBe(2);
});

it('counts open drafts with the workspace clock: an expired one frees its place', function () {
    $t = wkDraftWorld();
    config()->set('warden-kobo.mcp.max_open_drafts', 1);
    $t['warden']->draft(['total_minor' => 1], 'app');
    $t['clock']->advanceHours(24);

    $t['warden']->draft(['total_minor' => 2], 'app');
    expect(DB::table('warden_drafts')->count())->toBe(2);
});
