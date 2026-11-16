<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The live workspace holds many farmers (design 20, R21): a farm profile and a chat belong to a member there. A judge's
 * sandbox keeps one profile per workspace with no member, so both columns are nullable and a member has at most one profile.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('farm_profiles', function (Blueprint $table) {
            $table->dropUnique(['workspace_id']);
            $table->foreignId('user_id')->nullable()->unique()->constrained('users');
            $table->index('workspace_id');
        });
        Schema::table('agent_messages', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->constrained('users');
        });
    }

    public function down(): void
    {
        Schema::table('agent_messages', fn (Blueprint $t) => $t->dropConstrainedForeignId('user_id'));
        \Illuminate\Support\Facades\DB::table('farm_profiles')->whereNotNull('user_id')->delete(); // members' farms cannot fit one-per-workspace
        Schema::table('farm_profiles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropIndex(['workspace_id']);
            $table->unique('workspace_id');
        });
    }
};
