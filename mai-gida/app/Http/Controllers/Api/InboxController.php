<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Services\Inbox\InboxTitles;
use App\Services\Renewal\RenewalReminderSender;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use WardenKobo\Inbox\Inbox;

/**
 * The member's own simulated SMS inbox over /api/v1 (R24, design §8): the package `Inbox` service
 * owns delivery, scrubbing and read-marking — the controller just shapes the page.
 */
final class InboxController extends ApiController
{
    public function __construct(private readonly Inbox $inbox, private readonly InboxTitles $titles, private readonly RenewalReminderSender $renewals) {}

    public function index(Request $request): JsonResponse
    {
        // Sweep-on-read: this member's own due renewal reminder is written before the page is read.
        $this->renewals->sendDue((int) $request->user()->id);
        $page = max(1, (int) $request->query('page', '1'));
        $result = $this->inbox->for($request->user(), $page);

        return $this->envelope(['messages' => $this->titles->present($result['messages'])] + $result);
    }

    /** The tab-bar dot: a count only, so asking never marks anything read (unlike `index`). */
    public function unread(Request $request): JsonResponse
    {
        return $this->envelope(['unread' => $this->inbox->unreadCount($request->user())]);
    }
}
