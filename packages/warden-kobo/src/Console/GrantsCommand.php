<?php

declare(strict_types=1);

namespace WardenKobo\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** `warden:grants`: lists every grant with the member who holds it. */
final class GrantsCommand extends Command
{
    protected $signature = 'warden:grants';

    protected $description = 'List the grants (owner only)';

    public function handle(): int
    {
        $rows = DB::table('wk_grants as g')->join('users as u', 'u.id', '=', 'g.user_id')->orderBy('g.id')->get(['u.name', 'u.phone', 'g.role', 'g.scope_ref']);
        $this->table(['Member', 'Phone', 'Role', 'Scope'], $rows->map(fn ($r): array => [$r->name, $r->phone, $r->role, $r->scope_ref ?? '(any)'])->all());

        return self::SUCCESS;
    }
}
