<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Realism R-06: a real bank transfer is never "no money taken in". Every transfer that lands on a letting's virtual
 * account is a receipt (idempotent on the provider's event id). Receipts below the hold total wait as a per-letting
 * pending balance; money that cannot fund the hold (underpaid, overpaid, paid late) becomes an open refund task.
 * Neither table is a ledger: the Kobo hold is only placed, through `PartyGate::approve`, once the exact total is in.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transfer_receipts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->foreignId('letting_id')->constrained('lettings');
            $table->foreignId('virtual_account_id')->constrained('virtual_accounts');
            $table->string('provider_event_id')->unique();
            $table->bigInteger('amount_minor');
            // pending (in the balance) | applied (went into the hold) | excess (over the total) | late | refund_due
            $table->string('outcome', 16);
            $table->timestampsTz();
            $table->index(['letting_id', 'outcome']);
        });

        Schema::create('refund_tasks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->foreignId('letting_id')->constrained('lettings');
            $table->bigInteger('amount_minor');
            $table->string('reason', 16);   // underpaid | overpaid | paid_late
            $table->string('status', 16)->default('open'); // open | paid
            $table->timestampTz('paid_at')->nullable();
            $table->timestampsTz();
            $table->index(['letting_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refund_tasks');
        Schema::dropIfExists('transfer_receipts');
    }
};
