<?php

declare(strict_types=1);

namespace WardenKobo\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use WardenKobo\Workspace\Workspace;

/**
 * `warden:staff` (R28.7): seeds the sample staff accounts of the live workspace from `warden-kobo.staff`, through
 * `warden:member` and `warden:grant`. Each password is read from the environment variable the entry names (an SSM secret on
 * the deploy), handed to warden:member and never printed or logged. A member that exists is left exactly as it is, so a
 * re-deploy never changes a password.
 *
 * An entry: `name`, `phone`, `password_env`, and `grants` (a list of `role` and an optional `scope`). A scope is a string,
 * or `['from' => table, 'where' => [column => value], 'prefix' => 'x:']`, which becomes `x:{id}` of the live workspace's row.
 */
final class StaffCommand extends Command
{
    protected $signature = 'warden:staff';

    protected $description = 'Create the sample staff accounts and their grants in the live workspace (owner only, idempotent)';

    public function handle(): int
    {
        $failed = false;
        foreach ((array) config('warden-kobo.staff', []) as $entry) {
            $name = (string) ($entry['name'] ?? '');
            $envName = (string) ($entry['password_env'] ?? '');
            $password = (string) ($_SERVER[$envName] ?? $_ENV[$envName] ?? getenv($envName) ?: '');
            if (mb_strlen($password) < 8) {
                $this->error("{$name}: the password variable {$envName} is missing or shorter than 8 characters.");
                $failed = true;

                continue;
            }
            $code = Artisan::call('warden:member', ['phone' => (string) $entry['phone'], 'name' => $name, '--password' => $password]);
            if ($code !== 0) {
                $this->error("{$name}: warden:member refused: ".trim(Artisan::output()));
                $failed = true;

                continue;
            }
            foreach ((array) ($entry['grants'] ?? []) as $grant) {
                $options = [];
                $scope = $this->scope($grant['scope'] ?? null);
                if ($scope !== null) {
                    $options['--scope'] = $scope;
                }
                $code = Artisan::call('warden:grant', ['phone' => (string) $entry['phone'], 'role' => (string) $grant['role']] + $options);
                if ($code !== 0) {
                    $this->error("{$name}: warden:grant refused: ".trim(Artisan::output()));
                    $failed = true;
                }
            }
            $this->info("{$name}: ready.");
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    private function scope(mixed $scope): ?string
    {
        if (is_string($scope) && $scope !== '') {
            return $scope;
        }
        if (! is_array($scope)) {
            return null;
        }
        $query = DB::table((string) $scope['from'])->where('workspace_id', Workspace::live()->id);
        foreach ((array) ($scope['where'] ?? []) as $column => $value) {
            $query->where((string) $column, $value);
        }
        $id = $query->value('id');

        return $id === null ? null : (string) ($scope['prefix'] ?? '').$id;
    }
}
