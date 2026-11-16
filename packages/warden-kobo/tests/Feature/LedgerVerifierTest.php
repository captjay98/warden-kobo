<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Escrow\Escrow;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Tools\VerifyLedger;
use WardenKobo\Queries\LedgerVerifier;
use WardenKobo\Tests\Support\ArrayPayoutAccountResolver;
use WardenKobo\Tests\Support\LedgerSeed;
use WardenKobo\Warden\Warden;
use WardenKobo\Workspace\CurrentWorkspace;

// 9B.8 (R20.9, R20.8, design 19.8): six checks, recomputed from entries, against an independent raw-SQL oracle.

uses(DatabaseMigrations::class);

afterEach(fn () => CurrentWorkspace::clear());

/** @return array{ws:int, id:int, draft:\WardenKobo\Warden\Draft, escrow:Escrow} */
function wkVerifyDeal(): array
{
    $ws = LedgerSeed::workspace();
    $clock = new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z'));
    $warden = new Warden($ws, $clock);
    $draft = $warden->draft(['total_minor' => 15_500_000, 'item' => ['amount_minor' => 15_000_000], 'carrier_fee_minor' => 500_000, 'platform_fee_minor' => 225_000], 'p');
    $deal = $warden->approve($draft, $draft->payloadHash, 'a');

    return ['ws' => $ws, 'id' => $deal->id, 'draft' => $draft, 'escrow' => new Escrow($ws, $clock, new ArrayPayoutAccountResolver())];
}

/** The oracle: the same quantities straight from SQL, sharing no code with the verifier. */
function wkOracle(int $dealId): array
{
    $hold = DB::selectOne('SELECT placed_minor, remaining_minor, frozen_minor, status FROM kobo_holds WHERE deal_id = ?', [$dealId]);
    $acct = DB::selectOne("SELECT a.id FROM kobo_accounts a JOIN escrow_deals d ON d.workspace_id = a.workspace_id WHERE d.id = ? AND a.kind = 'hold' AND a.ref = ?", [$dealId, "hold:{$dealId}"]);
    $sums = DB::selectOne("SELECT COALESCE(SUM(amount_minor) FILTER (WHERE direction='credit'),0) AS c, COALESCE(SUM(amount_minor) FILTER (WHERE direction='debit'),0) AS d FROM kobo_entries WHERE account_id = ?", [$acct->id]);
    $unbalanced = DB::select("SELECT e.posting_id FROM kobo_entries e WHERE e.posting_id IN (SELECT DISTINCT posting_id FROM kobo_entries WHERE account_id = ?) GROUP BY e.posting_id HAVING SUM(CASE WHEN direction='debit' THEN amount_minor ELSE -amount_minor END) <> 0", [$acct->id]);
    $state = DB::table('escrow_deals')->where('id', $dealId)->value('state');
    $terminal = in_array($state, ['resolved', 'cancelled', 'cancelled_refunded', 'expired_refunded', 'completed_released', 'completed_auto_released', 'completed_not_returned', 'completed_returned_refunded'], true);
    $derived = (int) $sums->c - (int) $sums->d;

    return [
        'postings_balance' => $unbalanced === [],
        'hold_matches_entries' => $derived === (int) $hold->remaining_minor,
        'conservation' => (int) $hold->placed_minor === (int) $hold->remaining_minor + (int) $sums->d,
        'available_plus_frozen' => (int) $hold->frozen_minor >= 0 && (int) $hold->frozen_minor <= (int) $hold->remaining_minor,
        'terminal_hold_zero' => ! $terminal || ((int) $hold->remaining_minor === 0 && $hold->status === 'closed'),
        'no_negative' => $derived >= 0,
    ];
}

function wkChecks(array $report): array
{
    return array_column($report['checks'], 'ok', 'name');
}

it('agrees with the oracle after every step of a deal, all checks ok', function () {
    $t = wkVerifyDeal();
    $steps = [[EscrowEvent::Dispatch, 'seller'], [EscrowEvent::Arrive, 'carrier'], [EscrowEvent::RejectParcel, 'carrier'], [EscrowEvent::ReturnLogged, 'origin'], [EscrowEvent::SellerConfirm, 'seller']];

    expect(wkChecks(LedgerVerifier::verify($t['ws'], $t['id'])))->toBe(wkOracle($t['id']));
    foreach ($steps as $i => [$e, $r]) {
        $t['escrow']->apply($t['id'], $e, $r, "s{$i}");
        $report = LedgerVerifier::verify($t['ws'], $t['id']);
        expect(wkChecks($report))->toBe(wkOracle($t['id']))->and($report['ok'])->toBeTrue();
    }
});

