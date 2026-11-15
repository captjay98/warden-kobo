<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

function wkTables(): array
{
    return [
        'workspaces', 'kobo_accounts', 'kobo_postings', 'kobo_entries', 'kobo_holds',
        'warden_drafts', 'warden_approvals', 'escrow_deals', 'escrow_events', 'escrow_codes',
        'escrow_code_attempts', 'escrow_proofs', 'sms_messages', 'webhook_events', 'naive_wallets',
    ];
}

function wkPgArray(array $values): string
{
    return '{'.implode(',', $values).'}';
}

function wkUniqueColumnSets(string $table): array
{
    $rows = DB::select(
        "SELECT array_to_string(array_agg(a.attname ORDER BY k.ord), ',') AS cols
         FROM pg_index i
         JOIN pg_class c ON c.oid = i.indrelid
         CROSS JOIN LATERAL unnest(i.indkey) WITH ORDINALITY AS k(attnum, ord)
         JOIN pg_attribute a ON a.attrelid = c.oid AND a.attnum = k.attnum
         WHERE c.relname = ? AND i.indisunique AND NOT i.indisprimary
         GROUP BY i.indexrelid",
        [$table],
    );

    return array_map(fn ($r) => $r->cols, $rows);
}

it('creates every section 3 table', function () {
    foreach (wkTables() as $table) {
        expect(Schema::hasTable($table))->toBeTrue("missing table {$table}");
    }
});

it('has workspace_id with a foreign key on every table except workspaces', function () {
    foreach (array_diff(wkTables(), ['workspaces']) as $table) {
        expect(Schema::hasColumn($table, 'workspace_id'))->toBeTrue("{$table} lacks workspace_id");
        $fk = DB::selectOne(
            "SELECT 1 AS ok FROM information_schema.table_constraints tc
             JOIN information_schema.key_column_usage k ON k.constraint_name = tc.constraint_name AND k.table_schema = tc.table_schema
             WHERE tc.constraint_type = 'FOREIGN KEY' AND tc.table_name = ? AND k.column_name = 'workspace_id'",
            [$table],
        );
        expect($fk)->not->toBeNull("{$table}.workspace_id has no foreign key");
    }
});

it('stores every money column as bigint named *_minor, and no float-like column exists', function () {
    $tables = wkPgArray(wkTables());
    $money = DB::select(
        "SELECT table_name, column_name, data_type FROM information_schema.columns
         WHERE table_schema = 'public' AND table_name = ANY(?::text[])
           AND column_name ~ '(amount|price|fee|balance|total|kobo|naira|minor)'",
        [$tables],
    );
    expect($money)->not->toBeEmpty();
    foreach ($money as $col) {
        expect($col->column_name)->toEndWith('_minor');
        expect($col->data_type)->toBe('bigint');
    }
    $floaty = DB::select(
        "SELECT column_name FROM information_schema.columns WHERE table_schema = 'public' AND table_name = ANY(?::text[])
           AND data_type IN ('double precision','real','numeric')",
        [$tables],
    );
    expect($floaty)->toBeEmpty();
});

it('has the workspace clock offset column, integer not null default 0', function () {
    $col = DB::selectOne("SELECT data_type, column_default, is_nullable FROM information_schema.columns WHERE table_name = 'workspaces' AND column_name = 'clock_offset_seconds'");
    expect($col->data_type)->toBe('integer');
    expect((string) $col->column_default)->toBe('0');
    expect($col->is_nullable)->toBe('NO');
});

it('has the listed unique constraints', function () {
    $expect = [
        'kobo_accounts' => 'workspace_id,kind,ref',
        'kobo_postings' => 'workspace_id,idempotency_key',
        'escrow_events' => 'workspace_id,idempotency_key',
        'webhook_events' => 'workspace_id,event_id',
        'warden_drafts' => 'token',
        'warden_approvals' => 'draft_id',
        'escrow_deals' => 'draft_id',
        'kobo_holds' => 'deal_id',
    ];
    foreach ($expect as $table => $cols) {
        expect(wkUniqueColumnSets($table))->toContain($cols);
    }
});

it('rejects non-positive entry amounts and unknown directions at the database', function () {
    $ws = DB::table('workspaces')->insertGetId(['name' => 'w', 'created_at' => now(), 'updated_at' => now()]);
    $acct = DB::table('kobo_accounts')->insertGetId(['workspace_id' => $ws, 'kind' => 'party', 'ref' => 'a']);
    $post = DB::table('kobo_postings')->insertGetId(['workspace_id' => $ws, 'idempotency_key' => 'k', 'operation' => 'x', 'result' => '{}']);
    $base = ['workspace_id' => $ws, 'posting_id' => $post, 'account_id' => $acct];

    expect(fn () => DB::transaction(fn () => DB::table('kobo_entries')->insert($base + ['direction' => 'debit', 'amount_minor' => 0])))
        ->toThrow(QueryException::class);
    expect(fn () => DB::transaction(fn () => DB::table('kobo_entries')->insert($base + ['direction' => 'sideways', 'amount_minor' => 5])))
        ->toThrow(QueryException::class);
    // Task 3.2 makes every posting balance, so the valid case is a balanced pair; firing the deferred
    // balance check now leaves no pending trigger event for the teardown rollback.
    DB::table('kobo_entries')->insert($base + ['direction' => 'debit', 'amount_minor' => 5]);
    DB::table('kobo_entries')->insert($base + ['direction' => 'credit', 'amount_minor' => 5]);
    DB::statement('SET CONSTRAINTS ALL IMMEDIATE');
    expect(DB::table('kobo_entries')->count())->toBe(2);
});

it('stores amounts above 2^31 without loss', function () {
    $ws = DB::table('workspaces')->insertGetId(['name' => 'w', 'created_at' => now(), 'updated_at' => now()]);
    $id = DB::table('naive_wallets')->insertGetId(['workspace_id' => $ws, 'balance_minor' => 9_000_000_000_000, 'created_at' => now(), 'updated_at' => now()]);
    expect((int) DB::table('naive_wallets')->where('id', $id)->value('balance_minor'))->toBe(9_000_000_000_000);
});
