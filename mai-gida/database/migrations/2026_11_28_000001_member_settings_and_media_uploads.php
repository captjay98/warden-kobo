<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fix 4: the member's own app settings (the Year-2 renewal toggle, handover haptics) and the uploads behind the
 * evidence photo, the utility bill and the live video. An upload row is what makes a media key attachable: only its
 * owner may attach it, once, for the purpose it was uploaded for. The `claimed_*` columns hold what the client said
 * about a live video; the server cannot see inside the phone's camera, so they are claims and never proof.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->boolean('renewal_reminder')->default(true);
            $table->boolean('haptics')->default(true);
            $table->timestampsTz();
        });

        Schema::create('media_uploads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->foreignId('user_id')->constrained('users');
            $table->string('purpose', 32);             // dispute_evidence | utility_bill | live_video
            $table->string('kind', 16);                // photo | video | document
            $table->string('key', 200)->unique();
            $table->string('mime', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->string('claimed_capture_source', 40)->nullable();
            $table->decimal('claimed_lat', 9, 6)->nullable();
            $table->decimal('claimed_lng', 9, 6)->nullable();
            $table->timestampTz('attached_at')->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_uploads');
        Schema::dropIfExists('member_settings');
    }
};
