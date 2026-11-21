<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Escrow\DealWindows;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Escrow\InvalidWindowException;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Mcp\Gateway\DraftGateway;
use WardenKobo\Tests\Support\Gen;
use WardenKobo\Tests\Support\WindowDeals;
use WardenKobo\Warden\Canonical;
use WardenKobo\Warden\Warden;
use WardenKobo\Warden\WardenTamperException;

// DP1 to DP7 of the deal-deadlines design (section 10). Seeded generator: a failure prints the seed; replay with WK_SEED=<seed>.

uses(DatabaseMigrations::class);

function wkDl(int $id): ?CarbonImmutable
{
    $v = DB::table('escrow_deals')->where('id', $id)->value('deadline_at');

    return $v === null ? null : CarbonImmutable::parse($v);
}

it('DP1 deadlines equal the approved windows', function () {
    $gen = Gen::fromEnv();
    for ($i = 0; $i < 8; $i++) {
        $d = $gen->int(12, 72);
        $tr = $gen->int(12, 168);
        $t = WindowDeals::make(['dispatch' => $d, 'transit' => $tr]);
        $at = fn (int $h): CarbonImmutable => $t['base']->now()->addHours($h);
        $msg = "seed {$gen->seed} i {$i}";
        expect(wkDl($t['id'])->equalTo($at($d)))->toBeTrue($msg);
        $t['base']->advanceHours($gen->int(0, $d - 1));
        $t['escrow']->apply($t['id'], EscrowEvent::Dispatch, 'seller', 'd');
        expect(wkDl($t['id'])->equalTo($at($tr)))->toBeTrue($msg);
        $t['base']->advanceHours($gen->int(0, $tr - 1));
        $t['escrow']->apply($t['id'], EscrowEvent::Arrive, 'carrier', 'a');
        $t['base']->advanceSeconds(61);
        WindowDeals::sweep($t);
        $row = DB::table('escrow_deals')->where('id', $t['id'])->first();
        expect(CarbonImmutable::parse($row->deadline_at)->equalTo(CarbonImmutable::parse($row->sms_delivered_at)->addHours(48)))->toBeTrue($msg);
        if ($gen->bool()) {
            $t['escrow']->apply($t['id'], EscrowEvent::RejectParcel, 'carrier', 'r');
            expect(wkDl($t['id'])->equalTo($t['base']->now()->addHours(72)))->toBeTrue($msg);
            $t['escrow']->apply($t['id'], EscrowEvent::ReturnLogged, 'origin', 'l');
            expect(wkDl($t['id'])->equalTo($t['base']->now()->addHours(48)))->toBeTrue($msg);
        }
    }
});

it('DP2 a changed window moves nothing and the next payout is refused', function () {
    $gen = Gen::fromEnv();
    for ($i = 0; $i < 6; $i++) {
        $t = WindowDeals::make(['transit' => $gen->int(12, 168)]);
        $before = wkDl($t['id']);
        $payload = json_decode((string) DB::table('warden_drafts')->where('id', $t['draftId'])->value('payload'), true);
        $payload['windows_hours'][$gen->pick(['dispatch', 'transit', 'pickup', 'return', 'collection'])] += $gen->int(1, 9);
        DB::table('warden_drafts')->where('id', $t['draftId'])->update(['payload' => Canonical::encode($payload)]);
        expect(wkDl($t['id'])->equalTo($before))->toBeTrue("seed {$gen->seed}");
        $t['escrow']->apply($t['id'], EscrowEvent::Dispatch, 'seller', 'd');
        $t['escrow']->apply($t['id'], EscrowEvent::Arrive, 'carrier', 'a');
        $entries = DB::table('kobo_entries')->count();
        try {
            $t['escrow']->apply($t['id'], EscrowEvent::Release, 'carrier', 'r');
            $this->fail("seed {$gen->seed}: release did not throw");
        } catch (WardenTamperException) {
        }
        expect(DB::table('kobo_entries')->count())->toBe($entries, "seed {$gen->seed}")
            ->and(DB::table('escrow_deals')->where('id', $t['id'])->value('state'))->toBe('disputed_pending_resolution');
        expect(fn () => DB::table('escrow_deals')->where('id', $t['id'])->update(['windows_hours' => json_encode(DealWindows::defaults()->toArray())]))->toThrow(QueryException::class);
    }
});

