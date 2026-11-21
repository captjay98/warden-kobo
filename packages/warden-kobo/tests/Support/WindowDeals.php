<?php

declare(strict_types=1);

namespace WardenKobo\Tests\Support;

use Carbon\CarbonImmutable;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Escrow\DeadlineSweeper;
use WardenKobo\Escrow\Escrow;
use WardenKobo\Warden\Warden;
use WardenKobo\Workspace\Workspace;

/** Deal-deadlines test world: a deal approved from a previewPayload draft that carries its windows. */
final class WindowDeals
{
    /** @return array<string, mixed> */
    public static function input(array $windows = []): array
    {
        return [
            'parties' => ['approver' => 'buyer', 'proposer' => 'seller', 'seller' => 'seller', 'carrier' => 'carrier'],
            'item' => ['description' => 'sample', 'amount_minor' => 1_500_000], 'carrier_fee_minor' => 50_000, 'fee_bps' => 150,
            'payout_accounts' => ['seller' => 'fp-s', 'carrier' => 'fp-c'],
            'windows_hours' => $windows,
        ];
    }

    /** @return array{w:Workspace, base:FakeClock, id:int, draftId:int, warden:Warden, escrow:Escrow, resolver:ArrayPayoutAccountResolver, sweeper:DeadlineSweeper} */
    public static function make(array $windows = [], ?array $payload = null, ?FakeClock $base = null): array
    {
        $w = Workspace::create(['name' => 'w'.random_int(1, 1_000_000)]);
        $base ??= new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z'));
        $clock = $w->clock($base);
        $warden = new Warden($w->id, $clock);
        $draft = $warden->draft($payload ?? Warden::previewPayload(self::input($windows)), 'p');
        $deal = $warden->approve($draft, $draft->payloadHash, 'a');
        $resolver = new ArrayPayoutAccountResolver(["{$deal->id}|seller" => 'fp-s', "{$deal->id}|carrier" => 'fp-c']);

        return ['w' => $w, 'base' => $base, 'id' => $deal->id, 'draftId' => $draft->id, 'warden' => $warden, 'escrow' => new Escrow($w->id, $clock, $resolver), 'resolver' => $resolver, 'sweeper' => new DeadlineSweeper($base, $resolver)];
    }

    /** Sweep only this world's deal: deliver due SMS, then apply its due deadline (other tests' workspaces stay untouched). */
    public static function sweep(array $t): void
    {
        $clock = $t['w']->clock($t['base']);
        (new \WardenKobo\Escrow\SimulatedSmsGateway($t['w']->id, $clock))->deliverDue();
        $t['sweeper']->sweepDeals($t['w'], [$t['id']]);
    }
}
