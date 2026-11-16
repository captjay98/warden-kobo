<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** WaybillSafe payout accounts (sandbox): masked number and fingerprint only, one per party ref in a workspace. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payout_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->string('party_ref', 80);
            $table->string('bank', 60);
            $table->string('account_number_masked', 16);
            $table->string('fingerprint', 40);
            $table->timestampsTz();
            $table->unique(['workspace_id', 'party_ref']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payout_accounts');
    }
};
