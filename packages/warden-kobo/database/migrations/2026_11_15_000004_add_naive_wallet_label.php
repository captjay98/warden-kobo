<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('naive_wallets', function (Blueprint $table) {
            $table->string('label', 20)->default('buyer');
        });
    }

    public function down(): void
    {
        Schema::table('naive_wallets', function (Blueprint $table) {
            $table->dropColumn('label');
        });
    }
};