it('reports an unbalanced posting with the failing check and the amount, in naira and kobo', function () {
    $t = wkVerifyDeal();
    DB::beginTransaction();
    try {
        DB::statement('SET CONSTRAINTS ALL IMMEDIATE');
        DB::statement('ALTER TABLE kobo_entries DISABLE TRIGGER kobo_entries_balance');
        $posting = DB::table('kobo_postings')->value('id');
        $acct = DB::table('kobo_accounts')->where('kind', 'hold')->value('id');
        DB::table('kobo_entries')->insert(['workspace_id' => $t['ws'], 'posting_id' => $posting, 'account_id' => $acct, 'direction' => 'debit', 'amount_minor' => 1]);

        $report = LedgerVerifier::verify($t['ws'], $t['id']);
        $failed = collect($report['checks'])->firstWhere('ok', false);

        expect($report['ok'])->toBeFalse()->and($failed['name'])->toBe('postings_balance')
            ->and(wkChecks($report))->toBe(wkOracle($t['id']))
            ->and($report['note'])->toContain('₦0.01')
            ->and($failed['difference_minor'])->toBe(1)->and($failed['difference_naira'])->toBe('0.01');
    } finally {
        DB::rollBack();
    }
});

it('reports a stored hold off by 1 kobo, with a plain-words note', function () {
    $t = wkVerifyDeal();
    DB::beginTransaction();
    try {
        DB::table('kobo_holds')->where('deal_id', $t['id'])->update(['remaining_minor' => 15_499_999]);

        $report = LedgerVerifier::verify($t['ws'], $t['id']);
        $failed = collect($report['checks'])->firstWhere('ok', false);

        expect($failed['name'])->toBe('hold_matches_entries')
            ->and($failed['expected_naira'])->toBe('155000.00')->and($failed['actual_naira'])->toBe('154999.99')
            ->and($failed['expected_minor'])->toBe(15_500_000)->and($failed['actual_minor'])->toBe(15_499_999)
            ->and($report['note'])->toBe('The hold says ₦154,999.99 remains but its entries show ₦155,000; ₦0.01 is unaccounted for.')
            ->and(wkChecks($report))->toBe(wkOracle($t['id']));
    } finally {
        DB::rollBack();
    }
});

it('mutation proof: a verifier that skips a check would disagree with the oracle on the corrupted hold', function () {
    $t = wkVerifyDeal();
    DB::beginTransaction();
    try {
        DB::table('kobo_holds')->where('deal_id', $t['id'])->update(['remaining_minor' => 15_499_999]);
        $real = wkChecks(LedgerVerifier::verify($t['ws'], $t['id']));
        $mutant = ['hold_matches_entries' => true] + $real;

        expect($mutant)->not->toBe(wkOracle($t['id']))->and($real)->toBe(wkOracle($t['id']));
    } finally {
        DB::rollBack();
    }
});

it('verify_ledger by ref: a draft with no deal says no money has moved; another workspace is not found', function () {
    $t = wkVerifyDeal();
    $open = (new Warden($t['ws'], new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z'))))->draft(['total_minor' => 100], 'p');
    $other = LedgerSeed::workspace();
    $ctx = fn (int $ws) => new ToolContext($ws, null, null, 'mcp:x', DraftOrigin::Mcp, 'ai', null, 'test');

    CurrentWorkspace::set($t['ws']);
    $none = (new VerifyLedger())->invoke($ctx($t['ws']), ['ref' => $open->ref]);
    $funded = (new VerifyLedger())->invoke($ctx($t['ws']), ['ref' => $t['draft']->ref]);
    CurrentWorkspace::set($other);
    $foreign = (new VerifyLedger())->invoke($ctx($other), ['ref' => $t['draft']->ref]);

    expect($none->data['note'])->toBe('No money has moved for this draft.')->and($none->data['ok'])->toBeTrue()
        ->and($funded->data['ok'])->toBeTrue()->and(count($funded->data['checks']))->toBe(6)
        ->and($funded->data['checks'][1]['expected_naira'])->toBe('155000.00')
        ->and($foreign->isError)->toBeTrue()->and($foreign->message)->toBe('Not found.');
});
