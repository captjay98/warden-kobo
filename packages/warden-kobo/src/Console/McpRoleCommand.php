<?php

declare(strict_types=1);

namespace WardenKobo\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * `warden:mcp-role --password=`: create or update the `wk_mcp` role of design 14: it can log in and SELECT, nothing else,
 * and every transaction it opens is read-only by default. Run by the owner when provisioning; idempotent.
 */
final class McpRoleCommand extends Command
{
    protected $signature = 'warden:mcp-role {--password= : Password for the read-only role}';

    protected $description = 'Create or update the read-only wk_mcp Postgres role';

    public function handle(): int
    {
        $password = (string) $this->option('password');
        if (strlen($password) < 12) {
            $this->error('Give the read-only role a password of at least 12 characters.');

            return self::FAILURE;
        }
        $role = (string) config('warden-kobo.mcp.readonly_username', 'wk_mcp');
        if (! preg_match('/^[a-z_][a-z0-9_]{0,62}$/', $role)) {
            $this->error('The role name is not a plain identifier.');

            return self::FAILURE;
        }
        $pdo = DB::connection()->getPdo();
        $quoted = $pdo->quote($password);
        $database = DB::connection()->getDatabaseName();

        $exists = DB::selectOne('SELECT 1 AS x FROM pg_roles WHERE rolname = ?', [$role]) !== null;
        DB::statement($exists ? "ALTER ROLE {$role} WITH LOGIN PASSWORD {$quoted}" : "CREATE ROLE {$role} WITH LOGIN PASSWORD {$quoted}");
        DB::statement("ALTER ROLE {$role} SET default_transaction_read_only = on");
        DB::statement("REVOKE ALL ON ALL TABLES IN SCHEMA public FROM {$role}");
        DB::statement("GRANT CONNECT ON DATABASE \"{$database}\" TO {$role}");
        DB::statement("GRANT USAGE ON SCHEMA public TO {$role}");
        DB::statement("GRANT SELECT ON ALL TABLES IN SCHEMA public TO {$role}");
        DB::statement("ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT SELECT ON TABLES TO {$role}");
        $this->info("Role {$role} is read-only and can SELECT the tables of {$database}.");

        return self::SUCCESS;
    }
}
