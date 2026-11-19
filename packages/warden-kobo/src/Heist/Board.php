<?php

declare(strict_types=1);

namespace WardenKobo\Heist;

use Illuminate\Support\Facades\DB;
use WardenKobo\Money\Money;

/** One line per attempt (HEIST-R4), append-only; each figure is read back from rows after the move, never taken from the request. */
final class Board
{
    /** move key => what the judge tried */
    public const LABELS = [
        'duplicate_webhook' => 'Duplicate webhook',
        'double_release' => 'Double release',
        'price_changed' => 'Price changed',
        'account_swapped' => 'Account swapped',
        'hostile_agent' => 'Hostile agent',
        'guess_code' => 'Guess the code',
        'time_travel' => 'Time travel',
        'edit_payload' => 'Edit the approved text',
        'fee_at_door' => 'Add a fee at the door',
    ];

    /**
     * Records the attempt and adds it to the aggregate counter in one transaction.
     *
     * @return array<string, mixed> the stored line
     */
    public static function record(Rig $rig, string $move, string $reply, int $entriesBefore, int $naiveTookMinor, int $naiveMinor): array
    {
        return DB::transaction(function () use ($rig, $move, $reply, $entriesBefore, $naiveTookMinor, $naiveMinor): array {
            $already = (int) DB::table('wk_heist_attempts')->where('deal_id', $rig->dealId)->sum('stolen_minor');
            $stolen = max(0, Money::kobo($rig->stolenMinor())->sub(Money::kobo($already))->minor());
            $id = DB::table('wk_heist_attempts')->insertGetId([
                'workspace_id' => $rig->workspaceId, 'deal_id' => $rig->dealId, 'move' => $move, 'reply' => mb_substr($reply, 0, 160),
                'rows_written' => max(0, $rig->entries() - $entriesBefore), 'vault_minor' => $rig->vaultMinor(),
                'naive_took_minor' => $naiveTookMinor, 'naive_minor' => $naiveMinor, 'stolen_minor' => $stolen,
            ]);
            Totals::add(1, $stolen);

            return self::line((array) DB::table('wk_heist_attempts')->where('id', $id)->first());
        });
    }

    /** @return list<array<string, mixed>> only this workspace's attempts, oldest first */
    public static function lines(int $workspaceId): array
    {
        return DB::table('wk_heist_attempts')->where('workspace_id', $workspaceId)->orderBy('id')->get()
            ->map(fn ($r): array => self::line((array) $r))->all();
    }

    public static function stolenTotal(int $workspaceId): int
    {
        return (int) DB::table('wk_heist_attempts')->where('workspace_id', $workspaceId)->sum('stolen_minor');
    }

    /** @param array<string, mixed> $r @return array<string, mixed> */
    private static function line(array $r): array
    {
        return [
            'move' => (string) $r['move'], 'tried' => self::LABELS[$r['move']] ?? (string) $r['move'], 'reply' => (string) $r['reply'],
            'rows_written' => (int) $r['rows_written'], 'vault_minor' => (int) $r['vault_minor'],
            'naive_took_minor' => (int) $r['naive_took_minor'], 'naive_minor' => (int) $r['naive_minor'], 'stolen_minor' => (int) $r['stolen_minor'],
        ];
    }
}
