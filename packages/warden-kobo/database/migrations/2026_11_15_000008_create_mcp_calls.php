<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Design 19.6 (9B.2d): one append-only audit row for every tool call, resource read and prompt fetch. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mcp_calls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->unsignedBigInteger('token_id')->nullable(); // audit link only, no foreign key
            $table->string('origin', 12); // mcp, app_agent, stdio
            $table->string('server', 40);
            $table->string('kind', 10); // tool, resource, prompt
            $table->string('name', 80);
            $table->string('client_label', 80)->nullable();
            $table->jsonb('arguments')->nullable();
            $table->jsonb('result')->nullable();
            $table->string('outcome', 10); // ok, refused, error
            $table->string('error_code', 40)->nullable();
            $table->unsignedInteger('duration_ms')->default(0);
            $table->timestampTz('created_at')->useCurrent();
            $table->index(['workspace_id', 'origin', 'id']);
        });
        DB::statement("ALTER TABLE mcp_calls ADD CONSTRAINT mcp_calls_origin_chk CHECK (origin IN ('mcp','app_agent','stdio'))");
        DB::statement("ALTER TABLE mcp_calls ADD CONSTRAINT mcp_calls_kind_chk CHECK (kind IN ('tool','resource','prompt'))");
        DB::statement("ALTER TABLE mcp_calls ADD CONSTRAINT mcp_calls_outcome_chk CHECK (outcome IN ('ok','refused','error'))");
        DB::unprepared('CREATE TRIGGER mcp_calls_append_only BEFORE UPDATE OR DELETE ON mcp_calls FOR EACH ROW EXECUTE FUNCTION wk_reject_mutation()');
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS mcp_calls_append_only ON mcp_calls');
        Schema::dropIfExists('mcp_calls');
    }
};
