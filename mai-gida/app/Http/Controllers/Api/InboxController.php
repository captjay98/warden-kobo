<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\InboxRequest;
use App\Services\Handover\TenantPresence;
use App\Services\Inbox\InboxTitles;
use App\Services\Renewal\RenewalReminderSender;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use WardenKobo\Accounts\PhoneVerification;
use WardenKobo\Clock\Clocks;
use WardenKobo\Escrow\SimulatedSmsGateway;
use WardenKobo\Inbox\Inbox;

/**
 * The member's own simulated SMS inbox over /api/v1 (R24, design §8): the package `Inbox` service
 * owns delivery, scrubbing and read-marking — the controller just shapes the page.
 */
final class InboxController extends ApiController
{
    public function __construct(private readonly Inbox $inbox, private readonly InboxTitles $titles, private readonly RenewalReminderSender $renewals) {}

    /**
     * `unread_count` is how many notices were unread when this request arrived (before this page marked what it shows as read).
     * With `kind`, only that kind is listed and only the notices shown are marked read; without it the package page is unchanged.
     */
    public function index(InboxRequest $request): JsonResponse
    {
        $user = $request->user();
        // Sweep-on-read: this member's own due renewal reminder is written before the page is read.
        $this->renewals->sendDue((int) $user->id);
        $page = max(1, (int) $request->validated('page', 1));
        $kind = $request->validated('kind');

        if ($kind === null) {
            // Deliver due notices first (the package page does the same) so the count includes them.
            (new SimulatedSmsGateway((int) $user->workspace_id, Clocks::forWorkspace((int) $user->workspace_id)))->deliverForUser((int) $user->id);
            $unread = $this->inbox->unreadCount($user);
            $result = $this->inbox->for($user, $page);
            app(TenantPresence::class)->seenInbox($user, null);

            return $this->envelope(['messages' => $this->titles->present($result['messages']), 'unread_count' => $unread] + $result);
        }

        $clock = Clocks::forWorkspace((int) $user->workspace_id);
        app(PhoneVerification::class)->scrubSpent($user);
        (new SimulatedSmsGateway((int) $user->workspace_id, $clock))->deliverForUser((int) $user->id);
        $unread = $this->inbox->unreadCount($user);

        $size = Inbox::PAGE_SIZE;
        $rows = DB::table('sms_messages')->where('to_user_id', $user->id)->whereNotNull('delivered_at')->where('kind', $kind)
            ->orderByDesc('id')->offset(($page - 1) * $size)->limit($size + 1)->get(['id', 'kind', 'body', 'delivered_at', 'read_at']);
        $messages = $rows->take($size)->map(fn ($r): object => (object) [
            'id' => (int) $r->id, 'kind' => (string) $r->kind, 'body' => (string) $r->body, 'delivered_at' => (string) $r->delivered_at, 'unread' => $r->read_at === null,
        ])->values()->all();
        DB::table('sms_messages')->whereIn('id', array_map(fn (object $m): int => $m->id, $messages))->whereNull('read_at')->update(['read_at' => $clock->now()->toIso8601String()]);

        app(TenantPresence::class)->seenInbox($user, (string) $kind);

        return $this->envelope(['messages' => $this->titles->present($messages), 'unread_count' => $unread, 'has_more' => $rows->count() > $size]);
    }

    /** The tab-bar dot: a count only, so asking never marks anything read (unlike `index`). */
    public function unread(Request $request): JsonResponse
    {
        return $this->envelope(['unread' => $this->inbox->unreadCount($request->user())]);
    }
}
