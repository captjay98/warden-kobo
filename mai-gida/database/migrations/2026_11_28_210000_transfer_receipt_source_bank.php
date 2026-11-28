<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The web part-payments list shows which bank account a transfer came from. Only the last four digits are ever kept,
 * and only when the provider's notice carries the sender's account number.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transfer_receipts', function (Blueprint $table): void {
            $table->char('source_bank_last4', 4)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('transfer_receipts', function (Blueprint $table): void {
            $table->dropColumn('source_bank_last4');
        });
    }
};
