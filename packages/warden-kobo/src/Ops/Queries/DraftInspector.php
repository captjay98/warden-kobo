<?php

declare(strict_types=1);

namespace WardenKobo\Ops\Queries;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use WardenKobo\Ops\OpsContext;

/** Draft lifecycle (open, approved, cancelled, expired) with the canonical payload hash and the approved hash. Never the draft token or payload. */
final class DraftInspector
{
    public const LIMIT = 100;

    /** @return list<array{ref: string, status: string, origin: string, payload_hash: string, approved_hash: ?string, hash_check: string, created_at: string, expires_at: string}> */
    public static function run(OpsContext $c): array
    {
        $now = $c->clock->now();

        return DB::table('warden_drafts as d')->leftJoin('warden_approvals as a', 'a.draft_id', '=', 'd.id')
            ->where('d.workspace_id', $c->workspaceId)->orderBy('d.id', 'desc')->limit(self::LIMIT)
            ->get(['d.id', 'd.ref', 'd.origin', 'd.payload_hash', 'd.created_at', 'd.expires_at', 'd.cancelled_at', 'a.approved_hash', 'a.id as approval_id'])
            ->map(function (object $r) use ($now): array {
                $status = match (true) {
                    $r->approval_id !== null => 'APPROVED',
                    $r->cancelled_at !== null => 'CANCELLED',
                    CarbonImmutable::parse((string) $r->expires_at)->lessThanOrEqualTo($now) => 'EXPIRED',
                    default => 'OPEN',
                };
                $check = $r->approved_hash === null ? 'n/a' : (hash_equals((string) $r->payload_hash, (string) $r->approved_hash) ? 'MATCH' : 'MISMATCH');

                return [
                    'ref' => (string) ($r->ref ?? 'draft-'.$r->id), 'status' => $status, 'origin' => (string) $r->origin, 'payload_hash' => (string) $r->payload_hash,
                    'approved_hash' => $r->approved_hash === null ? null : (string) $r->approved_hash, 'hash_check' => $check,
                    'created_at' => (string) $r->created_at, 'expires_at' => (string) $r->expires_at,
                ];
            })->values()->all();
    }
}
