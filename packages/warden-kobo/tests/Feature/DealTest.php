<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Escrow\Deal;
use WardenKobo\Escrow\DealState;
use WardenKobo\Tests\Support\LedgerSeed;

uses(DatabaseMigrations::class);

function wkDealClock(): FakeClock
{
    return new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z'));
}

it('creates a deal in funded with a 24h dispatch deadline from the Clock and version 0', function () {
    $ws = LedgerSeed::workspace();
    $draft = LedgerSeed::draft($ws);

    $deal = Deal::createFunded($ws, $draft, wkDealClock());

    expect($deal->state)->toBe(DealState::Funded)
        ->and($deal->version)->toBe(0)
        ->and($deal->deadlineKind)->toBe('dispatch')
        ->and($deal->deadlineAt->equalTo(CarbonImmutable::parse('2026-11-16T12:00:00Z')))->toBeTrue();

    $row = DB::table('escrow_deals')->where('id', $deal->id)->first();
    expect($row->state)->toBe('funded')
        ->and($row->deadline_kind)->toBe('dispatch')
        ->and((int) $row->version)->toBe(0)
        ->and((int) $row->workspace_id)->toBe($ws)
        ->and((int) $row->draft_id)->toBe($draft)
        ->and(CarbonImmutable::parse($row->deadline_at)->equalTo($deal->deadlineAt))->toBeTrue();
});

it('loads a stored deal back into the same value', function () {
    $ws = LedgerSeed::workspace();
    $deal = Deal::createFunded($ws, LedgerSeed::draft($ws), wkDealClock());

    $found = Deal::find($ws, $deal->id);

    expect($found)->not->toBeNull()
        ->and($found->state)->toBe(DealState::Funded)
        ->and($found->draftId)->toBe($deal->draftId)
        ->and($found->version)->toBe(0)
        ->and($found->deadlineAt->equalTo($deal->deadlineAt))->toBeTrue();
});

it('does not load a deal through another workspace', function () {
    $ws = LedgerSeed::workspace();
    $other = LedgerSeed::workspace();
    $deal = Deal::createFunded($ws, LedgerSeed::draft($ws), wkDealClock());

    expect(Deal::find($other, $deal->id))->toBeNull();
});

it('refuses a second deal for the same draft', function () {
    $ws = LedgerSeed::workspace();
    $draft = LedgerSeed::draft($ws);
    Deal::createFunded($ws, $draft, wkDealClock());

    expect(fn () => Deal::createFunded($ws, $draft, wkDealClock()))->toThrow(QueryException::class);
    expect(DB::table('escrow_deals')->count())->toBe(1);
});
