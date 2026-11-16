<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Escrow\AllocationMismatchException;
use WardenKobo\Escrow\DealState;
use WardenKobo\Escrow\Escrow;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Escrow\IllegalTransitionException;
use WardenKobo\Escrow\TransitionTable;
use WardenKobo\Escrow\UnauthorizedActorException;
use WardenKobo\Escrow\UnconfirmedPayoutAccountException;
use WardenKobo\Processor\SandboxProcessor;
use WardenKobo\Tests\Support\ArrayPayoutAccountResolver;
use WardenKobo\Tests\Support\Gen;
use WardenKobo\Tests\Support\LedgerInvariants;
use WardenKobo\Tests\Support\LedgerSeed;
use WardenKobo\Warden\Warden;

// 5.7 P4 (resolver sum rule), P9 extension (changed payee account), 5.8 P1 full (R4.5, R6.6, R8.3, R8.6, R11.1, R11.4, R11.8).
// Red first: Escrow::apply (5.3) and the resolve path do not exist yet. Same assumed API as EscrowResolveTest:
//   new Escrow($ws, $clock, $payoutResolver); apply($dealId, EscrowEvent, $actorRole, $key, array $input = []).
// Seeds: base seed from WK_SEED (else random); every failure message carries the exact per-run seed.

uses(DatabaseMigrations::class);

const WK_EP_TOTAL = 15_500_000;

/** A funded deal moved to disputed_pending_resolution with the whole hold frozen (as a blocked payment leaves it). */
function wkEpDisputed(string $tag): array
{
    $ws = LedgerSeed::workspace();
    $clock = new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z'));
    $warden = new Warden($ws, $clock, new SandboxProcessor());
    $draft = $warden->draft([
        'total_minor' => WK_EP_TOTAL,
        'payout_accounts' => ['seller' => 'fp-seller-1', 'carrier' => 'fp-carrier-1'],
    ], 'proposer:'.$tag);
    $deal = $warden->approve($draft, $draft->payloadHash, 'approver:'.$tag);
    (new \WardenKobo\Kobo\Kobo($ws, $clock))->freeze($deal->id, WK_EP_TOTAL, "freeze:{$deal->id}");
    DB::table('escrow_deals')->where('id', $deal->id)->update(['state' => DealState::DisputedPendingResolution->value, 'deadline_at' => null, 'deadline_kind' => null]);
    $resolver = new ArrayPayoutAccountResolver(["{$deal->id}|seller" => 'fp-seller-1', "{$deal->id}|carrier" => 'fp-carrier-1']);

    return ['ws' => $ws, 'clock' => $clock, 'deal' => $deal, 'resolver' => $resolver, 'escrow' => new Escrow($ws, $clock, $resolver)];
}

/** Random exact split of the total over buyer/seller/carrier/platform, integer kobo only. */
function wkEpSplit(Gen $g, int $total): array
{
    $cuts = [$g->int(0, $total), $g->int(0, $total), $g->int(0, $total)];
    sort($cuts);

    return ['buyer' => $cuts[0], 'seller' => $cuts[1] - $cuts[0], 'carrier' => $cuts[2] - $cuts[1], 'platform' => $total - $cuts[2]];
}

function wkEpWorld(): array
{
    $out = [];
    foreach (['kobo_postings', 'kobo_entries', 'kobo_holds', 'kobo_accounts', 'escrow_deals', 'escrow_events'] as $t) {
        $out[$t] = DB::table($t)->orderBy('id')->get()->map(fn ($r) => (array) $r)->all();
    }

    return $out;
}

