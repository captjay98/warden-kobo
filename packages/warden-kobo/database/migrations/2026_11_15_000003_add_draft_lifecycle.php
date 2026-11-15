<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Design 19.5 (9B.3-9B.4): draft lifecycle and metadata.
 * warden_drafts gains cancelled_at and the origin columns (payload and payload_hash are untouched, so origin is not
 * part of the approved terms). escrow_events may now belong to a draft that never became a deal (reject_draft).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warden_drafts', function (Blueprint $table) {
            $table->char('ref', 12)->nullable();
            $table->string('origin', 12)->default('app');
            $table->string('origin_label', 80)->nullable();
            $table->unsignedBigInteger('origin_token_id')->nullable(); // audit link only, no foreign key
            $table->timestampTz('cancelled_at')->nullable();
            $table->unique(['workspace_id', 'ref']);
        });

        Schema::table('escrow_events', function (Blueprint $table) {
            $table->foreignId('draft_id')->nullable()->constrained('warden_drafts');
            $table->index('draft_id');
        });
        DB::unprepared('ALTER TABLE escrow_events ALTER COLUMN deal_id DROP NOT NULL');
        DB::unprepared('ALTER TABLE escrow_events ADD CONSTRAINT escrow_events_subject_chk CHECK (deal_id IS NOT NULL OR draft_id IS NOT NULL)');
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE escrow_events DROP CONSTRAINT IF EXISTS escrow_events_subject_chk');
        Schema::table('escrow_events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('draft_id');
        });
        Schema::table('warden_drafts', function (Blueprint $table) {
            $table->dropUnique(['workspace_id', 'ref']);
            $table->dropColumn(['ref', 'origin', 'origin_label', 'origin_token_id', 'cancelled_at']);
        });
    }
};
