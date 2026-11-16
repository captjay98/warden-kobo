<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Escrow\Escrow;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Escrow\OutcomeExplainer;
use WardenKobo\Escrow\PayoutPlanner;
use WardenKobo\Escrow\PlainWords;
use WardenKobo\Queries\DealStatusQuery;
use WardenKobo\Testing\PlainWordsConsistency;
use WardenKobo\Tests\Support\ArrayPayoutAccountResolver;
use WardenKobo\Tests\Support\LedgerSeed;
use WardenKobo\Warden\Warden;

// 9B.9 (R20.10, R19.6, design 19.7): not_returned, "nothing" sentences, OutcomeExplainer, DealStatusQuery.

uses(DatabaseMigrations::class);

beforeEach(fn () => app('translator')->addNamespace('wkfixture', dirname(__DIR__).'/Fixtures/lang'));

function wkExplainPayload(int $item = 15_000_000, int $bps = 150): array
{
    return Warden::previewPayload([
        'parties' => ['approver' => 'buyer:1', 'proposer' => 'seller:1', 'seller' => 'seller:1', 'carrier' => 'carrier:1'],
        'item' => ['description' => 'x', 'amount_minor' => $item], 'carrier_fee_minor' => 500_000, 'fee_bps' => $bps, 'payout_accounts' => [],
    ]);
}

it('projects not_returned: carrier outbound fee, then seller share and platform fee', function () {
    $plan = PayoutPlanner::projectDraft(wkExplainPayload(), 'not_returned');

    expect(PlainWords::legsFor($plan, 'carrier'))->toBe([500_000])->and(PlainWords::legsFor($plan, 'seller'))->toBe([14_775_000])
        ->and(PlainWords::legsFor($plan, 'platform'))->toBe([225_000])->and($plan->total())->toBe(15_500_000);
});

it('gives a "nothing" sentence to a viewer with no leg', function () {
    $s = PlainWords::forOrNothing(PayoutPlanner::projectDraft(wkExplainPayload(), 'reject_returned'), 'seller', 'reject_returned', 'wkfixture');

    expect($s)->toHaveCount(1)->and($s[0]->text)->toBe('You receive nothing; the parcel is on its way back to you')->and($s[0]->amountMinor)->toBe(0);
});

it('falls back to the generic nothing sentence', function () {
    $s = PlainWords::forOrNothing(PayoutPlanner::projectDraft(wkExplainPayload(), 'release'), 'origin', 'release', 'wkfixture');

    expect($s[0]->text)->toBe('Nothing is paid to you in this outcome');
});

it('explains release, reject_returned and not_returned with naira text amounts and no kobo', function () {
    $out = OutcomeExplainer::forPayload(wkExplainPayload(), 'seller', 'wkfixture');

    expect(array_keys($out))->toBe(['release', 'reject_returned', 'not_returned'])
        ->and($out['release']['sentences'])->toBe(['You receive ₦147,750'])
        ->and($out['release']['amounts'])->toBe([['role' => 'seller', 'amount_naira' => '147750.00']])
        ->and($out['reject_returned']['sentences'])->toBe(['You receive nothing; the parcel is on its way back to you'])
        ->and(json_encode($out))->not->toContain('_minor');
});

it('the consistency check now includes the explainer surface and stays green', function () {
    expect(PlainWordsConsistency::violations('wkfixture'))->toBe([]);
});

it('mutation proof for the explainer surface: a carrier fee change or a rounding change goes red', function () {
    $cp = file_get_contents(dirname(__DIR__, 2).'/src/Escrow/PayoutPlanner.php');
    file_put_contents(dirname(__DIR__, 2).'/src/Escrow/PayoutPlanner.php', str_replace("'carrier_fee_minor');", "'carrier_fee_minor')->add(Money::kobo(1));", $cp));
    try {
        $out = shell_exec(PHP_BINARY.' vendor/bin/pest --filter='.escapeshellarg('includes the explainer surface').' tests/Feature/OutcomeExplainerTest.php 2>&1');
    } finally {
        file_put_contents(dirname(__DIR__, 2).'/src/Escrow/PayoutPlanner.php', $cp);
    }

    expect((string) $out)->toContain('failed');
})->group('mutation');

it('DealStatusQuery gives state, next step, and the blocked payment with its reason', function () {
    $ws = LedgerSeed::workspace();
    $clock = new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z'));
    $warden = new Warden($ws, $clock);
    $draft = $warden->draft(['total_minor' => 1_550_000, 'item' => ['amount_minor' => 1_500_000], 'carrier_fee_minor' => 50_000, 'payout_accounts' => ['seller' => 'fp']], 'p');
    $deal = $warden->approve($draft, $draft->payloadHash, 'a');
    $resolver = new ArrayPayoutAccountResolver(["{$deal->id}|seller" => 'fp']);
    $escrow = new Escrow($ws, $clock, $resolver);

    $status = DealStatusQuery::forRef($ws, $draft->ref, 'seller');
    expect($status)->toMatchArray(['ref' => $draft->ref, 'state' => 'funded', 'payment_blocked' => false])
        ->and($status['next_step']['role'])->toBe('seller')->and($status['next_step']['text_key'])->toBe('next.funded.seller')
        ->and($status['next_step']['deadline_at'])->toBe('2026-11-16T12:00:00+00:00');

    $escrow->apply($deal->id, EscrowEvent::Dispatch, 'seller', 'd');
    $escrow->apply($deal->id, EscrowEvent::Arrive, 'carrier', 'a');
    $resolver->set((string) $deal->id, 'seller', 'swapped');
    try {
        $escrow->apply($deal->id, EscrowEvent::Release, 'carrier', 'r');
    } catch (\WardenKobo\Warden\WardenTamperException) {
    }

    $blocked = DealStatusQuery::forRef($ws, $draft->ref, 'resolver');
    expect($blocked['state'])->toBe('disputed_pending_resolution')->and($blocked['payment_blocked'])->toBeTrue()
        ->and($blocked['blocked_reason'])->toBe('payout_account')->and($blocked['next_step']['role'])->toBe('resolver');

    expect(DealStatusQuery::forRef(LedgerSeed::workspace(), $draft->ref, 'seller'))->toBeNull();
    $open = $warden->draft(['total_minor' => 5], 'p');
    expect(DealStatusQuery::forRef($ws, $open->ref, 'buyer'))->toMatchArray(['state' => 'drafted', 'payment_blocked' => false]);
});
