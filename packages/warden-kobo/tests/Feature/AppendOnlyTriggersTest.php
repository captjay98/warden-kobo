<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Tests\Support\LedgerSeed;

uses(DatabaseMigrations::class);

/** @return array<string, array{0: string, 1: string}> table => [update sql, delete sql], one row seeded in each */
function wkSeedAppendOnlyRows(): array
{
    $ws = LedgerSeed::workspace();
    $a = LedgerSeed::account($ws, 'a');
    $b = LedgerSeed::account($ws, 'b');
    $draft = LedgerSeed::draft($ws);
    $deal = LedgerSeed::deal($ws, $draft);
    $posting = LedgerSeed::posting($ws);
    DB::transaction(function () use ($ws, $posting, $a, $b, $draft, $deal) {
        DB::table('kobo_entries')->insert([
            ['workspace_id' => $ws, 'posting_id' => $posting, 'account_id' => $a, 'direction' => 'debit', 'amount_minor' => 100],
            ['workspace_id' => $ws, 'posting_id' => $posting, 'account_id' => $b, 'direction' => 'credit', 'amount_minor' => 100],
        ]);
        DB::table('warden_approvals')->insert(['workspace_id' => $ws, 'draft_id' => $draft, 'approved_hash' => str_repeat('a', 64), 'approver_ref' => 'x', 'approved_at' => '2026-01-01 00:00:00+00']);
        DB::table('escrow_events')->insert([
            'workspace_id' => $ws, 'deal_id' => $deal, 'to_state' => 'funded', 'event' => 'fund', 'actor_role' => 'system',
            'idempotency_key' => 'e1', 'result' => '{}',
        ]);
    });

    return [
        'kobo_entries' => ['UPDATE kobo_entries SET amount_minor = 1', 'DELETE FROM kobo_entries'],
        'kobo_postings' => ["UPDATE kobo_postings SET operation = 'x'", 'DELETE FROM kobo_postings'],
        'warden_approvals' => ["UPDATE warden_approvals SET approver_ref = 'y'", 'DELETE FROM warden_approvals'],
        'escrow_events' => ["UPDATE escrow_events SET event = 'y'", 'DELETE FROM escrow_events'],
    ];
}

it('raises on every UPDATE and DELETE against the four append-only tables, tried via raw SQL', function () {
    foreach (wkSeedAppendOnlyRows() as $table => $statements) {
        foreach ($statements as $sql) {
            $before = DB::table($table)->count();
            try {
                DB::statement($sql);
                $raised = false;
            } catch (QueryException $e) {
                $raised = str_contains($e->getMessage(), 'append-only');
            }
            expect($raised)->toBeTrue("{$table}: {$sql} did not raise append-only");
            expect(DB::table($table)->count())->toBe($before);
        }
    }
});

it('still allows INSERT on the append-only tables', function () {
    wkSeedAppendOnlyRows();
    expect(DB::table('kobo_entries')->count())->toBe(2);
});

it('refuses to commit a posting whose debits and credits differ', function () {
    $ws = LedgerSeed::workspace();
    $a = LedgerSeed::account($ws, 'a');
    $b = LedgerSeed::account($ws, 'b');
    $posting = LedgerSeed::posting($ws);

    $unbalanced = fn () => DB::transaction(fn () => DB::table('kobo_entries')->insert([
        ['workspace_id' => $ws, 'posting_id' => $posting, 'account_id' => $a, 'direction' => 'debit', 'amount_minor' => 100],
        ['workspace_id' => $ws, 'posting_id' => $posting, 'account_id' => $b, 'direction' => 'credit', 'amount_minor' => 99],
    ]));
    expect($unbalanced)->toThrow(PDOException::class, 'not balanced');
    expect(DB::table('kobo_entries')->count())->toBe(0);
});

it('refuses a one-sided posting at commit and accepts a balanced three-leg split', function () {
    $ws = LedgerSeed::workspace();
    $a = LedgerSeed::account($ws, 'a');
    $b = LedgerSeed::account($ws, 'b');
    $c = LedgerSeed::account($ws, 'c');
    $p1 = LedgerSeed::posting($ws, 'one-sided');
    $p2 = LedgerSeed::posting($ws, 'balanced');

    expect(fn () => DB::transaction(fn () => DB::table('kobo_entries')->insert(
        ['workspace_id' => $ws, 'posting_id' => $p1, 'account_id' => $a, 'direction' => 'debit', 'amount_minor' => 5],
    )))->toThrow(PDOException::class, 'not balanced');

    DB::transaction(fn () => DB::table('kobo_entries')->insert([
        ['workspace_id' => $ws, 'posting_id' => $p2, 'account_id' => $a, 'direction' => 'debit', 'amount_minor' => 100],
        ['workspace_id' => $ws, 'posting_id' => $p2, 'account_id' => $b, 'direction' => 'credit', 'amount_minor' => 60],
        ['workspace_id' => $ws, 'posting_id' => $p2, 'account_id' => $c, 'direction' => 'credit', 'amount_minor' => 40],
    ]));
    expect(DB::table('kobo_entries')->count())->toBe(3);
});
