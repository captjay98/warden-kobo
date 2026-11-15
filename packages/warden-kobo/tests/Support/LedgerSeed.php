<?php

declare(strict_types=1);

namespace WardenKobo\Tests\Support;

use Illuminate\Support\Facades\DB;

/** Raw-SQL seed rows for ledger trigger and Kobo::run tests. Committed rows, so use DatabaseMigrations. */
final class LedgerSeed
{
    public static function workspace(): int
    {
        return (int) DB::table('workspaces')->insertGetId(['name' => 'w', 'created_at' => '2026-01-01 00:00:00+00', 'updated_at' => '2026-01-01 00:00:00+00']);
    }

    public static function account(int $workspace, string $ref, string $kind = 'party'): int
    {
        return (int) DB::table('kobo_accounts')->insertGetId(['workspace_id' => $workspace, 'kind' => $kind, 'ref' => $ref]);
    }

    public static function draft(int $workspace, string $token = 't1'): int
    {
        return (int) DB::table('warden_drafts')->insertGetId([
            'workspace_id' => $workspace, 'token' => $token.$workspace, 'payload' => '{}', 'payload_hash' => str_repeat('a', 64),
            'proposer_ref' => 'p', 'expires_at' => '2030-01-01 00:00:00+00',
        ]);
    }

    public static function deal(int $workspace, int $draft): int
    {
        return (int) DB::table('escrow_deals')->insertGetId([
            'workspace_id' => $workspace, 'draft_id' => $draft, 'state' => 'funded',
            'created_at' => '2026-01-01 00:00:00+00', 'updated_at' => '2026-01-01 00:00:00+00',
        ]);
    }

    public static function posting(int $workspace, string $key = 'k1'): int
    {
        return (int) DB::table('kobo_postings')->insertGetId(['workspace_id' => $workspace, 'idempotency_key' => $key, 'operation' => 'test', 'result' => '{}']);
    }
}
