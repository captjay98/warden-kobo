<?php

declare(strict_types=1);

namespace WardenKobo\Inbox;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use InvalidArgumentException;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clock;
use WardenKobo\Clock\Clocks;

/**
 * Writes a simulated SMS into one member's inbox (design 20.6). The text comes from the `inbox.{key}` language key of the
 * app (neutral keys), else the package's own `wk::inbox.{key}`. It runs in the caller's transaction. No message ever holds a
 * Release or Reject Code (R24.5): only a verification message may carry a `code` parameter.
 */
final class Notifier
{
    /** Kinds that are delivered the moment they are written. */
    public const IMMEDIATE = ['otp', 'invite'];

    /**
     * @param  array<string, scalar|null>  $params
     * @return int the sms_messages id
     */
    public function to(WkUser $user, string $kind, string $key, array $params = [], ?int $dealId = null, ?string $about = null, ?Clock $clock = null): int
    {
        if ($kind !== 'otp') {
            foreach (array_keys($params) as $name) {
                if (preg_match('/code|pin/i', (string) $name) === 1) {
                    throw new InvalidArgumentException('Only a verification message may carry a code.');
                }
            }
        }
        $body = Lang::has("inbox.{$key}") ? __("inbox.{$key}", $params) : __("wk::inbox.{$key}", $params);
        $now = ($clock ?? Clocks::forWorkspace((int) $user->workspace_id))->now()->toIso8601String();

        $id = (int) DB::table('sms_messages')->insertGetId([
            'workspace_id' => $user->workspace_id, 'deal_id' => $dealId, 'to_role' => $about ?? 'member', 'to_user_id' => $user->id,
            'kind' => $kind, 'body' => $body, 'queued_at' => $now, 'delivered_at' => in_array($kind, self::IMMEDIATE, true) ? $now : null,
        ]);
        if ($kind === 'arrival' && $dealId !== null) {
            // the arrival notice starts the same clock the sandbox SMS does (R6.2)
            DB::table('escrow_deals')->where('id', $dealId)->whereNull('sms_queued_at')->update(['sms_queued_at' => $now]);
        }

        return $id;
    }
}
