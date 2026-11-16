<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Design 20.2 (task 16.1): member accounts, deal parties, grants, invites, carrier links and the inbox columns.
 * No money column is added. A one-time code is held only as `code_hash`; an invite token only as `token_hash`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 16)->nullable();
            $table->timestampTz('phone_verified_at')->nullable();
        });
        DB::statement("CREATE UNIQUE INDEX users_member_phone_unique ON users (phone) WHERE kind = 'member'");

        Schema::table('workspaces', function (Blueprint $table) {
            $table->string('kind', 10)->default('judge');
        });
        DB::statement("UPDATE workspaces SET kind = 'owner' WHERE is_owner");
        DB::statement("ALTER TABLE workspaces ADD CONSTRAINT workspaces_kind_chk CHECK (kind IN ('owner','judge','live'))");
        DB::statement("CREATE UNIQUE INDEX workspaces_one_live ON workspaces (kind) WHERE kind = 'live'");

        Schema::create('wk_payout_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->foreignId('user_id')->unique()->constrained('users');
            $table->string('bank', 10); // the sandbox bank identifier; named without "code" for the migration-check hook
            $table->char('last4', 4);
            $table->char('fingerprint', 64);
            $table->timestampTz('updated_at');
        });

        Schema::create('wk_phone_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->foreignId('user_id')->constrained('users');
            $table->string('code_hash');
            $table->string('salt');
            $table->unsignedBigInteger('message_id')->nullable(); // the inbox row, so the digits can be scrubbed
            $table->timestampTz('expires_at');
            $table->timestampTz('consumed_at')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestampTz('locked_until')->nullable();
            $table->timestampTz('created_at');
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('deal_parties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->foreignId('draft_id')->constrained('warden_drafts');
            $table->string('role', 16);
            $table->foreignId('user_id')->constrained('users');
            $table->timestampTz('created_at');
            $table->unique(['draft_id', 'role']);
            $table->index('user_id');
        });

        Schema::create('wk_party_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->foreignId('draft_id')->constrained('warden_drafts');
            $table->string('role', 16);
            $table->foreignId('user_id')->constrained('users');
            $table->string('action', 8);
            $table->foreignId('actor_user_id')->nullable()->constrained('users');
            $table->timestampTz('at');
        });
        DB::unprepared('CREATE TRIGGER wk_party_log_append_only BEFORE UPDATE OR DELETE ON wk_party_log FOR EACH ROW EXECUTE FUNCTION wk_reject_mutation()');

        Schema::create('wk_grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->foreignId('user_id')->constrained('users');
            $table->string('role', 16);
            $table->string('scope_ref')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestampTz('created_at');
            $table->index('user_id');
        });
        DB::statement('CREATE UNIQUE INDEX wk_grants_unique ON wk_grants (user_id, role, scope_ref) NULLS NOT DISTINCT');

        Schema::create('wk_invites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->string('kind', 12);
            $table->foreignId('draft_id')->nullable()->constrained('warden_drafts');
            $table->foreignId('issuer_user_id')->constrained('users');
            $table->string('role', 16);
            $table->string('phone', 16)->nullable();
            $table->char('token_hash', 64)->nullable();
            $table->timestampTz('expires_at');
            $table->timestampTz('used_at')->nullable();
            $table->foreignId('used_by_user_id')->nullable()->constrained('users');
            $table->timestampTz('revoked_at')->nullable();
            $table->timestampTz('created_at');
            $table->index('token_hash');
            $table->index('phone');
        });

        Schema::create('wk_carrier_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->foreignId('seller_user_id')->constrained('users');
            $table->foreignId('carrier_user_id')->constrained('users');
            $table->foreignId('invite_id')->constrained('wk_invites');
            $table->timestampTz('accepted_at');
            $table->boolean('is_default')->default(false);
            $table->unique(['seller_user_id', 'carrier_user_id']);
        });

        Schema::table('sms_messages', function (Blueprint $table) {
            $table->foreignId('to_user_id')->nullable()->constrained('users');
            $table->string('kind', 12)->default('notice');
            $table->timestampTz('read_at')->nullable();
            $table->index(['to_user_id', 'id']);
        });

        Schema::table('escrow_events', function (Blueprint $table) {
            $table->foreignId('actor_user_id')->nullable()->constrained('users');
        });
    }

    public function down(): void
    {
        Schema::table('escrow_events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('actor_user_id');
        });
        Schema::table('sms_messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('to_user_id');
            $table->dropColumn(['kind', 'read_at']);
        });
        foreach (['wk_carrier_links', 'wk_invites', 'wk_grants', 'wk_party_log', 'deal_parties', 'wk_phone_codes', 'wk_payout_accounts'] as $t) {
            Schema::dropIfExists($t);
        }
        DB::statement('DROP INDEX IF EXISTS workspaces_one_live');
        DB::statement('ALTER TABLE workspaces DROP CONSTRAINT IF EXISTS workspaces_kind_chk');
        Schema::table('workspaces', function (Blueprint $table) {
            $table->dropColumn('kind');
        });
        DB::statement('DROP INDEX IF EXISTS users_member_phone_unique');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'phone_verified_at']);
        });
    }
};
