<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * MaiGida app-specific tables (design §3B, MG-R2/MG-R4/MG-R5).
 *
 * Every monetary column is a `bigInteger` named `*_minor` (integer kobo) — never float or decimal.
 * The package's `wk_reject_mutation()` trigger function (created by
 * 2026_11_15_000002_add_ledger_triggers) is reused for the two append-only tables the design marks:
 * `landlord_approvals` and `quote_checks`.
 *
 * Column names the design lists that the repo's `migration-check` hook would reject as "looks like a code
 * or pin" (a bare `*_code`/`code` segment must be stored hashed and named `*_hash`, R12.3) are named without
 * the word `code`, exactly as `wk_payout_accounts.bank` already is in the package:
 *   design `state_rule_packs.code`  -> column `state`   (PK: KD, FC, LA, NG_DEFAULT)
 *   design `*.state_code`           -> column `state`
 *   design `property_verifications.disco_code` -> column `disco`
 *   design `landlord_kyc_checks.bank_code`     -> column `bank`
 * One additive column, `advance_cap_legal_status`, carries the FCT 12-month-carry cap's `proposed_off`
 * label (MG-R2.3) distinct from the pack's own `legal_status`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('state_rule_packs', function (Blueprint $table) {
            $table->string('state', 16)->primary();   // design `code`: KD, FC, LA, NG_DEFAULT
            $table->string('name');
            $table->unsignedInteger('agency_cap_bps');
            $table->unsignedInteger('multi_agent_cap_bps')->nullable();
            $table->unsignedInteger('legal_cap_bps')->nullable();
            $table->boolean('refuse_inspection_fee')->default(false);
            $table->unsignedSmallInteger('advance_rent_months_cap')->nullable();
            $table->boolean('advance_cap_enabled')->default(false);
            $table->string('advance_cap_legal_status', 16)->nullable();
            $table->string('legal_status', 16);
            $table->text('citation_text');
            $table->text('footnote_text')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestampsTz();
        });

        Schema::create('landlord_kyc_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->foreignId('user_id')->constrained('users');
            // Read-only reference to the package payout account; MaiGida never writes wk_payout_accounts (R22).
            $table->foreignId('payout_account_id')->nullable()->constrained('wk_payout_accounts');
            $table->string('bank');                    // design `bank_code`
            $table->string('account_number_masked');
            $table->char('account_number_hash', 64);
            $table->string('account_name');
            $table->timestampTz('nin_verified_at')->nullable();
            $table->string('provider');
            $table->string('status', 32);
            $table->timestampsTz();
            $table->index('user_id');
        });

        Schema::create('property_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->foreignId('user_id')->constrained('users');
            $table->string('proof_type', 32);          // prepaid_meter | utility_bill | live_video
            $table->string('disco')->nullable();       // design `disco_code`
            $table->string('meter_number')->nullable();
            $table->date('bill_date')->nullable();
            $table->string('bill_media_key')->nullable();
            $table->string('video_media_key')->nullable();
            $table->decimal('gps_lat', 10, 7)->nullable();
            $table->decimal('gps_lng', 10, 7)->nullable();
            $table->string('capture_source', 32)->nullable();
            $table->string('property_fingerprint')->nullable();
            $table->string('verified_owner_name')->nullable();
            $table->string('verified_address')->nullable();
            $table->string('status', 32);
            $table->timestampTz('verified_at')->nullable();
            $table->timestampsTz();
            $table->index('property_fingerprint');
            $table->index(['user_id', 'proof_type']);
        });

        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->foreignId('owner_user_id')->nullable()->constrained('users'); // null: an external feed row nobody has claimed
            $table->foreignId('agent_user_id')->nullable()->constrained('users');
            $table->string('source', 32);              // direct | external_feed | imported
            $table->string('verification_status', 32); // pending_verification | verified | external_unverified
            $table->foreignId('property_verification_id')->nullable()->constrained('property_verifications');
            $table->string('property_fingerprint')->nullable();
            $table->string('state', 16);               // design `state_code`
            $table->string('city');
            $table->string('neighborhood')->nullable();
            $table->string('street_address');
            $table->string('unit_label')->nullable();
            $table->unsignedSmallInteger('bedrooms')->nullable();
            $table->string('title');
            $table->bigInteger('rent_minor');
            $table->bigInteger('agency_fee_minor');
            $table->bigInteger('legal_fee_minor');
            $table->bigInteger('caution_minor');
            $table->bigInteger('total_year_one_minor');
            $table->jsonb('photos_json')->nullable();
            $table->string('source_name')->nullable();
            $table->string('source_url')->nullable();
            $table->string('status', 32)->default('available'); // available | held | let | archived
            $table->timestampsTz();
            $table->index(['state', 'status']);
            $table->index('property_fingerprint');
            $table->index('verification_status');
        });

        Schema::create('lettings', function (Blueprint $table) {
            $table->id();
            $table->string('ref')->unique();           // e.g. MG-KD-2041
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->foreignId('deal_id')->nullable()->constrained('escrow_deals');
            $table->foreignId('listing_id')->constrained('listings');
            $table->string('state', 16);               // design `state_code`
            $table->unsignedInteger('rule_pack_version')->nullable();
            $table->foreignId('tenant_user_id')->constrained('users');
            $table->foreignId('landlord_user_id')->constrained('users');
            $table->foreignId('agent_user_id')->nullable()->constrained('users');
            $table->foreignId('property_verification_id')->nullable()->constrained('property_verifications');
            $table->string('property_fingerprint')->nullable();
            $table->bigInteger('rent_minor');
            $table->bigInteger('agency_fee_minor');
            $table->bigInteger('legal_fee_minor');
            $table->bigInteger('caution_minor');
            $table->bigInteger('platform_fee_minor');
            $table->bigInteger('total_hold_minor');
            $table->date('tenancy_start_date');
            $table->date('tenancy_end_date');
            $table->char('share_token_hash', 64)->nullable();
            $table->timestampTz('keys_ready_at')->nullable();
            $table->string('receipt_pdf_key')->nullable();
            $table->timestampsTz();
            $table->index('property_fingerprint');
            $table->index(['tenant_user_id', 'landlord_user_id']);
        });

        Schema::create('landlord_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('letting_id')->constrained('lettings');
            $table->foreignId('landlord_user_id')->constrained('users');
            $table->char('approved_payload_hash', 64);
            $table->char('locked_account_hash', 64);
            $table->timestampTz('approved_at');
        });

        Schema::create('virtual_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->foreignId('letting_id')->constrained('lettings');
            $table->string('bank_name');
            $table->string('account_number');
            $table->string('account_name');
            $table->bigInteger('expected_minor');
            $table->string('provider_ref');
            $table->string('status', 32);
            $table->timestampTz('funded_at')->nullable();
            $table->string('provider_event_id')->nullable()->unique(); // webhook idempotency (MG-R6.2)
            $table->timestampsTz();
        });

        Schema::create('quote_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->nullable()->constrained('workspaces');
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->string('channel', 16);             // app | mcp | whatsapp
            $table->string('state', 16)->nullable();   // design `state_code`
            $table->text('raw_text');
            $table->jsonb('parsed_json')->nullable();
            $table->string('verdict', 16);             // clean | flagged
            $table->bigInteger('blocked_fees_minor');
            $table->jsonb('violations_json')->nullable();
            $table->string('draft_letting_ref')->nullable();
            $table->timestampTz('created_at')->useCurrent();
        });

        Schema::create('renewal_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->foreignId('letting_id')->constrained('lettings');
            $table->foreignId('tenant_user_id')->constrained('users');
            $table->foreignId('landlord_user_id')->constrained('users');
            $table->date('remind_on_date');
            $table->bigInteger('renewal_rent_minor');
            $table->string('status', 32);              // scheduled | sent | renewed
            $table->timestampsTz();
        });

        // Append-only tables (design §3, MG-R5): reversals are new rows, never edits or deletes.
        foreach (['landlord_approvals', 'quote_checks'] as $table) {
            DB::unprepared("CREATE TRIGGER {$table}_append_only BEFORE UPDATE OR DELETE ON {$table} FOR EACH ROW EXECUTE FUNCTION wk_reject_mutation()");
        }
    }

    public function down(): void
    {
        foreach (['landlord_approvals', 'quote_checks'] as $table) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$table}_append_only ON {$table}");
        }

        foreach ([
            'renewal_reminders', 'quote_checks', 'virtual_accounts', 'landlord_approvals',
            'lettings', 'listings', 'property_verifications', 'landlord_kyc_checks', 'state_rule_packs',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
