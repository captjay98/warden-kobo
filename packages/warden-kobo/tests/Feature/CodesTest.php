<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Escrow\CodeEntry;
use WardenKobo\Escrow\CodeIssuer;
use WardenKobo\Escrow\CodeLockedException;
use WardenKobo\Escrow\CodesNotOpenException;
use WardenKobo\Escrow\Escrow;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Escrow\InvalidCodeException;
use WardenKobo\Tests\Support\ArrayPayoutAccountResolver;
use WardenKobo\Tests\Support\Gen;
use WardenKobo\Tests\Support\LedgerSeed;
use WardenKobo\Warden\Warden;

// 6.3 and P8 (R7.1-R7.4, design 6.5).

uses(DatabaseMigrations::class);

beforeEach(fn () => config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32))));

/** @return array{ws:int, clock:FakeClock, id:int, issuer:CodeIssuer, entry:CodeEntry, escrow:Escrow} */
function wkCodeDeal(bool $arrive = true): array
{
    $ws = LedgerSeed::workspace();
    $clock = new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z'));
    $warden = new Warden($ws, $clock);
    $draft = $warden->draft(['total_minor' => 1_550_000, 'item' => ['amount_minor' => 1_500_000], 'carrier_fee_minor' => 50_000, 'platform_fee_minor' => 22_500], 'p');
    $deal = $warden->approve($draft, $draft->payloadHash, 'a');
    $escrow = new Escrow($ws, $clock, new ArrayPayoutAccountResolver());
    if ($arrive) {
        $escrow->apply($deal->id, EscrowEvent::Dispatch, 'seller', 'd');
        $escrow->apply($deal->id, EscrowEvent::Arrive, 'carrier', 'a');
    }

    return ['ws' => $ws, 'clock' => $clock, 'id' => $deal->id, 'issuer' => new CodeIssuer($ws, $clock), 'entry' => new CodeEntry($ws, $clock, $escrow), 'escrow' => $escrow];
}

function wkWrong(string $right): string
{
    return $right === '0000' ? '0001' : '0000';
}

it('issues two distinct 4-digit codes, hashed at rest, plaintext only in the return value', function () {
    $t = wkCodeDeal();

    $codes = $t['issuer']->issue($t['id']);

    expect($codes['release'])->toMatch('/^\d{4}$/')->and($codes['reject'])->toMatch('/^\d{4}$/')->and($codes['release'])->not->toBe($codes['reject']);
    $rows = DB::table('escrow_codes')->where('deal_id', $t['id'])->get();
    expect($rows)->toHaveCount(2);
    $dump = json_encode($rows->all()).json_encode(DB::table('escrow_events')->get()->all());
    expect($dump)->not->toContain('"'.$codes['release'].'"')->and($dump)->not->toContain('"'.$codes['reject'].'"');
    foreach ($rows as $r) {
        expect($r->code_hash)->toMatch('/^[0-9a-f]{64}$/')->and($r->salt)->not->toBe('');
    }
});

it('refuses to issue outside arrived', function () {
    $t = wkCodeDeal(arrive: false);

    expect(fn () => $t['issuer']->issue($t['id']))->toThrow(CodesNotOpenException::class);
});

it('reissue revokes the old pair, which then no longer verifies', function () {
    $t = wkCodeDeal();
    $old = $t['issuer']->issue($t['id']);
    $new = $t['issuer']->issue($t['id']);

    expect(DB::table('escrow_codes')->where('deal_id', $t['id'])->whereNotNull('revoked_at')->count())->toBe(2)
        ->and(DB::table('escrow_codes')->where('deal_id', $t['id'])->whereNull('revoked_at')->count())->toBe(2);
    if ($old['release'] !== $new['release'] && $old['release'] !== $new['reject']) {
        expect(fn () => $t['entry']->enter($t['id'], $old['release'], 'e1'))->toThrow(InvalidCodeException::class);
    }
    $t['entry']->enter($t['id'], $new['release'], 'e2');
    expect(DB::table('escrow_deals')->where('id', $t['id'])->value('state'))->toBe('completed_released');
});

it('the release code releases and the reject code rejects, each once', function () {
    $a = wkCodeDeal();
    $ca = $a['issuer']->issue($a['id']);
    $a['entry']->enter($a['id'], $ca['release'], 'e');
    expect(DB::table('escrow_deals')->where('id', $a['id'])->value('state'))->toBe('completed_released')
        ->and(DB::table('escrow_codes')->where('deal_id', $a['id'])->whereNotNull('consumed_at')->count())->toBe(1);
    expect(fn () => $a['entry']->enter($a['id'], $ca['release'], 'e2'))->toThrow(CodesNotOpenException::class);

    $b = wkCodeDeal();
    $cb = $b['issuer']->issue($b['id']);
    $b['entry']->enter($b['id'], $cb['reject'], 'e');
    expect(DB::table('escrow_deals')->where('id', $b['id'])->value('state'))->toBe('rejected_in_return_transit');
});

