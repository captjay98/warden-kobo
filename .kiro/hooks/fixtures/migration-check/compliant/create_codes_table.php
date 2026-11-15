<?php
// @target database/migrations/2026_11_15_000002_create_codes_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('deal_codes', function (Blueprint $table) {
            $table->id();
            $table->string('release_code_hash');
            $table->bigInteger('price_minor');
            $table->string('currency_code', 3);
        });
    }
};
