<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Warden\DraftExpiredException;
use WardenKobo\Warden\Warden;
use WardenKobo\Workspace\Workspace;

// The draft life is config `warden-kobo.draft_ttl_hours`; the default stays 24 hours, so apps that set nothing are unchanged.

uses(DatabaseMigrations::class);

/** @return array{0: Warden, 1: FakeClock} */
function wkTtlWarden(): array
{
    $w = Workspace::create(['name' => 'w'.random_int(1, 1_000_000)]);
    $base = new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z'));

    return [new Warden($w->id, $w->clock($base)), $base];
}

function wkTtlPayload(): array
{
    return ['total_minor' => 1_000_000, 'item' => ['amount_minor' => 1_000_000], 'payout_accounts' => ['seller' => 'fp-s']];
}

it('keeps the 24 hour draft life by default: approval just after it is refused', function () {
    [$warden, $base] = wkTtlWarden();
    $draft = $warden->draft(wkTtlPayload(), 'p');
    expect($draft->expiresAt->equalTo(CarbonImmutable::parse('2026-11-16T12:00:00Z')))->toBeTrue();

    $base->advanceSeconds(24 * 3600);
    expect(fn () => $warden->approve($draft, $draft->payloadHash, 'a'))->toThrow(DraftExpiredException::class);
});

it('reads a longer draft life from config, and a draft three days old can still be approved', function () {
    config(['warden-kobo.draft_ttl_hours' => 336]);
    [$warden, $base] = wkTtlWarden();
    $draft = $warden->draft(wkTtlPayload(), 'p');
    expect($draft->expiresAt->equalTo(CarbonImmutable::parse('2026-11-29T12:00:00Z')))->toBeTrue();

    $base->advanceSeconds(3 * 86400);
    expect($warden->approve($draft, $draft->payloadHash, 'a')->state->value)->toBe('funded');
});

it('falls back to 24 hours when the configured life is not a positive whole number', function () {
    config(['warden-kobo.draft_ttl_hours' => 0]);
    [$warden] = wkTtlWarden();
    expect($warden->draft(wkTtlPayload(), 'p')->expiresAt->equalTo(CarbonImmutable::parse('2026-11-16T12:00:00Z')))->toBeTrue();
});
