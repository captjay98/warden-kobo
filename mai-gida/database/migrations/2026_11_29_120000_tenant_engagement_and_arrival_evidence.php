<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Fix 10: when the tenant was first seen after arrival, the one automatic window extension, the tenant's own "Keys
// received", the optional arrival evidence, and whether a dispute opened before the tenant confirmed the keys.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lettings', function (Blueprint $table): void {
            $table->timestampTz('tenant_seen_at')->nullable();
            $table->timestampTz('window_auto_extended_at')->nullable();
            $table->unsignedSmallInteger('window_auto_extensions')->default(0);
            $table->timestampTz('tenant_keys_received_at')->nullable();
            $table->string('arrival_media_key', 500)->nullable();
            $table->string('arrival_media_purpose', 40)->nullable();
            $table->string('arrival_media_kind', 20)->nullable();
            $table->timestampTz('arrival_media_at')->nullable();
            $table->boolean('dispute_arrival_unconfirmed')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('lettings', function (Blueprint $table): void {
            $table->dropColumn(['tenant_seen_at', 'window_auto_extended_at', 'window_auto_extensions', 'tenant_keys_received_at', 'arrival_media_key', 'arrival_media_purpose', 'arrival_media_kind', 'arrival_media_at', 'dispute_arrival_unconfirmed']);
        });
    }
};