it('locks for 15 minutes after five failures, and a correct entry resets the count', function () {
    $t = wkCodeDeal();
    $c = $t['issuer']->issue($t['id']);
    $bad = wkWrong($c['release']) === $c['reject'] ? '1234' : wkWrong($c['release']);
    $bad = in_array($bad, [$c['release'], $c['reject']], true) ? '5555' : $bad;
    $bad = in_array($bad, [$c['release'], $c['reject']], true) ? '7777' : $bad;

    for ($i = 1; $i <= 4; $i++) {
        expect(fn () => $t['entry']->enter($t['id'], $bad, "w{$i}"))->toThrow(InvalidCodeException::class);
    }
    expect((int) DB::table('escrow_code_attempts')->where('deal_id', $t['id'])->value('failed_count'))->toBe(4);

    expect(fn () => $t['entry']->enter($t['id'], $bad, 'w5'))->toThrow(InvalidCodeException::class);
    expect(fn () => $t['entry']->enter($t['id'], $c['release'], 'locked'))->toThrow(CodeLockedException::class);

    $t['clock']->advanceSeconds(15 * 60 - 1);
    expect(fn () => $t['entry']->enter($t['id'], $c['release'], 'locked2'))->toThrow(CodeLockedException::class);

    $t['clock']->advanceSeconds(1);
    $t['entry']->enter($t['id'], $c['release'], 'ok');
    expect(DB::table('escrow_deals')->where('id', $t['id'])->value('state'))->toBe('completed_released');
});

it('a correct entry resets earlier failures', function () {
    $t = wkCodeDeal();
    $c = $t['issuer']->issue($t['id']);
    $bad = collect(['1111', '2222', '3333'])->first(fn ($x) => ! in_array($x, [$c['release'], $c['reject']], true));
    for ($i = 1; $i <= 3; $i++) {
        try {
            $t['entry']->enter($t['id'], $bad, "w{$i}");
        } catch (InvalidCodeException) {
        }
    }
    $t['entry']->enter($t['id'], $c['reject'], 'ok');

    expect((int) DB::table('escrow_code_attempts')->where('deal_id', $t['id'])->value('failed_count'))->toBe(0);
});

it('P8: codes verify only once, only in arrived, and five wrong tries lock', function () {
    $g = Gen::fromEnv();
    for ($i = 0; $i < 8; $i++) {
        $t = wkCodeDeal();
        $c = $t['issuer']->issue($t['id']);
        $wrongs = 0;
        for ($step = 0; $step < 6; $step++) {
            $try = $g->bool() ? $c[$g->pick(['release', 'reject'])] : str_pad((string) $g->int(0, 9999), 4, '0', STR_PAD_LEFT);
            $isRight = in_array($try, [$c['release'], $c['reject']], true);
            $state = DB::table('escrow_deals')->where('id', $t['id'])->value('state');
            try {
                $t['entry']->enter($t['id'], $try, "k{$i}:{$step}");
                expect($isRight)->toBeTrue("seed {$g->seed}")->and($state)->toBe('arrived', "seed {$g->seed}");
                expect(DB::table('escrow_codes')->where('deal_id', $t['id'])->whereNotNull('consumed_at')->count())->toBe(1, "seed {$g->seed}");
            } catch (CodesNotOpenException) {
                expect($state)->not->toBe('arrived', "seed {$g->seed}");
            } catch (CodeLockedException) {
                expect($wrongs)->toBeGreaterThanOrEqual(5, "seed {$g->seed}");
            } catch (InvalidCodeException) {
                expect($isRight)->toBeFalse("seed {$g->seed}");
                $wrongs++;
            }
        }
    }
});

it('a reject code can apply the no-return reject: whole hold refunded, code single-use, nothing paid out', function () {
    $t = wkCodeDeal();
    $c = $t['issuer']->issue($t['id']);
    $t['entry']->enter($t['id'], $c['reject'], 'e', null, EscrowEvent::RejectNoReturn);

    expect(DB::table('escrow_deals')->where('id', $t['id'])->value('state'))->toBe('completed_rejected_refunded');
    expect((int) DB::table('kobo_holds')->where('deal_id', $t['id'])->value('remaining_minor'))->toBe(0);
    expect(DB::table('escrow_codes')->where('deal_id', $t['id'])->where('kind', 'reject')->whereNotNull('consumed_at')->count())->toBe(1);
    expect(fn () => $t['entry']->enter($t['id'], $c['reject'], 'e2', null, EscrowEvent::RejectNoReturn))->toThrow(CodesNotOpenException::class);
});

it('the release code still releases when the reject event is overridden', function () {
    $t = wkCodeDeal();
    $c = $t['issuer']->issue($t['id']);
    $t['entry']->enter($t['id'], $c['release'], 'e', null, EscrowEvent::RejectNoReturn);

    expect(DB::table('escrow_deals')->where('id', $t['id'])->value('state'))->toBe('completed_released');
});
