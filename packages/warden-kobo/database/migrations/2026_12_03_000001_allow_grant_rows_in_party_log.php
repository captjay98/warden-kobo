<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The party log also records a person being given or losing the resolver desk, which belongs to no draft: the draft
 * reference becomes optional and a nullable scope is added. The append-only trigger blocks UPDATE and DELETE only, so ALTER is fine.
 * No money column is touched.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE wk_party_log ALTER COLUMN draft_id DROP NOT NULL');
        Schema::table('wk_party_log', function ($table) {
            $table->string('scope_ref')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('wk_party_log', function ($table) {
            $table->dropColumn('scope_ref');
        });
        // Rows without a draft cannot go back under NOT NULL, and the log is append-only: keep the column optional then.
        if (! DB::table('wk_party_log')->whereNull('draft_id')->exists()) {
            DB::statement('ALTER TABLE wk_party_log ALTER COLUMN draft_id SET NOT NULL');
        }
    }
};
