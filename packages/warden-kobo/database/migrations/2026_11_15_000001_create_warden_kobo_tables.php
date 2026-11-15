<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Design section 3 data model. Money is bigInteger *_minor (kobo). Every table except
 * workspaces carries workspace_id. Append-only triggers and the balance trigger are task 3.2.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workspaces', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            // Time Machine offset read by WorkspaceClock (design section 7).
            $table->integer('clock_offset_seconds')->default(0);
            $table->timestampsTz();
        });

        Schema::create('kobo_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->string('kind');
            $table->string('ref');
            $table->timestampTz('created_at')->useCurrent();
            $table->unique(['workspace_id', 'kind', 'ref']);
        });
        DB::statement("ALTER TABLE kobo_accounts ADD CONSTRAINT kobo_accounts_kind_check CHECK (kind IN ('processor_clearing','party','hold','platform_fee'))");

        Schema::create('warden_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->string('token')->unique();
            $table->jsonb('payload');
            $table->char('payload_hash', 64);
            $table->string('proposer_ref');
            $table->timestampTz('expires_at');
            $table->timestampTz('created_at')->useCurrent();
        });

        Schema::create('warden_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->foreignId('draft_id')->unique()->constrained('warden_drafts');
            $table->char('approved_hash', 64);
            $table->string('approver_ref');
            $table->timestampTz('approved_at');
        });

        Schema::create('escrow_deals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->foreignId('draft_id')->unique()->constrained('warden_drafts');
            $table->string('state');
            $table->timestampTz('deadline_at')->nullable();
            $table->string('deadline_kind')->nullable();
            $table->timestampTz('sms_queued_at')->nullable();
            $table->timestampTz('sms_delivered_at')->nullable();
            $table->integer('version')->default(0);
            $table->timestampsTz();
            $table->index(['workspace_id', 'deadline_at']);
        });

        Schema::create('kobo_postings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->string('idempotency_key');
            $table->string('operation');
            $table->jsonb('result');
            $table->timestampTz('created_at')->useCurrent();
            $table->unique(['workspace_id', 'idempotency_key']);
        });

        Schema::create('kobo_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->foreignId('posting_id')->constrained('kobo_postings');
            $table->foreignId('account_id')->constrained('kobo_accounts');
            $table->string('direction');
            $table->bigInteger('amount_minor');
            $table->timestampTz('created_at')->useCurrent();
            $table->index('posting_id');
            $table->index('account_id');
        });
        DB::statement("ALTER TABLE kobo_entries ADD CONSTRAINT kobo_entries_direction_check CHECK (direction IN ('debit','credit'))");
        DB::statement('ALTER TABLE kobo_entries ADD CONSTRAINT kobo_entries_amount_positive CHECK (amount_minor > 0)');

        Schema::create('kobo_holds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->foreignId('deal_id')->unique()->constrained('escrow_deals');
            $table->bigInteger('placed_minor');
            $table->bigInteger('remaining_minor');
            $table->bigInteger('frozen_minor')->default(0);
            $table->string('status')->default('active');
            $table->timestampsTz();
        });
        DB::statement("ALTER TABLE kobo_holds ADD CONSTRAINT kobo_holds_status_check CHECK (status IN ('active','closed'))");
        DB::statement('ALTER TABLE kobo_holds ADD CONSTRAINT kobo_holds_amounts_check CHECK (placed_minor > 0 AND remaining_minor >= 0 AND remaining_minor <= placed_minor AND frozen_minor >= 0 AND frozen_minor <= remaining_minor)');

        Schema::create('escrow_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->foreignId('deal_id')->constrained('escrow_deals');
            $table->string('from_state')->nullable();
            $table->string('to_state');
            $table->string('event');
            $table->string('actor_role');
            $table->string('idempotency_key');
            $table->jsonb('result');
            $table->foreignId('posting_id')->nullable()->constrained('kobo_postings');
            $table->jsonb('meta')->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->unique(['workspace_id', 'idempotency_key']);
            $table->index('deal_id');
        });

        Schema::create('escrow_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->foreignId('deal_id')->constrained('escrow_deals');
            $table->string('kind');
            $table->string('code_hash');
            $table->string('salt');
            $table->timestampTz('consumed_at')->nullable();
            $table->timestampTz('revoked_at')->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->index(['deal_id', 'kind']);
        });

        Schema::create('escrow_code_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->foreignId('deal_id')->unique()->constrained('escrow_deals');
            $table->integer('failed_count')->default(0);
            $table->timestampTz('locked_until')->nullable();
        });

        Schema::create('escrow_proofs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->foreignId('deal_id')->constrained('escrow_deals');
            $table->string('kind');
            $table->jsonb('meta')->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->index('deal_id');
        });

        Schema::create('sms_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->foreignId('deal_id')->nullable()->constrained('escrow_deals');
            $table->string('to_role');
            $table->text('body');
            $table->timestampTz('queued_at');
            $table->timestampTz('delivered_at')->nullable();
            $table->index(['workspace_id', 'delivered_at']);
        });

        Schema::create('webhook_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->string('event_id');
            $table->string('type');
            $table->jsonb('result')->nullable();
            $table->boolean('unmatched')->default(false);
            $table->timestampTz('received_at');
            $table->unique(['workspace_id', 'event_id']);
        });

        Schema::create('naive_wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->bigInteger('balance_minor')->default(0);
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        foreach ([
            'naive_wallets', 'webhook_events', 'sms_messages', 'escrow_proofs', 'escrow_code_attempts',
            'escrow_codes', 'escrow_events', 'kobo_holds', 'kobo_entries', 'kobo_postings',
            'escrow_deals', 'warden_approvals', 'warden_drafts', 'kobo_accounts', 'workspaces',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
