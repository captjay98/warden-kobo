<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Kobo\Kobo;
use WardenKobo\Kobo\KoboException;
use WardenKobo\Tests\Support\Gen;
use WardenKobo\Tests\Support\LedgerSeed;

uses(DatabaseMigrations::class);

/** Every ledger invariant of design 4.2, read from real rows. Returns a failure message or null. */
function wkLedgerViolation(int $ws): ?string
{
    $bad = DB::select("SELECT posting_id FROM kobo_entries GROUP BY posting_id HAVING SUM(CASE WHEN direction = 'debit' THEN amount_minor ELSE -amount_minor END) <> 0");
    if ($bad !== []) {
        return 'unbalanced posting '.$bad[0]->posting_id;
    }
    $totals = DB::selectOne("SELECT COALESCE(SUM(CASE WHEN direction = 'debit' THEN amount_minor ELSE 0 END), 0) AS d, COALESCE(SUM(CASE WHEN direction = 'credit' THEN amount_minor ELSE 0 END), 0) AS c FROM kobo_entries");
    if ((int) $totals->d !== (int) $totals->c) {
        return "global debit {$totals->d} != credit {$totals->c}";
    }

    $net = fn (string $kind) => (int) DB::selectOne(
        "SELECT COALESCE(SUM(CASE WHEN e.direction = 'credit' THEN e.amount_minor ELSE -e.amount_minor END), 0) AS n FROM kobo_entries e JOIN kobo_accounts a ON a.id = e.account_id WHERE a.workspace_id = ? AND a.kind = ?",
        [$ws, $kind]
    )->n;

    $holdsRemaining = 0;
    foreach (DB::table('kobo_holds')->where('workspace_id', $ws)->get() as $h) {
        $placed = (int) $h->placed_minor;
        $remaining = (int) $h->remaining_minor;
        $frozen = (int) $h->frozen_minor;
        $acct = (int) DB::table('kobo_accounts')->where(['workspace_id' => $ws, 'kind' => 'hold', 'ref' => "hold:{$h->deal_id}"])->value('id');
        $out = (int) DB::table('kobo_entries')->where('account_id', $acct)->where('direction', 'debit')->sum('amount_minor');
        if ($placed !== $remaining + $out) {
            return "hold {$h->deal_id}: placed {$placed} != remaining {$remaining} + paid out/refunded {$out}";
        }
        if ($frozen < 0 || $frozen > $remaining) {
            return "hold {$h->deal_id}: frozen {$frozen} outside 0..{$remaining}";
        }
        if ($h->status === 'closed' && $remaining !== 0) {
            return "hold {$h->deal_id}: closed with {$remaining} remaining";
        }
        $holdsRemaining += $remaining;
    }

    $totalIn = -$net('processor_clearing');
    $spread = $holdsRemaining + $net('party') + $net('platform_fee');
    if ($totalIn !== $spread) {
        return "total_in {$totalIn} != holds+parties+fee {$spread}";
    }
    if ($net('hold') !== $holdsRemaining) {
        return "hold accounts {$net('hold')} != hold rows {$holdsRemaining}";
    }

    return null;
}

function wkWorld(): array
{
    $rows = fn (string $t) => DB::table($t)->orderBy('id')->get()->map(fn ($r) => (array) $r)->all();

    return [$rows('kobo_postings'), $rows('kobo_entries'), $rows('kobo_holds'), $rows('kobo_accounts')];
}

