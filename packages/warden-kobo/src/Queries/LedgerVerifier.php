<?php

declare(strict_types=1);

namespace WardenKobo\Queries;

use Illuminate\Support\Facades\DB;
use WardenKobo\Escrow\DealState;
use WardenKobo\Money\NairaFormatter;

/**
 * `verify_ledger` (design 19.8): recompute a deal's ledger from the entries, the source of truth, and compare with the stored
 * hold row. Read-only. Amounts are given as naira text and as integer kobo (the one place R20.8 allows kobo in tool output).
 */
final class LedgerVerifier
{
    /**
     * @return array{ok: bool, note: string, checks: list<array<string, mixed>>}
     */
    public static function verify(int $workspaceId, int $dealId): array
    {
        $deal = DB::table('escrow_deals')->where('id', $dealId)->where('workspace_id', $workspaceId)->first();
        $hold = DB::table('kobo_holds')->where('deal_id', $dealId)->where('workspace_id', $workspaceId)->first();
        if ($deal === null || $hold === null) {
            return ['ok' => true, 'note' => 'No money has moved for this draft.', 'checks' => []];
        }
        $account = DB::table('kobo_accounts')->where(['workspace_id' => $workspaceId, 'kind' => 'hold', 'ref' => "hold:{$dealId}"])->value('id');
        $credits = (int) DB::table('kobo_entries')->where('account_id', $account)->where('direction', 'credit')->sum('amount_minor');
        $debits = (int) DB::table('kobo_entries')->where('account_id', $account)->where('direction', 'debit')->sum('amount_minor');
        $derived = $credits - $debits;

        $postings = DB::table('kobo_entries')->where('account_id', $account)->distinct()->pluck('posting_id');
        $imbalance = 0;
        foreach ($postings as $postingId) {
            $d = (int) DB::table('kobo_entries')->where('posting_id', $postingId)->where('direction', 'debit')->sum('amount_minor');
            $c = (int) DB::table('kobo_entries')->where('posting_id', $postingId)->where('direction', 'credit')->sum('amount_minor');
            $imbalance += abs($d - $c);
        }

        $placed = (int) $hold->placed_minor;
        $remaining = (int) $hold->remaining_minor;
        $frozen = (int) $hold->frozen_minor;
        $available = $remaining - $frozen;
        $terminal = DealState::from((string) $deal->state)->isTerminal();

        $checks = [
            self::check('postings_balance', 0, $imbalance, $imbalance === 0),
            self::check('hold_matches_entries', $derived, $remaining, $derived === $remaining),
            self::check('conservation', $placed, $remaining + $debits, $placed === $remaining + $debits),
            self::check('available_plus_frozen', $remaining, $available + $frozen, $frozen >= 0 && $frozen <= $remaining),
            self::check('terminal_hold_zero', $terminal ? 0 : $remaining, $remaining, ! $terminal || ($remaining === 0 && $hold->status === 'closed')),
            self::check('no_negative', 0, min(0, $derived), $derived >= 0),
        ];
        $firstFailure = null;
        foreach ($checks as $c) {
            if (! $c['ok']) {
                $firstFailure = $c;
                break;
            }
        }

        return [
            'ok' => $firstFailure === null,
            'note' => $firstFailure === null ? 'Every check passed: the ledger and the hold agree.' : self::note($firstFailure),
            'checks' => $checks,
        ];
    }

    /** @return array<string, mixed> */
    private static function check(string $name, int $expected, int $actual, bool $ok): array
    {
        $diff = abs($expected - $actual);

        return [
            'name' => $name, 'ok' => $ok,
            'expected_minor' => $expected, 'actual_minor' => $actual,
            'expected_naira' => self::nairaText($expected), 'actual_naira' => self::nairaText($actual),
            'difference_minor' => $diff, 'difference_naira' => self::nairaText($diff),
        ];
    }

    /** @param array<string, mixed> $c */
    private static function note(array $c): string
    {
        $gap = NairaFormatter::forRole((int) $c['difference_minor']);

        return match ($c['name']) {
            'postings_balance' => "A posting does not balance: its debits and credits differ by {$gap}.",
            'hold_matches_entries' => 'The hold says '.NairaFormatter::forRole((int) $c['actual_minor']).' remains but its entries show '.NairaFormatter::forRole((int) $c['expected_minor'])."; {$gap} is unaccounted for.",
            'conservation' => "What was placed is not what remains plus what was paid out; {$gap} is unaccounted for.",
            'available_plus_frozen' => 'More is frozen than remains in the hold.',
            'terminal_hold_zero' => 'The deal is finished but '.NairaFormatter::forRole((int) $c['actual_minor']).' is still held.',
            default => "An account for this deal is below zero by {$gap}.",
        };
    }

    /** "147750.00": naira as text with exactly two decimals, integer arithmetic only. */
    public static function nairaText(int $kobo): string
    {
        $sign = $kobo < 0 ? '-' : '';
        $abs = abs($kobo);

        return $sign.intdiv($abs, 100).'.'.str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT);
    }
}
