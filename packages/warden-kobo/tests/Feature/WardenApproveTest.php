<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Escrow\DealState;
use WardenKobo\Kobo\Kobo;
use WardenKobo\Money\Money;
use WardenKobo\Processor\ProcessorDriver;
use WardenKobo\Processor\ProcessorException;
use WardenKobo\Processor\SandboxProcessor;
use WardenKobo\Tests\Support\LedgerSeed;
use WardenKobo\Warden\DraftExpiredException;
use WardenKobo\Warden\PayloadHashMismatchException;
use WardenKobo\Warden\Warden;

uses(DatabaseMigrations::class);

function wkApproveClock(): FakeClock
{
    return new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z'));
}

function wkApproveWarden(int $ws, FakeClock $clock, ?ProcessorDriver $processor = null): Warden
{
    return new Warden($ws, $clock, $processor ?? new SandboxProcessor());
}

/** The charge id the sandbox derives for a draft: the approval's funding key is fund:{this}. */
function wkApproveChargeId(int $ws, int $draftId, int $total): string
{
    return (new SandboxProcessor())->charge(Money::kobo($total), "ws{$ws}:draft{$draftId}")->chargeId;
}

/** @return array<string, int> */
function wkApproveCounts(): array
{
    return [
        'approvals' => DB::table('warden_approvals')->count(),
        'deals' => DB::table('escrow_deals')->count(),
        'holds' => DB::table('kobo_holds')->count(),
        'postings' => DB::table('kobo_postings')->count(),
        'entries' => DB::table('kobo_entries')->count(),
    ];
}

it('approves the exact hash: approval row, funded deal with 24h dispatch deadline, hold under fund:{charge_id}', function () {
    $ws = LedgerSeed::workspace();
    $clock = wkApproveClock();
    $warden = wkApproveWarden($ws, $clock);
    $draft = $warden->draft(['total_minor' => 15500000, 'item_minor' => 15000000], 'proposer:1');

    $deal = $warden->approve($draft, $draft->payloadHash, 'approver:1');

    expect($deal->state)->toBe(DealState::Funded)
        ->and($deal->deadlineKind)->toBe('dispatch')
        ->and($deal->deadlineAt->equalTo(CarbonImmutable::parse('2026-11-16T12:00:00Z')))->toBeTrue()
        ->and($deal->draftId)->toBe($draft->id);

    $approval = DB::table('warden_approvals')->where('draft_id', $draft->id)->first();
    expect($approval->approved_hash)->toBe($draft->payloadHash)
        ->and($approval->approver_ref)->toBe('approver:1')
        ->and(CarbonImmutable::parse($approval->approved_at)->equalTo($clock->now()))->toBeTrue();

    $key = 'fund:'.wkApproveChargeId($ws, $draft->id, 15500000);
    $posting = DB::table('kobo_postings')->where('idempotency_key', $key)->first();
    expect($posting)->not->toBeNull()->and($posting->operation)->toBe('placeHold')
        ->and(DB::table('kobo_postings')->where('idempotency_key', 'like', 'fund:%')->count())->toBe(1);

    expect((new Kobo($ws, $clock))->snapshot($deal->id))
        ->toMatchArray(['placed' => 15500000, 'remaining' => 15500000, 'available' => 15500000, 'frozen' => 0]);
});

it('takes the dispatch deadline from the Clock, not the wall time', function () {
    $ws = LedgerSeed::workspace();
    $clock = new FakeClock(CarbonImmutable::parse('2031-03-01T08:30:00Z'));
    $warden = wkApproveWarden($ws, $clock);
    $draft = $warden->draft(['total_minor' => 100], 'p');
    $clock->advanceHours(3);

    $deal = $warden->approve($draft, $draft->payloadHash, 'a');

    expect($deal->deadlineAt->equalTo(CarbonImmutable::parse('2031-03-02T11:30:00Z')))->toBeTrue();
});

it('refuses a wrong hash and leaves nothing behind', function () {
    $ws = LedgerSeed::workspace();
    $warden = wkApproveWarden($ws, wkApproveClock());
    $draft = $warden->draft(['total_minor' => 100], 'p');
    $before = wkApproveCounts();

    expect(fn () => $warden->approve($draft, str_repeat('0', 64), 'a'))->toThrow(PayloadHashMismatchException::class);
    expect(wkApproveCounts())->toBe($before);
});

