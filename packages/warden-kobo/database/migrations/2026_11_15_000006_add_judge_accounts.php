<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Judge accounts (design 12, R16.9): a judge has a name and a password and no email. The app's own `users` table is used when
 * it exists; the package adds `kind`, `workspace_id`, makes `email` optional and keeps judge names unique ignoring case.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email')->nullable()->unique();
                $table->string('password');
                $table->rememberToken();
                $table->timestamps();
            });
        }
        Schema::table('users', function (Blueprint $table) {
            $table->string('kind', 12)->default('owner');
            $table->foreignId('workspace_id')->nullable()->constrained('workspaces');
        });
        DB::statement('ALTER TABLE users ALTER COLUMN email DROP NOT NULL');
        DB::statement("CREATE UNIQUE INDEX users_judge_name_unique ON users (lower(name)) WHERE kind = 'judge'");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS users_judge_name_unique');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('workspace_id');
            $table->dropColumn('kind');
        });
    }
};
