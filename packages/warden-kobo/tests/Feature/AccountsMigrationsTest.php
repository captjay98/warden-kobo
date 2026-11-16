<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use WardenKobo\Tests\Support\LedgerSeed;
use WardenKobo\Workspace\Workspace;

// 16.1 (design 20.2, R21-R24): the schema of accounts, parties, grants, invites and the inbox.

uses(DatabaseMigrations::class);

const WK_NEW_TABLES = ['wk_payout_accounts', 'wk_phone_codes', 'deal_parties', 'wk_party_log', 'wk_grants', 'wk_invites', 'wk_carrier_links'];

function wkInsertUser(string $kind, ?string $phone, string $name = 'n'): int
{
    return (int) DB::table('users')->insertGetId([
        'name' => $name, 'email' => null, 'password' => 'x', 'kind' => $kind, 'phone' => $phone, 'created_at' => now(), 'updated_at' => now(),
    ]);
}

it('adds phone columns to users and a partial unique index on member phones only', function () {
    expect(Schema::hasColumns('users', ['phone', 'phone_verified_at']))->toBeTrue();

    wkInsertUser('member', '+2348031234567', 'Ada');
    wkInsertUser('member', '+2348031234568', 'Ada'); // the same name is fine
    wkInsertUser('judge', '+2348031234567', 'Judge'); // the index covers members only
    wkInsertUser('member', null, 'No phone');
    wkInsertUser('member', null, 'No phone either');

    expect(fn () => wkInsertUser('member', '+2348031234567', 'Twin'))->toThrow(QueryException::class);
});

it('gives workspaces a kind and allows at most one live workspace', function () {
    expect(Schema::hasColumn('workspaces', 'kind'))->toBeTrue()
        ->and(Workspace::owner()->fresh()->kind)->toBe('owner')
        ->and(Workspace::create(['name' => 'judge one'])->fresh()->kind)->toBe('judge');

    DB::table('workspaces')->insert(['name' => 'live', 'kind' => 'live', 'created_at' => now(), 'updated_at' => now()]);

    expect(fn () => DB::table('workspaces')->insert(['name' => 'live 2', 'kind' => 'live', 'created_at' => now(), 'updated_at' => now()]))
        ->toThrow(QueryException::class)
        ->and(fn () => DB::table('workspaces')->insert(['name' => 'odd', 'kind' => 'visitor', 'created_at' => now(), 'updated_at' => now()]))
        ->toThrow(QueryException::class);
});

it('creates the new tables, each with a workspace foreign key', function () {
    foreach (WK_NEW_TABLES as $table) {
        expect(Schema::hasTable($table))->toBeTrue("missing {$table}");
        $fk = DB::selectOne(
            "SELECT 1 AS ok FROM information_schema.table_constraints tc
             JOIN information_schema.key_column_usage k ON k.constraint_name = tc.constraint_name AND k.table_schema = tc.table_schema
             WHERE tc.constraint_type = 'FOREIGN KEY' AND tc.table_name = ? AND k.column_name = 'workspace_id'",
            [$table],
        );
        expect($fk)->not->toBeNull("{$table}.workspace_id has no foreign key");
    }
});

it('adds the inbox columns to sms_messages and the actor column to escrow_events', function () {
    expect(Schema::hasColumns('sms_messages', ['to_user_id', 'kind', 'read_at']))->toBeTrue()
        ->and(Schema::hasColumn('escrow_events', 'actor_user_id'))->toBeTrue();
});

it('adds no money column and no float-like column with the new tables', function () {
    $tables = '{'.implode(',', [...WK_NEW_TABLES, 'sms_messages']).'}';
    $money = DB::select("SELECT column_name FROM information_schema.columns WHERE table_schema = 'public' AND table_name = ANY(?::text[]) AND column_name ~ '(amount|price|fee|balance|total|kobo|naira|minor)'", [$tables]);
    $floaty = DB::select("SELECT column_name FROM information_schema.columns WHERE table_schema = 'public' AND table_name = ANY(?::text[]) AND data_type IN ('double precision','real','numeric')", [$tables]);

    expect($money)->toBe([])->and($floaty)->toBe([]);
});

