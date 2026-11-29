<?php

declare(strict_types=1);

namespace App\Services\Handover;

use App\Models\Letting;
use Illuminate\Support\Facades\DB;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clocks;

/**
 * Fix 10: has the tenant looked at the letting since the keys were marked ready? Only the tenant's own authenticated reads
 * count (the letting, the codes, the inbox notice); another party's read never does. The reminder job reads
 * `tenant_seen_at` to decide whether a silent tenant gets the one automatic extension.
 */
final class TenantPresence
{
    /** The tenant read the letting (or opened its codes) after arrival. */
    public function seen(WkUser $user, Letting $letting): void
    {
        if ((int) $user->id !== (int) $letting->tenant_user_id || $letting->keys_ready_at === null) {
            return;
        }
        DB::table('lettings')->where('id', $letting->id)->whereNull('tenant_seen_at')->update(['tenant_seen_at' => $this->now($user)]);
    }

    /** The tenant opened an inbox page that lists a keys-ready notice. `$kind` is the page's filter, or null for the whole inbox. */
    public function seenInbox(WkUser $user, ?string $kind): void
    {
        if ($kind !== null && ! in_array($kind, ['arrival', 'arrival_ask'], true)) {
            return;
        }
        DB::table('lettings')->where('tenant_user_id', $user->id)->whereNotNull('keys_ready_at')->whereNull('tenant_seen_at')
            ->whereIn('deal_id', DB::table('sms_messages')->where('to_user_id', $user->id)->whereIn('kind', ['arrival', 'arrival_ask'])->whereNotNull('delivered_at')->select('deal_id'))
            ->update(['tenant_seen_at' => $this->now($user)]);
    }

    private function now(WkUser $user): string
    {
        return Clocks::forWorkspace((int) $user->workspace_id)->now()->toIso8601String();
    }
}
