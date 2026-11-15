<?php
// @target database/migrations/2026_11_15_000001_create_deals_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('deals', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('amount_minor');
            $table->unsignedSmallInteger('fee_bps');
        });
    }
};