it('P4: any allocation off the remaining hold by any amount, 1 kobo included, is refused and changes nothing', function () {
    $base = Gen::fromEnv()->seed;
    foreach (range(0, 11) as $i) {
        $seed = $base + $i;
        $g = new Gen($seed);
        $t = wkEpDisputed("p4a{$i}");
        $alloc = wkEpSplit($g, WK_EP_TOTAL);
        $delta = $g->bool() ? $g->pick(['1', '-1']) : (string) $g->int(2, 500_000) * ($g->bool() ? 1 : -1);
        $party = $g->pick(['buyer', 'seller', 'carrier', 'platform']);
        $alloc[$party] = max(0, $alloc[$party] + (int) $delta);
        if (array_sum($alloc) === WK_EP_TOTAL) {
            $alloc[$party] += 1; // a clamp at zero can restore the sum; force a real mismatch
        }
        $before = wkEpWorld();

        expect(fn () => $t['escrow']->apply($t['deal']->id, EscrowEvent::Resolve, 'resolver', "resolve:{$t['deal']->id}", $alloc + ['confirm_new_account' => []]))
            ->toThrow(AllocationMismatchException::class);
        expect(wkEpWorld() === $before)->toBeTrue("WK_SEED={$seed}: a refused resolve changed the ledger or events");
        expect(DB::table('escrow_deals')->where('id', $t['deal']->id)->value('state'))->toBe('disputed_pending_resolution', "WK_SEED={$seed}");
    }
});

it('P4: any allocation that sums exactly resolves the deal and drives the hold to 0', function () {
    $base = Gen::fromEnv()->seed;
    foreach (range(0, 11) as $i) {
        $seed = $base + $i;
        $g = new Gen($seed);
        $t = wkEpDisputed("p4b{$i}");
        $alloc = wkEpSplit($g, WK_EP_TOTAL);

        $t['escrow']->apply($t['deal']->id, EscrowEvent::Resolve, 'resolver', "resolve:{$t['deal']->id}", $alloc + ['confirm_new_account' => []]);

        $hold = DB::table('kobo_holds')->where('deal_id', $t['deal']->id)->first();
        expect((int) $hold->remaining_minor)->toBe(0, "WK_SEED={$seed}")
            ->and($hold->status)->toBe('closed', "WK_SEED={$seed}")
            ->and(DB::table('escrow_deals')->where('id', $t['deal']->id)->value('state'))->toBe('resolved', "WK_SEED={$seed}");
        expect(LedgerInvariants::violation($t['ws']))->toBeNull("WK_SEED={$seed}");
    }
});

it('P9 extension: a payee whose account changed is refused without confirmation and paid with it', function () {
    $base = Gen::fromEnv()->seed;
    foreach (range(0, 11) as $i) {
        $seed = $base + $i;
        $g = new Gen($seed);
        $t = wkEpDisputed("p9{$i}");
        $payee = $g->pick(['seller', 'carrier']);
        $alloc = ['buyer' => 0, 'seller' => 0, 'carrier' => 0, 'platform' => 0];
        $alloc[$payee] = $g->int(1, WK_EP_TOTAL);
        $alloc['platform'] = WK_EP_TOTAL - $alloc[$payee];
        $t['resolver']->set((string) $t['deal']->id, $payee, "fp-{$payee}-swapped");
        $before = wkEpWorld();

        expect(fn () => $t['escrow']->apply($t['deal']->id, EscrowEvent::Resolve, 'resolver', "resolve:{$t['deal']->id}", $alloc + ['confirm_new_account' => []]))
            ->toThrow(UnconfirmedPayoutAccountException::class);
        expect(wkEpWorld() === $before)->toBeTrue("WK_SEED={$seed}: an unconfirmed resolve wrote rows");

        $t['escrow']->apply($t['deal']->id, EscrowEvent::Resolve, 'resolver', "resolve:{$t['deal']->id}:confirmed", $alloc + ['confirm_new_account' => [$payee]]);

        expect((int) DB::table('kobo_holds')->where('deal_id', $t['deal']->id)->value('remaining_minor'))->toBe(0, "WK_SEED={$seed}");
        expect(LedgerInvariants::violation($t['ws']))->toBeNull("WK_SEED={$seed}");
    }
});

/** Events a random sequence may try; all 19 are included so illegal pairs are exercised too. */
function wkEpInput(Gen $g, EscrowEvent $event, int $ws, int $dealId): array
{
    if ($event !== EscrowEvent::Resolve) {
        return [];
    }
    $remaining = (int) DB::table('kobo_holds')->where('deal_id', $dealId)->value('remaining_minor');
    $split = wkEpSplit($g, $remaining);
    if ($g->int(0, 4) === 0) {
        $split['platform'] += 1; // sometimes a deliberately wrong sum
    }

    return $split + ['confirm_new_account' => []];
}

