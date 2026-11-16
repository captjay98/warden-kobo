<?php

declare(strict_types=1);

namespace WardenKobo\Inbox;

use Illuminate\Support\Facades\DB;
use WardenKobo\Accounts\PhoneVerification;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clocks;
use WardenKobo\Escrow\SimulatedSmsGateway;

/**
 * A member's own simulated SMS (R24, design 20.6): only their messages, newest first, 50 a page. Opening it delivers the
 * member's own due notices (which starts the pickup clock for an arrival notice, R24.4), takes spent verification digits out
 * of the stored text (R24.6) and marks what it shows as read.
 */
final class Inbox
{
    public const PAGE_SIZE = 50;

    public function __construct(private readonly PhoneVerification $verification)
    {
    }

    /** @return array{messages: list<object{id: int, kind: string, body: string, delivered_at: string, unread: bool}>, has_more: bool} */
    public function for(WkUser $user, int $page = 1): array
    {
        $clock = Clocks::forWorkspace((int) $user->workspace_id);
        $this->verification->scrubSpent($user);
        (new SimulatedSmsGateway((int) $user->workspace_id, $clock))->deliverForUser((int) $user->id);

        $page = max(1, $page);
        $rows = DB::table('sms_messages')->where('to_user_id', $user->id)->whereNotNull('delivered_at')
            ->orderByDesc('id')->offset(($page - 1) * self::PAGE_SIZE)->limit(self::PAGE_SIZE + 1)->get(['id', 'kind', 'body', 'delivered_at', 'read_at']);
        $messages = $rows->take(self::PAGE_SIZE)->map(fn ($r): object => (object) [
            'id' => (int) $r->id, 'kind' => (string) $r->kind, 'body' => (string) $r->body, 'delivered_at' => (string) $r->delivered_at, 'unread' => $r->read_at === null,
        ])->values()->all();

        DB::table('sms_messages')->where('to_user_id', $user->id)->whereNotNull('delivered_at')->whereNull('read_at')->update(['read_at' => $clock->now()->toIso8601String()]);

        return ['messages' => $messages, 'has_more' => $rows->count() > self::PAGE_SIZE];
    }

    public function unreadCount(WkUser $user): int
    {
        return DB::table('sms_messages')->where('to_user_id', $user->id)->whereNotNull('delivered_at')->whereNull('read_at')->count();
    }
}