it('holds a verification code only as a hash', function () {
    expect(Schema::hasColumns('wk_phone_codes', ['code_hash', 'salt', 'expires_at', 'consumed_at', 'attempts', 'locked_until']))->toBeTrue()
        ->and(Schema::hasColumn('wk_phone_codes', 'code'))->toBeFalse()
        ->and(Schema::hasColumn('wk_invites', 'token'))->toBeFalse()
        ->and(Schema::hasColumn('wk_invites', 'token_hash'))->toBeTrue();
});

it('keeps one party per role per draft, one grant per scope and one link per pair', function () {
    $ws = LedgerSeed::workspace();
    $draft = LedgerSeed::draft($ws);
    $u1 = wkInsertUser('member', '+2348030000001');
    $u2 = wkInsertUser('member', '+2348030000002');

    DB::table('deal_parties')->insert(['workspace_id' => $ws, 'draft_id' => $draft, 'role' => 'seller', 'user_id' => $u1, 'created_at' => now()]);
    expect(fn () => DB::table('deal_parties')->insert(['workspace_id' => $ws, 'draft_id' => $draft, 'role' => 'seller', 'user_id' => $u2, 'created_at' => now()]))
        ->toThrow(QueryException::class);

    // an unscoped grant counts as one scope: NULL does not slip past the unique index
    DB::table('wk_grants')->insert(['workspace_id' => $ws, 'user_id' => $u1, 'role' => 'resolver', 'scope_ref' => null, 'created_at' => now()]);
    expect(fn () => DB::table('wk_grants')->insert(['workspace_id' => $ws, 'user_id' => $u1, 'role' => 'resolver', 'scope_ref' => null, 'created_at' => now()]))
        ->toThrow(QueryException::class);

    $invite = (int) DB::table('wk_invites')->insertGetId(['workspace_id' => $ws, 'kind' => 'carrier', 'issuer_user_id' => $u1, 'role' => 'carrier', 'phone' => '+2348030000002', 'expires_at' => now()->addDay(), 'created_at' => now()]);
    DB::table('wk_carrier_links')->insert(['workspace_id' => $ws, 'seller_user_id' => $u1, 'carrier_user_id' => $u2, 'invite_id' => $invite, 'accepted_at' => now(), 'is_default' => true]);
    expect(fn () => DB::table('wk_carrier_links')->insert(['workspace_id' => $ws, 'seller_user_id' => $u1, 'carrier_user_id' => $u2, 'invite_id' => $invite, 'accepted_at' => now(), 'is_default' => false]))
        ->toThrow(QueryException::class);
});

it('makes wk_party_log append-only, tried with raw SQL', function () {
    $ws = LedgerSeed::workspace();
    $draft = LedgerSeed::draft($ws);
    $u = wkInsertUser('member', '+2348030000003');
    DB::table('wk_party_log')->insert(['workspace_id' => $ws, 'draft_id' => $draft, 'role' => 'seller', 'user_id' => $u, 'action' => 'add', 'actor_user_id' => $u, 'at' => now()]);

    foreach (["UPDATE wk_party_log SET action = 'remove'", 'DELETE FROM wk_party_log'] as $sql) {
        $raised = false;
        try {
            DB::statement($sql);
        } catch (QueryException $e) {
            $raised = str_contains($e->getMessage(), 'append-only');
        }
        expect($raised)->toBeTrue($sql);
    }
    expect(DB::table('wk_party_log')->count())->toBe(1);
});

it('still blocks UPDATE and DELETE on escrow_events after it gained actor_user_id', function () {
    $ws = LedgerSeed::workspace();
    $deal = LedgerSeed::deal($ws, LedgerSeed::draft($ws));
    $u = wkInsertUser('member', '+2348030000004');
    DB::table('escrow_events')->insert([
        'workspace_id' => $ws, 'deal_id' => $deal, 'to_state' => 'dispatched', 'event' => 'dispatch', 'actor_role' => 'seller',
        'actor_user_id' => $u, 'idempotency_key' => 'k-actor', 'result' => '{}',
    ]);

    foreach (['UPDATE escrow_events SET actor_user_id = NULL', 'DELETE FROM escrow_events'] as $sql) {
        $raised = false;
        try {
            DB::statement($sql);
        } catch (QueryException $e) {
            $raised = str_contains($e->getMessage(), 'append-only');
        }
        expect($raised)->toBeTrue($sql);
    }
    expect((int) DB::table('escrow_events')->value('actor_user_id'))->toBe($u);
});
