<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Listing photos ride on `media_uploads` (a photo is an upload attached to a listing, in order) and the dispute thread is two
 * app tables plus a small read/write audit. A thread message never touches the deal: it is text and file keys, nothing else.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media_uploads', function (Blueprint $table): void {
            $table->foreignId('listing_id')->nullable()->constrained('listings')->nullOnDelete();
            $table->unsignedSmallInteger('position')->nullable();   // cover = the lowest position
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('original_name', 120)->nullable();       // a dispute attachment's display name, sanitised
            $table->index(['listing_id', 'position']);
        });

        Schema::create('disputes_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->foreignId('letting_id')->constrained('lettings');
            $table->foreignId('author_user_id')->constrained('users');
            $table->string('author_role', 16);                      // tenant | landlord | agent | resolver
            $table->text('body');
            $table->timestampTz('created_at');
            $table->index(['letting_id', 'id']);
        });

        Schema::create('message_attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('message_id')->constrained('disputes_messages')->cascadeOnDelete();
            $table->foreignId('media_upload_id')->constrained('media_uploads');
            $table->string('media_key', 200);
            $table->string('kind', 8);                              // photo | video | pdf
            $table->string('name', 120);
            $table->unsignedBigInteger('size_bytes');
            $table->index('message_id');
        });

        // Append-only: who posted or read what on a dispute thread. Ids and counts only, never body text, a key or a code.
        Schema::create('dispute_thread_audit', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->foreignId('letting_id')->constrained('lettings');
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->string('action', 32);                           // message_posted | thread_read | attachment_read
            $table->unsignedBigInteger('subject_id')->nullable();   // message id or upload id
            $table->text('detail')->nullable();                     // redacted json
            $table->timestampTz('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispute_thread_audit');
        Schema::dropIfExists('message_attachments');
        Schema::dropIfExists('disputes_messages');
        Schema::table('media_uploads', function (Blueprint $table): void {
            $table->dropIndex(['listing_id', 'position']);
            $table->dropConstrainedForeignId('listing_id');
            $table->dropColumn(['position', 'width', 'height', 'original_name']);
        });
    }
};
