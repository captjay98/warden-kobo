<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** R29 (design 20.12): the audit row says whose connection made the call, so a member's feed shows only their own. No foreign key: the audit outlives the user. */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE mcp_calls ADD COLUMN user_id bigint NULL');
        DB::statement('CREATE INDEX mcp_calls_user_idx ON mcp_calls (workspace_id, user_id, origin, id)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS mcp_calls_user_idx');
        DB::statement('ALTER TABLE mcp_calls DROP COLUMN IF EXISTS user_id');
    }
};
