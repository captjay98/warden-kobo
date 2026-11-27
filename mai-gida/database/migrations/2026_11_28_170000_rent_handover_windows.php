<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Realism R-07: rent handover windows counted from the tenancy start, reminders at set points, one pickup extension.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lettings', function (Blueprint $table): void {
            $table->timestampTz('pickup_extended_at')->nullable();
        });

        // One row per reminder sent, so each percentage of a window is told once.
        Schema::create('window_reminders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('letting_id')->constrained('lettings')->cascadeOnDelete();
            $table->string('kind', 16); // dispatch | pickup
            $table->unsignedSmallInteger('percent');
            $table->timestampTz('created_at');
            $table->unique(['letting_id', 'kind', 'percent']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('window_reminders');
        Schema::table('lettings', function (Blueprint $table): void {
            $table->dropColumn('pickup_extended_at');
        });
    }
};
