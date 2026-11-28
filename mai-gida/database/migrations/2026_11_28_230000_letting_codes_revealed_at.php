<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Fix 9b N3: when the tenant first opened the codes, so a second open can ask before it replaces the pair.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lettings', function (Blueprint $table): void {
            $table->timestampTz('codes_revealed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('lettings', function (Blueprint $table): void {
            $table->dropColumn('codes_revealed_at');
        });
    }
};
