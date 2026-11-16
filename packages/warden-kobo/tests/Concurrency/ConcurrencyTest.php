<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Escrow\Escrow;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Escrow\IllegalTransitionException;
use WardenKobo\Tests\Support\ArrayPayoutAccountResolver;
use WardenKobo\Tests\Support\LedgerInvariants;
use WardenKobo\Tests\Support\Workers;
use WardenKobo\Warden\Warden;
use WardenKobo\Workspace\Workspace;

// 6.6 P6 (sweep once, N times, concurrently) and 6.7 P5 (release vs release, release vs reject). Real Postgres, real processes.
// Workers read the committed rows, so these tests use DatabaseMigrations like the other Feature tests.

uses(DatabaseMigrations::class);

const WK_NOW = '2026-11-15T12:00:00Z';

/** @return array{ws:int, id:int, fp:array<string,string>, escrow:Escrow} */
function wkRaceDeal(?int $ws = null): array
{
    $ws ??= Workspace::create(['name' => 'w'.random_int(1, 1_000_000)])->id;
    $clock = new FakeClock(CarbonImmutable::parse(WK_NOW));
    $warden = new Warden($ws, $clock);
    $draft = $warden->draft([
        'total_minor' => 15_500_000, 'item' => ['amount_minor' => 15_000_000], 'carrier_fee_minor' => 500_000, 'platform_fee_minor' => 225_000,
        'payout_accounts' => ['seller' => 'fp-s', 'carrier' => 'fp-c'],
    ], 'p');
    $deal = $warden->approve($draft, $draft->payloadHash, 'a');
    $fp = ["{$deal->id}|seller" => 'fp-s', "{$deal->id}|carrier" => 'fp-c'];

    return ['ws' => $ws, 'id' => $deal->id, 'fp' => $fp, 'escrow' => new Escrow($ws, $clock, new ArrayPayoutAccountResolver($fp))];
}

function wkArrive(array $t): void
{
    $t['escrow']->apply($t['id'], EscrowEvent::Dispatch, 'seller', 'd');
    $t['escrow']->apply($t['id'], EscrowEvent::Arrive, 'carrier', 'a');
}

function wkApplySpec(array $t, string $event, string $key, string $now = WK_NOW): array
{
    return ['action' => 'apply', 'workspace' => $t['ws'], 'deal' => $t['id'], 'event' => $event, 'role' => 'carrier', 'key' => $key, 'now' => $now, 'fingerprints' => $t['fp']];
}

it('P5: two simultaneous releases give exactly one outcome and one refusal', function () {
    foreach (range(1, 4) as $round) {
        $t = wkRaceDeal();
        wkArrive($t);
        $entriesBefore = DB::table('kobo_entries')->count();

        $out = Workers::race([wkApplySpec($t, 'release', "r{$round}a"), wkApplySpec($t, 'release', "r{$round}b")]);

        $ok = array_values(array_filter($out, fn ($o) => $o['ok'] === true));
        $refused = array_values(array_filter($out, fn ($o) => $o['ok'] === false));
        expect($ok)->toHaveCount(1, json_encode($out))->and($refused)->toHaveCount(1)->and($refused[0]['error'])->toBe(IllegalTransitionException::class);
        expect(DB::table('escrow_deals')->where('id', $t['id'])->value('state'))->toBe('completed_released')
            ->and(DB::table('kobo_entries')->count() - $entriesBefore)->toBeGreaterThan(0)
            ->and(DB::table('escrow_events')->where('deal_id', $t['id'])->where('event', 'release')->count())->toBe(1)
            ->and(LedgerInvariants::violation($t['ws']))->toBeNull();
    }
})->group('concurrency');

it('P5: release against reject: one wins, the other is refused, never both', function () {
    $winners = [];
    foreach (range(1, 6) as $round) {
        $t = wkRaceDeal();
        wkArrive($t);

        $out = Workers::race([wkApplySpec($t, 'release', "x{$round}a"), wkApplySpec($t, 'reject_parcel', "x{$round}b")]);

        $ok = array_values(array_filter($out, fn ($o) => $o['ok'] === true));
        expect($ok)->toHaveCount(1, json_encode($out));
        $state = DB::table('escrow_deals')->where('id', $t['id'])->value('state');
        expect($state)->toBeIn(['completed_released', 'rejected_in_return_transit'])
            ->and(DB::table('escrow_events')->where('deal_id', $t['id'])->whereIn('event', ['release', 'reject_parcel'])->count())->toBe(1)
            ->and(LedgerInvariants::violation($t['ws']))->toBeNull();
        $winners[] = $state;
    }
})->group('concurrency');

it('P6: sweeping once, many times, and from concurrent workers acts once per transition', function () {
    $deals = [wkRaceDeal(), wkRaceDeal(), wkRaceDeal()];
    wkArrive($deals[1]);
    $later = CarbonImmutable::parse(WK_NOW)->addHours(30)->toIso8601String();
    $specs = array_map(fn () => ['action' => 'sweep', 'now' => $later, 'fingerprints' => array_merge(...array_column($deals, 'fp'))], range(1, 4));

    $out = Workers::race($specs);

    foreach ($out as $o) {
        expect($o['ok'])->toBeTrue(json_encode($o));
    }
    $states = DB::table('escrow_deals')->orderBy('id')->pluck('state')->all();
    expect($states)->toBe(['expired_refunded', 'arrived', 'expired_refunded']); // the arrived deal's pickup clock has not run out
    $sweepEvents = DB::table('escrow_events')->where('idempotency_key', 'like', 'sweep:%')->count();
    expect($sweepEvents)->toBe(2);
    $world = [DB::table('kobo_entries')->count(), DB::table('kobo_postings')->count(), $sweepEvents];

    $again = Workers::race([['action' => 'sweep', 'now' => $later, 'fingerprints' => []], ['action' => 'sweep', 'now' => $later, 'fingerprints' => []]]);
    expect(array_column($again, 'ok'))->toBe([true, true])
        ->and([DB::table('kobo_entries')->count(), DB::table('kobo_postings')->count(), DB::table('escrow_events')->where('idempotency_key', 'like', 'sweep:%')->count()])->toBe($world);
    foreach (DB::table('workspaces')->pluck('id') as $ws) {
        expect(LedgerInvariants::violation($ws))->toBeNull();
    }
})->group('concurrency');


