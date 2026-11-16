<?php

declare(strict_types=1);

namespace WardenKobo\Queries;

use Illuminate\Support\Facades\DB;

/** Read-only access to a deal's approved payload, for app code that must not touch the package's tables (R12.2). */
final class DealPayload
{
    /** @return array{workspace_id: int, payload: array<string, mixed>}|null */
    public static function forDeal(int $dealId): ?array
    {
        $deal = DB::table('escrow_deals')->where('id', $dealId)->first();
        if ($deal === null) {
            return null;
        }
        $payload = json_decode((string) DB::table('warden_drafts')->where('id', $deal->draft_id)->value('payload'), true);

        return ['workspace_id' => (int) $deal->workspace_id, 'payload' => is_array($payload) ? $payload : []];
    }

    /** The party ref a deal's payload names for a role, or null. */
    public static function party(int $dealId, string $role): ?string
    {
        $ref = self::forDeal($dealId)['payload']['parties'][$role] ?? null;

        return is_string($ref) ? $ref : null;
    }
}
