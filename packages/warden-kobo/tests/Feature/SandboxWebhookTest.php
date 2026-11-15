<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Tests\Support\LedgerSeed;
use WardenKobo\Warden\Warden;

uses(DatabaseMigrations::class);

function wkHookSecret(): string
{
    return 'test-sandbox-secret';
}

beforeEach(function () {
    config()->set('warden-kobo.webhook_secret', wkHookSecret());
});

/** @return array{0: int, 1: string, 2: array<string, mixed>} workspace, charge id, event */
function wkHookApproved(int $total = 15500000): array
{
    $ws = LedgerSeed::workspace();
    $warden = new Warden($ws, new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z')));
    $draft = $warden->draft(['total_minor' => $total], 'p');
    $warden->approve($draft, $draft->payloadHash, 'a');

    $key = (string) DB::table('kobo_postings')->where('idempotency_key', 'like', 'fund:%')->value('idempotency_key');
    $chargeId = substr($key, strlen('fund:'));

    return [$ws, $chargeId, wkHookEvent($ws, $draft->id, $chargeId, $total)];
}

/** @return array<string, mixed> */
function wkHookEvent(int $ws, int $draftId, string $chargeId, int $total): array
{
    return [
        'id' => 'evt_'.$chargeId,
        'type' => 'charge.success',
        'data' => ['charge_id' => $chargeId, 'reference' => "ws{$ws}:draft{$draftId}", 'amount_minor' => $total],
    ];
}

/** @param array<string, mixed> $event */
function wkHookPost(array $event, ?string $signature = null)
{
    $body = json_encode($event, JSON_THROW_ON_ERROR);
    $signature ??= hash_hmac('sha256', $body, wkHookSecret());

    return test()->call('POST', '/webhooks/sandbox', [], [], [], [
        'HTTP_X_SIGNATURE' => $signature,
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
    ], $body);
}

/** @return array<string, int> */
function wkHookLedger(): array
{
    return [
        'postings' => DB::table('kobo_postings')->count(),
        'entries' => DB::table('kobo_entries')->count(),
        'holds' => DB::table('kobo_holds')->count(),
        'deals' => DB::table('escrow_deals')->count(),
        'events' => DB::table('escrow_events')->count(),
    ];
}

it('never places a hold: a charge with no approval is stored, flagged unmatched and not funded', function () {
    $ws = LedgerSeed::workspace();
    $event = wkHookEvent($ws, 999, 'sbx_deadbeefdeadbeef', 5000);
    $before = wkHookLedger();

    wkHookPost($event)->assertOk()->assertJson(['status' => 'unmatched', 'duplicate' => false]);

    expect((bool) DB::table('webhook_events')->where('workspace_id', $ws)->value('unmatched'))->toBeTrue()
        ->and(wkHookLedger())->toBe($before);
});

it('flags unmatched when the charge id differs from the funded charge', function () {
    [$ws, , $event] = wkHookApproved();
    $event['id'] = 'evt_other';
    $event['data']['charge_id'] = 'sbx_0000000000000000';
    $before = wkHookLedger();

    wkHookPost($event)->assertOk()->assertJson(['status' => 'unmatched']);

    expect((bool) DB::table('webhook_events')->where('workspace_id', $ws)->value('unmatched'))->toBeTrue()
        ->and(wkHookLedger())->toBe($before);
});

it('does not store an event whose reference names no workspace', function () {
    $event = ['id' => 'evt_x', 'type' => 'charge.success', 'data' => ['charge_id' => 'sbx_1', 'reference' => 'nonsense', 'amount_minor' => 1]];

    wkHookPost($event)->assertStatus(202)->assertJson(['status' => 'unmatched']);

    expect(DB::table('webhook_events')->count())->toBe(0);
});

it('refuses every request when no secret is configured', function () {
    config()->set('warden-kobo.webhook_secret', '');
    [, , $event] = wkHookApproved();
    $body = json_encode($event, JSON_THROW_ON_ERROR);

    test()->call('POST', '/webhooks/sandbox', [], [], [], ['HTTP_X_SIGNATURE' => hash_hmac('sha256', $body, ''), 'CONTENT_TYPE' => 'application/json'], $body)
        ->assertStatus(401);
});

it('refuses a malformed body with 400 after a valid signature', function () {
    $body = 'not json';
    test()->call('POST', '/webhooks/sandbox', [], [], [], ['HTTP_X_SIGNATURE' => hash_hmac('sha256', $body, wkHookSecret())], $body)
        ->assertStatus(400);
});

it('answers 401 to a bad or missing signature and records nothing', function () {
    [, , $event] = wkHookApproved();
    $before = wkHookLedger();

    wkHookPost($event, str_repeat('0', 64))->assertStatus(401);
    wkHookPost($event, '')->assertStatus(401);

    expect(wkHookLedger())->toBe($before)->and(DB::table('webhook_events')->count())->toBe(0);
});

it('reconciles the first notification after approval and leaves the ledger unchanged', function () {
    [$ws, $chargeId, $event] = wkHookApproved();
    $before = wkHookLedger();

    wkHookPost($event)->assertOk()->assertJson(['status' => 'reconciled', 'duplicate' => false]);

    $row = DB::table('webhook_events')->where('workspace_id', $ws)->first();
    expect($row->event_id)->toBe('evt_'.$chargeId)->and($row->type)->toBe('charge.success')
        ->and((bool) $row->unmatched)->toBeFalse()
        ->and(wkHookLedger())->toBe($before);
});

it('returns the stored result for a duplicate and writes zero rows', function () {
    [, , $event] = wkHookApproved();
    wkHookPost($event)->assertOk();
    $before = wkHookLedger();

    wkHookPost($event)->assertOk()->assertJson(['status' => 'reconciled', 'duplicate' => true]);
    wkHookPost($event)->assertOk()->assertJson(['duplicate' => true]);

    expect(wkHookLedger())->toBe($before)->and(DB::table('webhook_events')->count())->toBe(1);
});
