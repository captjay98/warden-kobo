<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M1.4: the letting keeps the package draft it was drafted through `DraftGateway` (design §4 flow
 * step 1). Read-only reference — the draft row itself belongs to the package, never written directly.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lettings', function (Blueprint $table): void {
            $table->foreignId('draft_id')->nullable()->constrained('warden_drafts')->after('workspace_id');
        });
    }

    public function down(): void
    {
        Schema::table('lettings', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('draft_id');
        });
    }
};
