<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Fix 7: the kind a landlord intends when inviting a carrier (agent | caretaker). It lives in an app table keyed by the
// package's invite id, because the app never writes the package's invite or link tables. A caretaker is never paid a fee.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carrier_kinds', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('invite_id')->unique();
            $table->unsignedBigInteger('seller_user_id');
            $table->unsignedBigInteger('carrier_user_id')->nullable();
            $table->string('kind', 12); // agent | caretaker
            $table->timestampTz('created_at');
            $table->index(['seller_user_id', 'carrier_user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carrier_kinds');
    }
};