it('refuses an expired draft and leaves nothing behind', function () {
    $ws = LedgerSeed::workspace();
    $clock = wkApproveClock();
    $warden = wkApproveWarden($ws, $clock);
    $draft = $warden->draft(['total_minor' => 100], 'p');
    $clock->advanceHours(24);
    $before = wkApproveCounts();

    expect(fn () => $warden->approve($draft, $draft->payloadHash, 'a'))->toThrow(DraftExpiredException::class);
    expect(wkApproveCounts())->toBe($before);
});

it('still approves one second before expiry', function () {
    $ws = LedgerSeed::workspace();
    $clock = wkApproveClock();
    $warden = wkApproveWarden($ws, $clock);
    $draft = $warden->draft(['total_minor' => 100], 'p');
    $clock->advanceSeconds(24 * 3600 - 1);

    expect($warden->approve($draft, $draft->payloadHash, 'a')->state)->toBe(DealState::Funded);
});

it('replays: approving twice returns the same deal and writes nothing more', function () {
    $ws = LedgerSeed::workspace();
    $warden = wkApproveWarden($ws, wkApproveClock());
    $draft = $warden->draft(['total_minor' => 5000], 'p');

    $first = $warden->approve($draft, $draft->payloadHash, 'a');
    $after = wkApproveCounts();
    $second = $warden->approve($draft, $draft->payloadHash, 'a');

    expect($second->id)->toBe($first->id)
        ->and(wkApproveCounts())->toBe($after)
        ->and($after)->toMatchArray(['approvals' => 1, 'deals' => 1, 'holds' => 1, 'postings' => 1]);
});

it('rolls everything back when the processor refuses the charge', function () {
    $ws = LedgerSeed::workspace();
    $warden = wkApproveWarden($ws, wkApproveClock());
    $draft = $warden->draft(['total_minor' => 0], 'p');
    $before = wkApproveCounts();

    expect(fn () => $warden->approve($draft, $draft->payloadHash, 'a'))->toThrow(ProcessorException::class);
    expect(wkApproveCounts())->toBe($before);
});

it('rolls back the approval and deal rows when the hold step fails after them', function () {
    $ws = LedgerSeed::workspace();
    $warden = wkApproveWarden($ws, wkApproveClock());
    $draft = $warden->draft(['total_minor' => 700], 'p');
    // Occupy the funding key with a foreign posting: placeHold then replays it and places no hold.
    LedgerSeed::posting($ws, 'fund:'.wkApproveChargeId($ws, $draft->id, 700));
    $before = wkApproveCounts();

    expect(fn () => $warden->approve($draft, $draft->payloadHash, 'a'))->toThrow(RuntimeException::class);
    expect(wkApproveCounts())->toBe($before)
        ->and(DB::table('warden_approvals')->count())->toBe(0)
        ->and(DB::table('escrow_deals')->count())->toBe(0);
});

it('refuses a draft from another workspace', function () {
    $ws = LedgerSeed::workspace();
    $other = LedgerSeed::workspace();
    $draft = wkApproveWarden($ws, wkApproveClock())->draft(['total_minor' => 100], 'p');

    expect(fn () => wkApproveWarden($other, wkApproveClock())->approve($draft, $draft->payloadHash, 'a'))->toThrow(RuntimeException::class);
    expect(DB::table('warden_approvals')->count())->toBe(0);
});

it('refuses approval when the stored payload no longer matches its own hash (changed before approval), with nothing written', function () {
    $ws = LedgerSeed::workspace();
    $warden = wkApproveWarden($ws, wkApproveClock());
    $draft = $warden->draft(['total_minor' => 15500000, 'item' => ['amount_minor' => 15000000]], 'p');
    DB::statement("UPDATE warden_drafts SET payload = jsonb_set(payload, '{total_minor}', '1') WHERE id = ?", [$draft->id]);
    $before = wkApproveCounts();

    expect(fn () => $warden->approve($draft, $draft->payloadHash, 'a'))->toThrow(PayloadHashMismatchException::class);
    expect(wkApproveCounts())->toBe($before);
});

it('finds a draft by its link token inside the workspace only', function () {
    $ws = LedgerSeed::workspace();
    $other = LedgerSeed::workspace();
    $draft = wkApproveWarden($ws, wkApproveClock())->draft(['total_minor' => 100], 'p');

    $found = wkApproveWarden($ws, wkApproveClock())->draftByToken($draft->token);
    expect($found?->id)->toBe($draft->id)->and($found?->payload)->toBe(['total_minor' => 100])->and($found?->ref)->toBe($draft->ref)
        ->and(wkApproveWarden($other, wkApproveClock())->draftByToken($draft->token))->toBeNull()
        ->and(wkApproveWarden($ws, wkApproveClock())->draftByToken('nope'))->toBeNull();
});