it('DP3 bounds hold at every door', function () {
    $gen = Gen::fromEnv();
    $w = \WardenKobo\Workspace\Workspace::create(['name' => 'w']);
    $gw = DraftGateway::forWorkspace($w->id, $w->clock(new \WardenKobo\Clock\FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z'))), 't', null, 'p');
    for ($i = 0; $i < 30; $i++) {
        $step = $gen->pick(['dispatch', 'transit', 'pickup', 'return', 'collection', 'bogus']);
        $bad = match ($gen->int(0, 3)) {
            0 => $gen->int(-5, 11),
            1 => $gen->int(500, 900),
            2 => (string) $gen->int(12, 72),
            default => $gen->int(12, 72) + 0.5,
        };
        if ($step === 'bogus' || ! in_array($step, ['dispatch', 'transit'], true) || ! is_int($bad)) {
            $input = WindowDeals::input([$step => $bad]);
            expect(fn () => Warden::previewPayload($input))->toThrow(InvalidWindowException::class);
            expect(fn () => $gw->draft($input, DraftOrigin::Mcp))->toThrow(InvalidWindowException::class);
        } elseif ($bad < DealWindows::bounds($step)['min'] || $bad > DealWindows::bounds($step)['max']) {
            expect(fn () => $gw->draft(WindowDeals::input([$step => $bad]), DraftOrigin::Mcp))->toThrow(InvalidWindowException::class);
        }
    }
    expect(DB::table('warden_drafts')->count())->toBe(0);
});

it('DP4 legacy is today', function () {
    $legacy = ['total_minor' => 1_550_000, 'item' => ['amount_minor' => 1_500_000], 'carrier_fee_minor' => 50_000, 'platform_fee_minor' => 22_500, 'payout_accounts' => ['seller' => 'fp-s', 'carrier' => 'fp-c']];
    $gen = Gen::fromEnv();
    for ($i = 0; $i < 5; $i++) {
        $t = WindowDeals::make([], $legacy);
        $h = $gen->int(1, 200);
        config(['warden-kobo.deadlines.transit' => $h]);
        $t['escrow']->apply($t['id'], EscrowEvent::Dispatch, 'seller', 'd');
        expect(wkDl($t['id'])->equalTo($t['base']->now()->addHours($h)))->toBeTrue("seed {$gen->seed}");
        config(['warden-kobo.deadlines.transit' => 72]);
    }
});

it('DP5 the sweeper fires at the deal own deadline, once', function () {
    $gen = Gen::fromEnv();
    for ($i = 0; $i < 4; $i++) {
        $d = $gen->int(12, 72);
        $t = WindowDeals::make(['dispatch' => $d]);
        $t['base']->advanceSeconds($d * 3600 - 1);
        WindowDeals::sweep($t);
        expect(DB::table('escrow_deals')->where('id', $t['id'])->value('state'))->toBe('funded', "seed {$gen->seed}");
        $t['base']->advanceSeconds(1);
        WindowDeals::sweep($t);
        WindowDeals::sweep($t);
        expect(DB::table('escrow_deals')->where('id', $t['id'])->value('state'))->toBe('expired_refunded')
            ->and(DB::table('escrow_events')->where('deal_id', $t['id'])->where('idempotency_key', 'like', 'sweep:%')->count())->toBe(1);
    }
});

it('DP6 config does not reach an approved deal', function () {
    $gen = Gen::fromEnv();
    $t = WindowDeals::make(['dispatch' => 30, 'transit' => 80]);
    $stored = DB::table('escrow_deals')->where('id', $t['id'])->value('windows_hours');
    config(['warden-kobo.deadlines.dispatch' => $gen->int(1, 5), 'warden-kobo.deadlines.transit' => $gen->int(1, 5), 'warden-kobo.deadline_bounds.transit' => ['min' => 1, 'max' => 2]]);
    $t['escrow']->apply($t['id'], EscrowEvent::Dispatch, 'seller', 'd');
    expect(wkDl($t['id'])->equalTo($t['base']->now()->addHours(80)))->toBeTrue("seed {$gen->seed}")
        ->and(DB::table('escrow_deals')->where('id', $t['id'])->value('windows_hours'))->toBe($stored);
});

it('DP7 preview is stable', function () {
    $gen = Gen::fromEnv();
    for ($i = 0; $i < 20; $i++) {
        $w = ['dispatch' => $gen->int(12, 72), 'transit' => $gen->int(12, 168)];
        $p = Warden::previewPayload(WindowDeals::input($w));
        expect(Warden::previewPayload($p))->toBe($p, "seed {$gen->seed}");
        $w['transit'] = $w['transit'] === 168 ? 167 : $w['transit'] + 1;
        expect(Canonical::hash(Warden::previewPayload(WindowDeals::input($w))))->not->toBe(Canonical::hash($p));
    }
});
