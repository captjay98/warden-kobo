<?php

declare(strict_types=1);

namespace App\Services\Preview;

use Illuminate\Support\Facades\DB;
use WardenKobo\Money\Money;
use WardenKobo\Money\NairaFormatter;
use WardenKobo\Warden\Canonical;

/**
 * The `/l/{token}` guest preview (MG-R12.1, design §5): a share handle a WhatsApp message or an
 * MCP draft tool hands out, resolved without a session. The handle is a truncated keyed hash of
 * the row's id (the same construction the WhatsApp reply and the MCP tool use), so resolution
 * recomputes it over the newest rows — nothing token-like is ever stored or shown.
 */
final class GuestPreviewService
{
    /** How many of the newest rows a handle is resolved over. */
    private const SCAN = 500;

    /**
     * The shared quote check for a handle, or null when the token opens nothing of ours.
     *
     * @return array{verdict: string, state: string, state_name: string, violations: list<string>, blocked_fees_display: string, when: string}|null
     */
    public function quoteCheck(string $token): ?array
    {
        $ids = DB::table('quote_checks')->orderByDesc('id')->limit(self::SCAN)->pluck('id');
        foreach ($ids as $id) {
            if (! hash_equals(self::handle('quote-check', (int) $id), $token)) {
                continue;
            }

            $row = DB::table('quote_checks')->find((int) $id);
            if ($row === null) {
                return null;
            }

            $violations = json_decode((string) $row->violations_json, true);
            $pack = DB::table('state_rule_packs')->where('state', (string) $row->state)->first();

            return [
                'verdict' => (string) $row->verdict,
                'state' => (string) $row->state,
                'state_name' => $pack?->name ?? 'Nigeria',
                'violations' => array_values(array_map(
                    fn (array $v): string => (string) $v['message'],
                    is_array($violations) ? $violations : [],
                )),
                'blocked_fees_display' => NairaFormatter::format(Money::kobo((int) $row->blocked_fees_minor)),
                'when' => (string) $row->created_at,
            ];
        }

        return null;
    }

    /**
     * The open deed behind a `draft_letting` link, or null. Shows what the tenant would see first: the reference, the flat and
     * the all-in total in Naira. Never a payout detail, a code or the draft's own token.
     *
     * @return array{ref: string, title: string, total_display: string, fingerprint: string, open: bool}|null
     */
    public function deed(string $token): ?array
    {
        $rows = DB::table('warden_drafts')->orderByDesc('id')->limit(self::SCAN)->get(['id', 'ref', 'payload', 'payload_hash', 'cancelled_at']);
        foreach ($rows as $row) {
            if (! hash_equals(self::handle('draft', (int) $row->id), $token)) {
                continue;
            }

            $payload = json_decode((string) $row->payload, true);
            $description = (string) ($payload['item']['description'] ?? '');
            $title = str_contains($description, ' — ') ? trim(explode(' — ', $description, 2)[1]) : $description;

            return [
                'ref' => (string) $row->ref,
                'title' => $title,
                'total_display' => NairaFormatter::format(Money::kobo((int) ($payload['total_minor'] ?? 0))),
                'fingerprint' => Canonical::shortHash((string) $row->payload_hash),
                'open' => $row->cancelled_at === null,
            ];
        }

        return null;
    }

    /** The share handle for a row: the same keyed hash the producers build (24 hex characters). */
    public static function handle(string $kind, int $id): string
    {
        return substr(hash_hmac('sha256', $kind.':'.$id, (string) config('app.key')), 0, 24);
    }
}
