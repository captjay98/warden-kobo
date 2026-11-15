<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workspaces', function (Blueprint $table) {
            $table->boolean('is_owner')->default(false);
        });
        // At most one owner workspace (R16.1).
        DB::statement('CREATE UNIQUE INDEX workspaces_one_owner ON workspaces (is_owner) WHERE is_owner');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS workspaces_one_owner');
        Schema::table('workspaces', function (Blueprint $table) {
            $table->dropColumn('is_owner');
        });
    }
};
