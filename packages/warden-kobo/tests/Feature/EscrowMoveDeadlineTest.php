<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Escrow\Escrow;
use WardenKobo\Warden\Warden;
use WardenKobo\Workspace\Workspace;

// Escrow::moveDeadline: an app may push the running deadline later, never earlier, never another kind, never once passed.

uses(DatabaseMigrations::class);

it('moves the running deadline later only, and touches no money or state', function () {
    $w = Workspace::create(['name' => 'w'.random_int(1, 1_000_000)]);
    $base = new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z'));
    $clock = $w->clock($base);
    $warden = new Warden($w->id, $clock);
    $draft = $warden->draft(['total_minor' => 1_000_000, 'item' => ['amount_minor' => 1_000_000], 'payout_accounts' => ['seller' => 'fp-s']], 'p');
    $deal = $warden->approve($draft, $draft->payloadHash, 'a');
    $escrow = new Escrow($w->id, $clock);
    $before = [DB::table('kobo_entries')->count(), DB::table('escrow_events')->count()];
    $deadline = fn (): CarbonImmutable => CarbonImmutable::parse((string) DB::table('escrow_deals')->where('id', $deal->id)->value('deadline_at'));
    $first = $deadline();

    $later = $first->addDays(10);
    $escrow->moveDeadline($deal->id, 'dispatch', $later);
    expect($deadline()->equalTo($later))->toBeTrue()
        ->and(DB::table('escrow_deals')->where('id', $deal->id)->value('state'))->toBe('funded')
        ->and([DB::table('kobo_entries')->count(), DB::table('escrow_events')->count()])->toBe($before);

    expect(fn () => $escrow->moveDeadline($deal->id, 'dispatch', $first))->toThrow(DomainException::class);
    expect(fn () => $escrow->moveDeadline($deal->id, 'pickup', $later->addDay()))->toThrow(DomainException::class);
    $base->advanceSeconds(11 * 86400);
    expect(fn () => $escrow->moveDeadline($deal->id, 'dispatch', $later->addDay()))->toThrow(DomainException::class);
    expect($deadline()->equalTo($later))->toBeTrue();
});
