<?php

declare(strict_types=1);

namespace WardenKobo\Ops\Queries;

use Illuminate\Support\Facades\DB;
use WardenKobo\Money\NairaFormatter;

/** Break It attempts of the workspace, newest first. Amounts are integer kobo shown through the formatter. */
final class HeistTelemetry
{
    public const LIMIT = 50;

    /** @return list<array{at: string, move: string, reply: string, rows_written: int, vault: string, naive_took: string, stolen: string}> */
    public static function run(int $workspaceId): array
    {
        return DB::table('wk_heist_attempts')->where('workspace_id', $workspaceId)->orderBy('id', 'desc')->limit(self::LIMIT)->get()
            ->map(fn (object $r): array => [
                'at' => (string) $r->created_at, 'move' => (string) $r->move, 'reply' => (string) $r->reply, 'rows_written' => (int) $r->rows_written,
                'vault' => NairaFormatter::forConsole((int) $r->vault_minor), 'naive_took' => NairaFormatter::forConsole((int) $r->naive_took_minor),
                'stolen' => NairaFormatter::forConsole((int) $r->stolen_minor),
            ])->values()->all();
    }
}
