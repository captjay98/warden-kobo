<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Owner ruling 27 Nov 2026: Lagos bans caution deposits, so the pack gains a refusal flag (set for Lagos here so a
 * migrated dev database gets it without re-seeding). The NIP virtual account lasts 30 minutes, so it gains `expires_at`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('state_rule_packs', function (Blueprint $table): void {
            $table->boolean('refuse_caution_deposit')->default(false)->after('refuse_inspection_fee');
        });
        DB::table('state_rule_packs')->where('state', 'LA')->update(['refuse_caution_deposit' => true]);

        Schema::table('virtual_accounts', function (Blueprint $table): void {
            $table->timestampTz('expires_at')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('virtual_accounts', fn (Blueprint $table) => $table->dropColumn('expires_at'));
        Schema::table('state_rule_packs', fn (Blueprint $table) => $table->dropColumn('refuse_caution_deposit'));
    }
};
