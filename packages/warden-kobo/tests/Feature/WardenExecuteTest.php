<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Escrow\Deal;
use WardenKobo\Escrow\MoneyPlan;
use WardenKobo\Kobo\Kobo;
use WardenKobo\Tests\Support\ArrayPayoutAccountResolver;
use WardenKobo\Tests\Support\LedgerSeed;
use WardenKobo\Warden\ExecuteProfile;
use WardenKobo\Warden\LiveCondition;
use WardenKobo\Warden\Warden;
use WardenKobo\Warden\WardenTamperException;

uses(DatabaseMigrations::class);

/** @return array<string, mixed> */
function wkExecPayload(): array
{
    return [
        'total_minor' => 15500000,
        'item' => ['amount_minor' => 15000000],
        'carrier_fee_minor' => 500000,
        'platform_fee_minor' => 225000,
        'parties' => ['seller' => 'party:seller', 'carrier' => 'party:carrier', 'approver' => 'party:buyer'],
        'payout_accounts' => ['seller' => 'fp-seller', 'carrier' => 'fp-carrier'],
    ];
}

function wkExecReleasePlan(): MoneyPlan
{
    return new MoneyPlan(captures: [
        ['role' => 'seller', 'ref' => 'party:seller', 'amount_minor' => 14775000],
        ['role' => 'carrier', 'ref' => 'party:carrier', 'amount_minor' => 500000],
        ['role' => 'platform', 'ref' => 'platform', 'amount_minor' => 225000],
    ]);
}

/** @return array{0: Warden, 1: Deal, 2: ArrayPayoutAccountResolver, 3: int, 4: FakeClock} */
function wkExecFunded(): array
{
    $ws = LedgerSeed::workspace();
    $clock = new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z'));
    $resolver = new ArrayPayoutAccountResolver(['d|seller' => 'fp-seller', 'd|carrier' => 'fp-carrier']);
    $warden = new Warden($ws, $clock, null, $resolver);
    $draft = $warden->draft(wkExecPayload(), 'p');
    $deal = $warden->approve($draft, $draft->payloadHash, 'a');
    $resolver->set((string) $deal->id, 'seller', 'fp-seller');
    $resolver->set((string) $deal->id, 'carrier', 'fp-carrier');

    return [$warden, $deal, $resolver, $ws, $clock];
}

/** @return array<string, int> */
function wkExecCounts(): array
{
    return ['entries' => DB::table('kobo_entries')->count(), 'postings' => DB::table('kobo_postings')->count()];
}

it('executes a release plan: all legs post and the hold empties', function () {
    [$warden, $deal, , $ws, $clock] = wkExecFunded();

    $warden->execute($deal, wkExecReleasePlan(), 'release:1');

    expect((new Kobo($ws, $clock))->snapshot($deal->id)['remaining'])->toBe(0)
        ->and(DB::table('kobo_entries')->count())->toBe(2 + 4);
});

it('replays the same key without writing anything more', function () {
    [$warden, $deal] = wkExecFunded();
    $warden->execute($deal, wkExecReleasePlan(), 'release:1');
    $before = wkExecCounts();

    $warden->execute($deal, wkExecReleasePlan(), 'release:1');

    expect(wkExecCounts())->toBe($before);
});

it('throws WardenTamperException(payload) and writes zero rows when the stored payload changed', function () {
    [$warden, $deal] = wkExecFunded();
    $before = wkExecCounts();
    DB::statement("UPDATE warden_drafts SET payload = jsonb_set(payload, '{item,amount_minor}', '1') WHERE id = ?", [$deal->draftId]);

    try {
        $warden->execute($deal, wkExecReleasePlan(), 'release:1');
        $this->fail('expected tamper');
    } catch (WardenTamperException $e) {
        expect($e->check)->toBe('payload');
    }
    expect(wkExecCounts())->toBe($before);
});

it('throws WardenTamperException(payout_account) when a live fingerprint changed', function () {
    [$warden, $deal, $resolver] = wkExecFunded();
    $before = wkExecCounts();
    $resolver->set((string) $deal->id, 'seller', 'fp-swapped');

    try {
        $warden->execute($deal, wkExecReleasePlan(), 'release:1');
        $this->fail('expected tamper');
    } catch (WardenTamperException $e) {
        expect($e->check)->toBe('payout_account');
    }
    expect(wkExecCounts())->toBe($before);
});

it('refuses a plan larger than the remaining hold', function () {
    [$warden, $deal] = wkExecFunded();
    $before = wkExecCounts();
    $plan = new MoneyPlan(captures: [['role' => 'seller', 'ref' => 'party:seller', 'amount_minor' => 15500001]]);

    expect(fn () => $warden->execute($deal, $plan, 'k'))->toThrow(WardenTamperException::class);
    expect(wkExecCounts())->toBe($before);
});

it('refuses a Standard execute on a disputed deal but allows the Resolver profile', function () {
    [$warden, $deal] = wkExecFunded();
    DB::table('escrow_deals')->where('id', $deal->id)->update(['state' => 'disputed_pending_resolution']);
    $deal = Deal::find($deal->workspaceId, $deal->id);

    expect(fn () => $warden->execute($deal, wkExecReleasePlan(), 'k1'))->toThrow(WardenTamperException::class);

    // Resolver profile skips the payload hash and live conditions, so a changed payload does not block it.
    DB::statement("UPDATE warden_drafts SET payload = jsonb_set(payload, '{item,amount_minor}', '1') WHERE id = ?", [$deal->draftId]);
    $warden->execute($deal, wkExecReleasePlan(), 'k2', ExecuteProfile::Resolver);
    expect(DB::table('kobo_entries')->count())->toBe(2 + 4);
});

it('runs registered live conditions on Standard and a failing one blocks with zero rows', function () {
    [$warden, $deal] = wkExecFunded();
    $before = wkExecCounts();
    $warden->registerCondition(new class implements LiveCondition {
        public function name(): string
        {
            return 'budget_cap';
        }

        public function check(Deal $deal, array $payload, MoneyPlan $plan): bool
        {
            return false;
        }
    });

    try {
        $warden->execute($deal, wkExecReleasePlan(), 'k');
        $this->fail('expected tamper');
    } catch (WardenTamperException $e) {
        expect($e->check)->toBe('budget_cap');
    }
    expect(wkExecCounts())->toBe($before);
});

it('picks up conditions an app tagged in the container, so every Warden of the app runs them (R5.4)', function () {
    app()->bind('test.always-fails', fn () => new class implements LiveCondition {
        public function name(): string
        {
            return 'tagged_condition';
        }

        public function check(Deal $deal, array $payload, MoneyPlan $plan): bool
        {
            return false;
        }
    });
    app()->tag(['test.always-fails'], Warden::LIVE_CONDITIONS_TAG);
    [$warden, $deal] = wkExecFunded();
    $before = wkExecCounts();

    try {
        $warden->execute($deal, wkExecReleasePlan(), 'k-tagged');
        $this->fail('expected tamper');
    } catch (WardenTamperException $e) {
        expect($e->check)->toBe('tagged_condition');
    }
    expect(wkExecCounts())->toBe($before);
});