it('P1 full: random escrow sequences with clock advances keep every invariant, refuse illegal moves untouched, and leave terminal deals at hold 0', function () {
    $base = Gen::fromEnv()->seed;
    $applied = 0;
    $refused = 0;
    $terminal = 0;
    $events = EscrowEvent::cases();
    foreach (range(0, 9) as $i) {
        $seed = $base + $i;
        $g = new Gen($seed);
        $ws = LedgerSeed::workspace();
        $clock = new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z'));
        $warden = new Warden($ws, $clock, new SandboxProcessor());
        $resolver = new ArrayPayoutAccountResolver();
        $escrow = new Escrow($ws, $clock, $resolver);
        $deals = [];
        foreach (range(1, 3) as $d) {
            $draft = $warden->draft(['total_minor' => $g->int(1, 20) * 1_000_000, 'payout_accounts' => ['seller' => "fp-s{$d}", 'carrier' => "fp-c{$d}"]], "proposer:{$i}:{$d}");
            $deal = $warden->approve($draft, $draft->payloadHash, "approver:{$i}:{$d}");
            $resolver->set((string) $deal->id, 'seller', "fp-s{$d}");
            $resolver->set((string) $deal->id, 'carrier', "fp-c{$d}");
            $deals[] = $deal->id;
        }

        foreach (range(1, 40) as $step) {
            if ($g->int(0, 3) === 0) {
                $clock->advanceHours($g->int(1, 73));
            }
            $dealId = $deals[$g->int(0, count($deals) - 1)];
            $event = $events[$g->int(0, count($events) - 1)];
            $roles = TransitionTable::actorsFor($event);
            $role = $g->int(0, 5) === 0 ? $g->pick(['buyer', 'seller', 'carrier', 'resolver', 'system']) : $roles[$g->int(0, count($roles) - 1)];
            $key = "p1:{$i}:{$step}";
            $input = wkEpInput($g, $event, $ws, $dealId);
            $before = wkEpWorld();

            try {
                $result = $escrow->apply($dealId, $event, $role, $key, $input);
                $applied++;
                $after = wkEpWorld();
                $again = $escrow->apply($dealId, $event, $role, $key, $input);
                expect($again)->toEqual($result, "WK_SEED={$seed} step {$step}: replay by key returned a different result");
                expect(wkEpWorld() === $after)->toBeTrue("WK_SEED={$seed} step {$step}: replay by key wrote rows");
            } catch (IllegalTransitionException|UnauthorizedActorException|AllocationMismatchException|UnconfirmedPayoutAccountException) {
                $refused++;
                expect(wkEpWorld() === $before)->toBeTrue("WK_SEED={$seed} step {$step}: a refused {$event->value} changed the world");
            }

            $violation = LedgerInvariants::violation($ws);
            expect($violation)->toBeNull("WK_SEED={$seed} step {$step}: {$violation}");
            // 9B.8: verify_ledger agrees with the independent invariants on every deal at every step.
            foreach ($deals as $d) {
                $report = \WardenKobo\Queries\LedgerVerifier::verify($ws, $d);
                expect($report['ok'])->toBeTrue("WK_SEED={$seed} step {$step}: verify_ledger on deal {$d}: {$report['note']}");
            }

            foreach (DB::table('escrow_deals')->where('workspace_id', $ws)->get() as $row) {
                if (DealState::from($row->state)->isTerminal()) {
                    $terminal++;
                    $remaining = (int) DB::table('kobo_holds')->where('deal_id', $row->id)->value('remaining_minor');
                    expect($remaining)->toBe(0, "WK_SEED={$seed} step {$step}: terminal deal {$row->id} ({$row->state}) holds {$remaining}");
                }
            }
        }
    }
    expect($applied)->toBeGreaterThan(0)->and($refused)->toBeGreaterThan(0);
})->group('property');
