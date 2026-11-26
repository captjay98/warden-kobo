<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Escrow\DealState;
use WardenKobo\Escrow\Escrow;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Escrow\TransitionTable;
use WardenKobo\Escrow\UnauthorizedActorException;
use WardenKobo\Queries\LedgerVerifier;
use WardenKobo\Tests\Support\ArrayPayoutAccountResolver;
use WardenKobo\Tests\Support\Gen;
use WardenKobo\Tests\Support\WindowDeals;
use WardenKobo\Warden\Warden;
use WardenKobo\Workspace\Workspace;

// MGP1 (MaiGida design section 13, Package Row 18). Seeded generator: a failure prints the seed; replay with WK_SEED=<seed>.

uses(DatabaseMigrations::class);

it('MGP1 reject_no_return refunds the whole hold and pays no leg', function () {
    $gen = Gen::fromEnv();
    for ($i = 0; $i < 12; $i++) {
        $item = $gen->int(100_000, 900_000_000);
        $carrier = $gen->int(0, 5_000_000);
        $bps = $gen->int(0, 500);
        $msg = "seed {$gen->seed} i {$i} item {$item} carrier {$carrier} bps {$bps}";

        $input = WindowDeals::input();
        $input['item']['amount_minor'] = $item;
        $input['carrier_fee_minor'] = $carrier;
        $input['fee_bps'] = $bps;

        $t = WindowDeals::make([], Warden::previewPayload($input));
        $t['escrow']->apply($t['id'], EscrowEvent::Dispatch, 'seller', 'd');
        $t['escrow']->apply($t['id'], EscrowEvent::Arrive, 'carrier', 'a');
        $t['escrow']->apply($t['id'], EscrowEvent::RejectNoReturn, $gen->bool() ? 'carrier' : 'buyer', 'r');

        expect(DB::table('escrow_deals')->where('id', $t['id'])->value('state'))->toBe('completed_rejected_refunded', $msg);
        $hold = DB::table('kobo_holds')->where('deal_id', $t['id'])->first();
        expect((int) $hold->remaining_minor)->toBe(0, $msg);
        expect((int) $hold->placed_minor)->toBe($item + $carrier, $msg);

        $paidToLegs = (int) DB::table('kobo_entries')
            ->join('kobo_accounts', 'kobo_accounts.id', '=', 'kobo_entries.account_id')
            ->where('kobo_accounts.workspace_id', $t['w']->id)
            ->whereIn('kobo_accounts.kind', ['party', 'platform_fee'])
            ->where('kobo_entries.direction', 'credit')
            ->where('kobo_accounts.ref', '!=', Warden::payerReference($t['w']->id, $t['draftId']))
            ->sum('kobo_entries.amount_minor');
        expect($paidToLegs)->toBe(0, $msg);
        expect(LedgerVerifier::verify($t['w']->id, $t['id'])['ok'])->toBeTrue($msg);
    }
});

it('MGP1 row 18 only leaves arrived, is terminal, and refuses other roles', function () {
    expect(TransitionTable::rows())->toHaveCount(18);
    expect(TransitionTable::target(DealState::Arrived, EscrowEvent::RejectNoReturn))->toBe(DealState::CompletedRejectedRefunded);
    expect(DealState::CompletedRejectedRefunded->isTerminal())->toBeTrue();
    expect(TransitionTable::actorsFor(EscrowEvent::RejectNoReturn))->toBe(['carrier', 'buyer']);
    expect(fn () => TransitionTable::authorize(EscrowEvent::RejectNoReturn, 'seller'))->toThrow(UnauthorizedActorException::class);
    foreach (DealState::cases() as $s) {
        if ($s !== DealState::Arrived) {
            expect(TransitionTable::allows($s, EscrowEvent::RejectNoReturn))->toBeFalse();
        }
    }
});
