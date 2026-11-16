<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** InputRun's own data (design 11, 19.11): the Sample Feed Mill Catalog, the farm profile, orders and the agent chat. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->string('name', 80);
            $table->string('city', 60);
            $table->boolean('allowlisted')->default(true);
            // The supplier's payout account lives in payout_accounts under this party ref.
            $table->string('party_ref', 80);
            $table->timestampsTz();
            $table->unique(['workspace_id', 'party_ref']);
        });

        Schema::create('catalog_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->foreignId('supplier_id')->constrained('suppliers');
            $table->string('name', 120);
            $table->string('category', 40);
            $table->text('description');
            $table->string('unit', 30)->default('25 kg bag');
            $table->bigInteger('unit_price_minor');
            $table->timestampsTz();
            $table->index(['workspace_id', 'category']);
        });

        Schema::create('delivery_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->foreignId('supplier_id')->constrained('suppliers');
            $table->string('code', 30);
            $table->string('label', 80);
            $table->bigInteger('fee_minor');
            $table->timestampsTz();
            $table->unique(['supplier_id', 'code']);
        });

        Schema::create('farm_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->unique()->constrained('workspaces');
            $table->string('farm_name', 80);
            $table->bigInteger('limit_minor');
            $table->string('farm_gate_ref', 40);
            $table->timestampsTz();
        });

        // One request per order the farmer or the agent starts: the limit is read live from here at commit (R5.4).
        Schema::create('order_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->string('request_text', 500)->nullable();
            $table->bigInteger('budget_cap_minor');
            $table->string('draft_ref', 12)->nullable();
            $table->timestampsTz();
            $table->index(['workspace_id', 'draft_ref']);
        });

        Schema::create('agent_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces');
            $table->string('role', 12);
            $table->text('body');
            $table->json('steps')->nullable();
            $table->string('draft_ref', 12)->nullable();
            $table->timestampsTz();
            $table->index(['workspace_id', 'id']);
        });
    }

    public function down(): void
    {
        foreach (['agent_messages', 'order_requests', 'farm_profiles', 'delivery_options', 'catalog_items', 'suppliers'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
