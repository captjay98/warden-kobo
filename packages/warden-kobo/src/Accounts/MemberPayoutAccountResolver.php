<?php

declare(strict_types=1);

namespace WardenKobo\Accounts;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use WardenKobo\Warden\PayoutAccountResolver;

/**
 * The live payout fingerprint of a payee whose ref in the approved payload is `user:{id}` (design 20.3). Any other ref goes
 * to the app's own resolver (the sandbox's seeded accounts), when one is given.
 */
final class MemberPayoutAccountResolver implements PayoutAccountResolver
{
    public function __construct(private readonly ?PayoutAccountResolver $fallback = null)
    {
    }

    public function fingerprint(string $dealRef, string $role): string
    {
        $payload = DB::table('escrow_deals as e')->join('warden_drafts as d', 'd.id', '=', 'e.draft_id')->where('e.id', (int) $dealRef)->value('d.payload');
        $ref = $payload === null ? null : (json_decode((string) $payload, true, 512, JSON_THROW_ON_ERROR)['parties'][$role] ?? null);
        if (is_string($ref) && preg_match('/^user:(\d+)$/', $ref, $m) === 1) {
            return app(PayoutAccountStore::class)->fingerprintFor((int) $m[1]);
        }
        if ($this->fallback !== null) {
            return $this->fallback->fingerprint($dealRef, $role);
        }

        throw new RuntimeException("no member payout account for {$role} on deal {$dealRef}");
    }
}
