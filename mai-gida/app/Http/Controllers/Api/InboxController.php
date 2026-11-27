<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use WardenKobo\Inbox\Inbox;

/**
 * The member's own simulated SMS inbox over /api/v1 (R24, design §8): the package `Inbox` service
 * owns delivery, scrubbing and read-marking — the controller just shapes the page.
 */
final class InboxController extends ApiController
{
    public function __construct(private readonly Inbox $inbox) {}

    public function index(Request $request): JsonResponse
    {
        $page = max(1, (int) $request->query('page', '1'));

        return $this->envelope($this->inbox->for($request->user(), $page));
    }

    /** The tab-bar dot: a count only, so asking never marks anything read (unlike `index`). */
    public function unread(Request $request): JsonResponse
    {
        return $this->envelope(['unread' => $this->inbox->unreadCount($request->user())]);
    }
}
