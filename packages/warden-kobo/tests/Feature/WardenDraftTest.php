<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Tests\Support\LedgerSeed;
use WardenKobo\Warden\Canonical;
use WardenKobo\Warden\NonCanonicalPayloadException;
use WardenKobo\Warden\Warden;

uses(DatabaseMigrations::class);

function wkWarden(int $ws, ?FakeClock $clock = null): Warden
{
    return new Warden($ws, $clock ?? new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z')));
}

function wkPayload(): array
{
    return ['total_minor' => 15500000, 'item_minor' => 15000000, 'extras' => []];
}

it('stores payload, canonical hash and a 32-byte base64url token', function () {
    $ws = LedgerSeed::workspace();
    $draft = wkWarden($ws)->draft(wkPayload(), 'vendor:1');

    $row = DB::table('warden_drafts')->where('id', $draft->id)->first();
    expect($row->workspace_id)->toBe($ws)
        ->and($row->proposer_ref)->toBe('vendor:1')
        ->and($row->payload_hash)->toBe(Canonical::hash(wkPayload()))
        ->and($draft->payloadHash)->toBe($row->payload_hash)
        ->and($draft->token)->toBe($row->token)
        ->and($draft->token)->toMatch('/^[A-Za-z0-9_-]{43}$/')
        ->and(strlen((string) base64_decode(strtr($draft->token, '-_', '+/').'=', true)))->toBe(32)
        ->and(Canonical::encode(json_decode($row->payload, true)))->toBe(Canonical::encode(wkPayload()));
});

it('expires 24 hours after the Clock time', function () {
    $ws = LedgerSeed::workspace();
    $draft = wkWarden($ws)->draft(wkPayload(), 'p');

    expect($draft->expiresAt->equalTo(CarbonImmutable::parse('2026-11-16T12:00:00Z')))->toBeTrue();
    expect(CarbonImmutable::parse(DB::table('warden_drafts')->value('expires_at'))->equalTo($draft->expiresAt))->toBeTrue();
});

it('gives every draft its own token', function () {
    $ws = LedgerSeed::workspace();
    $w = wkWarden($ws);

    expect($w->draft(wkPayload(), 'p')->token)->not->toBe($w->draft(wkPayload(), 'p')->token);
});

it('refuses a float payload and writes nothing', function () {
    $ws = LedgerSeed::workspace();

    expect(fn () => wkWarden($ws)->draft(['total_minor' => 1.5], 'p'))->toThrow(NonCanonicalPayloadException::class);
    expect(DB::table('warden_drafts')->count())->toBe(0);
});
