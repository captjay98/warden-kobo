<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Realism audit batch A: which ID the landlord typed (NIN or BVN; both are 11 digits) beside the bank check, and a flag on a
 * State Rule Pack that says its rules are the MaiGida default and not an encoded state law (R-03, R-11). Additive only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('landlord_kyc_checks', function (Blueprint $table) {
            $table->string('id_kind', 3)->default('nin');
        });
        Schema::table('state_rule_packs', function (Blueprint $table) {
            $table->boolean('default_rule')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('landlord_kyc_checks', fn (Blueprint $t) => $t->dropColumn('id_kind'));
        Schema::table('state_rule_packs', fn (Blueprint $t) => $t->dropColumn('default_rule'));
    }
};