it('9B.3: approve versus cancel on the same draft gives exactly one winner and one clear refusal', function () {
    $outcomes = [];
    foreach (range(1, 6) as $round) {
        $ws = Workspace::create(['name' => 'w'.random_int(1, 1_000_000)])->id;
        $draft = (new Warden($ws, new FakeClock(CarbonImmutable::parse(WK_NOW))))->draft(['total_minor' => 1_000_000], 'p');

        $out = Workers::race([
            ['action' => 'approve', 'workspace' => $ws, 'draft' => $draft->id, 'now' => WK_NOW],
            ['action' => 'cancel_draft', 'workspace' => $ws, 'draft' => $draft->id, 'key' => "c{$round}", 'now' => WK_NOW],
        ]);

        $ok = array_values(array_filter($out, fn ($o) => $o['ok'] === true));
        $refused = array_values(array_filter($out, fn ($o) => $o['ok'] === false));
        expect($ok)->toHaveCount(1, json_encode($out))->and($refused)->toHaveCount(1)
            ->and($refused[0]['error'])->toBe(\WardenKobo\Warden\DraftNotOpenException::class);

        $approved = DB::table('warden_approvals')->where('draft_id', $draft->id)->exists();
        $cancelled = DB::table('warden_drafts')->where('id', $draft->id)->value('cancelled_at') !== null;
        expect($approved xor $cancelled)->toBeTrue();
        if ($cancelled) {
            expect(DB::table('kobo_holds')->where('workspace_id', $ws)->count())->toBe(0)->and(DB::table('escrow_deals')->where('draft_id', $draft->id)->exists())->toBeFalse();
        }
        $outcomes[] = $approved ? 'approved' : 'cancelled';
    }
})->group('concurrency');

it('P6 with sweep-on-read callers: hourly sweep, sweep-on-read and a late person event together act once per transition (R27.7)', function () {
    $deals = [wkRaceDeal(), wkRaceDeal(), wkRaceDeal()];
    wkArrive($deals[1]);
    $later = CarbonImmutable::parse(WK_NOW)->addHours(30)->toIso8601String();
    $fps = array_merge(...array_column($deals, 'fp'));
    $specs = [
        ['action' => 'sweep', 'now' => $later, 'fingerprints' => $fps],
        ['action' => 'sweep_read', 'now' => $later, 'fingerprints' => $fps, 'workspace' => $deals[0]['ws'], 'ids' => [$deals[0]['id']]],
        ['action' => 'sweep_read', 'now' => $later, 'fingerprints' => $fps, 'workspace' => $deals[2]['ws'], 'ids' => [$deals[2]['id']]],
        ['action' => 'person', 'now' => $later, 'fingerprints' => $fps, 'workspace' => $deals[0]['ws'], 'deal' => $deals[0]['id'], 'event' => 'dispatch', 'role' => 'seller', 'key' => 'late-dispatch'],
    ];

    $out = Workers::race($specs);

    foreach (array_slice($out, 0, 3) as $o) {
        expect($o['ok'])->toBeTrue(json_encode($o));
    }
    // The late dispatch met the swept state, whichever worker swept first.
    expect($out[3]['ok'])->toBeFalse(json_encode($out[3]))->and($out[3]['error'])->toBe(IllegalTransitionException::class)
        ->and(DB::table('escrow_events')->where('idempotency_key', 'late-dispatch')->count())->toBe(0);
    expect(DB::table('escrow_deals')->orderBy('id')->pluck('state')->all())->toBe(['expired_refunded', 'arrived', 'expired_refunded'])
        ->and(DB::table('escrow_events')->where('idempotency_key', 'like', 'sweep:%')->count())->toBe(2);
    $world = [DB::table('kobo_entries')->count(), DB::table('kobo_postings')->count()];

    $again = Workers::race([
        ['action' => 'sweep_read', 'now' => $later, 'fingerprints' => $fps, 'workspace' => $deals[0]['ws'], 'ids' => [$deals[0]['id']]],
        ['action' => 'sweep_read', 'now' => $later, 'fingerprints' => $fps, 'workspace' => $deals[2]['ws'], 'ids' => [$deals[2]['id']]],
    ]);
    expect(array_column($again, 'ok'))->toBe([true, true])
        ->and([DB::table('kobo_entries')->count(), DB::table('kobo_postings')->count()])->toBe($world)
        ->and(DB::table('escrow_events')->where('idempotency_key', 'like', 'sweep:%')->count())->toBe(2);
    foreach (DB::table('workspaces')->pluck('id') as $ws) {
        expect(LedgerInvariants::violation($ws))->toBeNull();
    }
})->group('concurrency');
