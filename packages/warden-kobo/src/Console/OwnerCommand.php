<?php

declare(strict_types=1);

namespace WardenKobo\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use WardenKobo\Workspace\Workspace;

/** `warden:owner {name}`: creates (or updates the password of) the owner, who uses the single owner workspace (R16.1). */
final class OwnerCommand extends Command
{
    protected $signature = 'warden:owner {name : The owner\'s sign-in name} {--password= : At least 12 characters; asked for when omitted}';

    protected $description = 'Create or update the owner account in the owner workspace';

    public function handle(): int
    {
        $password = (string) ($this->option('password') ?: $this->secret('Password (at least 12 characters)'));
        if (mb_strlen($password) < 12) {
            $this->error('The owner password must be at least 12 characters.');

            return self::FAILURE;
        }

        $name = trim((string) $this->argument('name'));
        $workspace = Workspace::owner();
        $now = now();
        $existing = DB::table('users')->where('kind', 'owner')->whereRaw('lower(name) = ?', [mb_strtolower($name)])->first();
        if ($existing === null) {
            DB::table('users')->insert(['name' => $name, 'email' => null, 'password' => Hash::make($password), 'kind' => 'owner', 'workspace_id' => $workspace->id, 'created_at' => $now, 'updated_at' => $now]);
        } else {
            DB::table('users')->where('id', $existing->id)->update(['password' => Hash::make($password), 'updated_at' => $now]);
        }
        $this->info("Owner '{$name}' is ready in workspace {$workspace->id}.");

        return self::SUCCESS;
    }
}