/** One random operation (many are illegal on purpose): returns a closure that performs it under $key. */
function wkRandomOp(Gen $g, Kobo $kobo, array $deals, string $key): Closure
{
    $deal = $deals[$g->int(0, count($deals) - 1)];
    $kinds = ['party', 'platform_fee'];
    $frozenOk = $g->bool();
    $amount = $g->int(-2, 1200);
    $legs = [];
    foreach (range(1, $g->int(1, 4)) as $_) {
        $legs[] = ['kind' => $g->pick($kinds), 'ref' => 'p'.$g->int(1, 4), 'amount_minor' => $g->int(-1, 400)];
    }

    return match ($g->int(0, 5)) {
        0 => fn () => $kobo->placeHold($deal, $amount, $key),
        1 => fn () => $kobo->capture($deal, $legs, $key, $frozenOk),
        2 => fn () => $kobo->refund($deal, $amount, 'buyer', $key, $frozenOk),
        3 => fn () => $kobo->freeze($deal, $amount, $key),
        4 => fn () => $kobo->releaseFrozen($deal, $key),
        default => fn () => $kobo->placeHold($deal, $g->int(1, 1200), $key),
    };
}

it('P1 (ledger part): invariants hold after every random operation and illegal ones change nothing', function () {
    $base = Gen::fromEnv()->seed;
    $illegal = 0;
    $legal = 0;
    foreach (range(0, 11) as $i) {
        $seed = $base + $i;
        $g = new Gen($seed);
        $ws = LedgerSeed::workspace();
        $deals = [];
        foreach (range(1, 3) as $d) {
            $deals[] = LedgerSeed::deal($ws, LedgerSeed::draft($ws, "d{$i}-{$d}-"));
        }
        $kobo = new Kobo($ws, new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z')));

        foreach (range(1, 40) as $step) {
            $op = wkRandomOp($g, $kobo, $deals, "op:{$step}");
            $before = wkWorld();
            try {
                $op();
                $legal++;
            } catch (KoboException) {
                $illegal++;
                expect(wkWorld() === $before)->toBeTrue("WK_SEED={$seed} step {$step}: a refused operation changed the ledger");
            }
            $violation = wkLedgerViolation($ws);
            expect($violation)->toBeNull("WK_SEED={$seed} step {$step}: {$violation}");
        }
    }
    expect($legal)->toBeGreaterThan(0)->and($illegal)->toBeGreaterThan(0);
});

it('P2 (idempotency): the same key repeated N = 1..5 times writes exactly what one call writes', function () {
    $base = Gen::fromEnv()->seed;
    foreach (range(0, 9) as $i) {
        $seed = $base + $i;
        $g = new Gen($seed);
        $ws = LedgerSeed::workspace();
        $deal = LedgerSeed::deal($ws, LedgerSeed::draft($ws, "p2-{$i}-"));
        $kobo = new Kobo($ws, new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z')));
        $kobo->placeHold($deal, 1200, 'fund:p2');
        $cut = $g->int(1, 300);

        $ops = [
            fn (string $k) => $kobo->capture($deal, [['kind' => 'party', 'ref' => 'seller', 'amount_minor' => $cut]], $k),
            fn (string $k) => $kobo->refund($deal, 250, 'buyer', $k),
            fn (string $k) => $kobo->freeze($deal, 100, $k),
            fn (string $k) => $kobo->releaseFrozen($deal, $k),
        ];
        foreach ($ops as $n => $op) {
            $times = $g->int(1, 5);
            $key = "p2:{$i}:{$n}";
            $first = $op($key);
            $after = wkWorld();
            foreach (range(2, $times) as $_) {
                expect($op($key))->toEqual($first, "WK_SEED={$seed} op {$n}: replay returned a different result");
                expect(wkWorld() === $after)->toBeTrue("WK_SEED={$seed} op {$n}: a replay wrote rows");
            }
            expect(wkLedgerViolation($ws))->toBeNull("WK_SEED={$seed} op {$n}");
        }
    }
});

it('the property checker itself catches a corrupted ledger', function () {
    $ws = LedgerSeed::workspace();
    $deal = LedgerSeed::deal($ws, LedgerSeed::draft($ws));
    (new Kobo($ws, new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z'))))->placeHold($deal, 500, 'fund:m');
    expect(wkLedgerViolation($ws))->toBeNull();

    DB::table('kobo_holds')->where('deal_id', $deal)->update(['remaining_minor' => 499]);
    expect(wkLedgerViolation($ws))->toContain('placed');
});
