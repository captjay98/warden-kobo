<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** HEIST-R4 (design 5): one append-only line per attempt. Money columns are integer kobo. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wk_heist_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->unsignedBigInteger('deal_id')->nullable();
            $table->string('move', 24);
            $table->string('reply', 160);
            $table->integer('rows_written');
            $table->bigInteger('vault_minor');
            $table->bigInteger('naive_took_minor');
            $table->bigInteger('naive_minor');
            $table->bigInteger('stolen_minor')->default(0);
            $table->timestampTz('created_at')->useCurrent();
            $table->index(['workspace_id', 'id']);
        });
        DB::unprepared('CREATE TRIGGER wk_heist_attempts_append_only BEFORE UPDATE OR DELETE ON wk_heist_attempts FOR EACH ROW EXECUTE FUNCTION wk_reject_mutation()');
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS wk_heist_attempts_append_only ON wk_heist_attempts');
        Schema::dropIfExists('wk_heist_attempts');
    }
};
