<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Escrow\DealState;
use WardenKobo\Escrow\PayoutPlanner;
use WardenKobo\Escrow\PlanInput;
use WardenKobo\Processor\SandboxProcessor;
use WardenKobo\Tests\Support\LedgerSeed;
use WardenKobo\Warden\Canonical;
use WardenKobo\Warden\Warden;

// 9A.6: previewPayload stores nothing; project(Deal) reads the deal's draft payload and live hold.
// "Equals the plan Escrow::apply posts" is checked against PayoutPlanner::plan, the call Escrow::apply makes in step 6;
// Escrow::apply is not in this tree yet (spec issue 9A.6; read it with `git show 86c69fb:docs/spec-issues.md`).

uses(DatabaseMigrations::class);

/** @return array<string, mixed> */
function wkProjFeatureInput(): array
{
    return [
        'parties' => ['approver' => 'buyer:1', 'proposer' => 'seller:1', 'seller' => 'seller:1', 'carrier' => 'carrier:1'],
        'locations' => ['origin' => 'origin:1', 'destination' => 'destination:1'],
        'item' => ['description' => 'Two bales of cloth', 'amount_minor' => 15_000_000],
        'carrier_fee_minor' => 500_000,
        'fee_bps' => 150,
        'payout_accounts' => ['seller' => 'fp-seller', 'carrier' => 'fp-carrier'],
    ];
}

it('previewPayload writes no row', function () {
    LedgerSeed::workspace();
    $tables = ['warden_drafts', 'warden_approvals', 'escrow_deals', 'escrow_events', 'kobo_holds', 'kobo_postings', 'kobo_entries'];
    $count = fn (): array => array_map(fn (string $t): int => DB::table($t)->count(), $tables);
    $before = $count();

    Warden::previewPayload(wkProjFeatureInput());

    expect($count())->toBe($before);
});

it('a draft of the previewed payload carries the hash of the preview', function () {
    $ws = LedgerSeed::workspace();
    $warden = new Warden($ws, new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z')), new SandboxProcessor());
    $preview = Warden::previewPayload(wkProjFeatureInput());

    expect($warden->draft($preview, 'proposer:1')->payloadHash)->toBe(Canonical::hash($preview));
});

it('project(Deal) equals projectDraft and the plan for the live hold', function () {
    $ws = LedgerSeed::workspace();
    $warden = new Warden($ws, new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z')), new SandboxProcessor());
    $payload = Warden::previewPayload(wkProjFeatureInput());
    $draft = $warden->draft($payload, 'proposer:1');
    $deal = $warden->approve($draft, $draft->payloadHash, 'buyer:1');

    $projected = PayoutPlanner::project($deal, 'release');

    expect($projected)->toEqual(PayoutPlanner::projectDraft($payload, 'release'))
        ->and($projected)->toEqual(PayoutPlanner::plan(DealState::Arrived, 'release', new PlanInput($payload, 15_500_000)));
});

it('the projection equals what Escrow::apply actually posts for the release outcome', function () {
    $ws = LedgerSeed::workspace();
    $clock = new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z'));
    $warden = new Warden($ws, $clock, new SandboxProcessor());
    $payload = Warden::previewPayload(wkProjFeatureInput());
    $draft = $warden->draft($payload, 'proposer:1');
    $deal = $warden->approve($draft, $draft->payloadHash, 'buyer:1');
    $resolver = new \WardenKobo\Tests\Support\ArrayPayoutAccountResolver(["{$deal->id}|seller" => 'fp-seller', "{$deal->id}|carrier" => 'fp-carrier']);
    $escrow = new \WardenKobo\Escrow\Escrow($ws, $clock, $resolver);
    $projected = PayoutPlanner::project($deal, 'release');

    $escrow->apply($deal->id, \WardenKobo\Escrow\EscrowEvent::Dispatch, 'seller', 'd');
    $escrow->apply($deal->id, \WardenKobo\Escrow\EscrowEvent::Arrive, 'carrier', 'a');
    $escrow->apply($deal->id, \WardenKobo\Escrow\EscrowEvent::Release, 'carrier', 'r');

    foreach ($projected->captures as $leg) {
        $credited = (int) DB::table('kobo_entries as e')->join('kobo_accounts as a', 'a.id', '=', 'e.account_id')
            ->where('a.ref', $leg['ref'])->where('e.direction', 'credit')->sum('e.amount_minor');
        expect($credited)->toBe($leg['amount_minor']);
    }
});
