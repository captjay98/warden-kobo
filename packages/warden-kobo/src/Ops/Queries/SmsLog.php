<?php

declare(strict_types=1);

namespace WardenKobo\Ops\Queries;

use Illuminate\Support\Facades\DB;
use WardenKobo\Ops\OpsRedact;

/** The simulated SMS log. otp and invite bodies hold codes and links, so they are never shown. */
final class SmsLog
{
    public const LIMIT = 100;

    /** @return list<array{queued_at: string, delivered_at: ?string, to_role: string, kind: string, body: string}> */
    public static function run(int $workspaceId): array
    {
        return DB::table('sms_messages')->where('workspace_id', $workspaceId)->orderBy('id', 'desc')->limit(self::LIMIT)
            ->get(['queued_at', 'delivered_at', 'to_role', 'kind', 'body'])
            ->map(fn (object $r): array => [
                'queued_at' => (string) $r->queued_at, 'delivered_at' => $r->delivered_at === null ? null : (string) $r->delivered_at,
                'to_role' => (string) $r->to_role, 'kind' => (string) $r->kind,
                'body' => in_array($r->kind, ['otp', 'invite'], true) ? '[hidden]' : OpsRedact::text((string) $r->body),
            ])->values()->all();
    }
}
