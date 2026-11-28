<?php

declare(strict_types=1);

namespace App\Services\Lettings;

use App\Models\Letting;
use App\Services\Agents\AgentLinkService;
use App\Services\Handover\RentWindowService;
use App\Services\Payments\VirtualAccountService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clocks;
use WardenKobo\Escrow\DealState;
use WardenKobo\Money\Money;
use WardenKobo\Money\NairaFormatter;

/**
 * What the web workspace asks of the member's own lettings: the Today board ("needs me") and the filtered, counted list.
 * Both start from `LettingLookup::forUser`, so a member only ever sees lettings they are a party to (a resolver: the disputed
 * ones), and both read the next step from `LettingNextAction`, so a card and a row can never disagree.
 *
 * shortcut: filtering and counting happen in memory over the member's own lettings (a few hundred at most); move to SQL
 * if one member can hold thousands.
 */
final class LettingBoard
{
    public const KINDS = ['lock_bank', 'pay_rest', 'extend_window', 'enter_code', 'mark_keys_ready', 'accept_invite', 'resolve_dispute', 'test_keys'];

    public const GROUPS = ['needs_me', 'held', 'disputed', 'done', 'all'];

    /** Order of cards that share a closing time (or have none): the most time-critical kind first. */
    private const PRIORITY = ['resolve_dispute', 'extend_window', 'enter_code', 'test_keys', 'pay_rest', 'lock_bank', 'mark_keys_ready', 'accept_invite'];

    /** The tenant is offered the one extra window when this many hours or fewer remain. */
    private const EXTEND_WITHIN_HOURS = 24;

    public function __construct(
        private readonly LettingLookup $lookup,
        private readonly LettingNextAction $next,
        private readonly VirtualAccountService $accounts,
        private readonly RentWindowService $windows,
        private readonly AgentLinkService $agents,
    ) {}

    /**
     * @return array{items: list<array<string, mixed>>, counts: array<string, int>, total: int}
     */
    public function today(WkUser $user): array
    {
        $items = [];
        foreach ($this->rows($user) as $row) {
            $letting = $row['letting'];
            $hold = NairaFormatter::format(Money::kobo((int) $letting->total_hold_minor));
            if ($row['kind'] !== null) {
                $pay = $row['kind'] === 'pay_rest';
                $items[] = $this->card($row, $row['kind'], (string) $row['label'], $pay ? $row['transfer']['expires_at'] : $row['deadline'], $pay ? (string) $row['transfer']['remaining_display'] : $hold);
            }
            if ($row['role'] === 'tenant' && $row['deal'] === 'arrived' && $this->extendIsDue($letting)) {
                $items[] = $this->card($row, 'extend_window', 'Ask for 48 more hours', $row['deadline'], $hold);
            }
        }
        foreach ($this->agents->pendingFor($user) as $invite) {
            $items[] = [
                'letting_ref' => null, 'title' => "Invite from {$invite['landlord_name']}", 'kind' => 'accept_invite',
                'label' => 'Accept invite', 'due_at' => $invite['expires_at'], 'amount_display' => null,
            ];
        }

        usort($items, fn (array $a, array $b): int => [$a['due_at'] === null, $a['due_at'] === null ? 0 : CarbonImmutable::parse($a['due_at'])->getTimestamp(), array_search($a['kind'], self::PRIORITY, true), (string) $a['letting_ref']]
            <=> [$b['due_at'] === null, $b['due_at'] === null ? 0 : CarbonImmutable::parse($b['due_at'])->getTimestamp(), array_search($b['kind'], self::PRIORITY, true), (string) $b['letting_ref']]);

        $counts = array_fill_keys(self::KINDS, 0);
        foreach ($items as $item) {
            $counts[$item['kind']]++;
        }

        return ['items' => $items, 'counts' => $counts, 'total' => count($items)];
    }

    /**
     * @param  array{status?: string, role?: string, estate?: string, q?: string, page?: int, per_page?: int}  $filters
     * @return array{lettings: list<Letting>, counts: array<string, int>, estates: list<array{estate: string, count: int}>, page: array<string, mixed>}
     */
    public function index(WkUser $user, array $filters): array
    {
        $rows = array_values(array_filter($this->rows($user), fn (array $r): bool => $this->matches($r, $filters)));

        // The chips count what the role, estate and search leave, whatever chip is selected.
        $counts = array_fill_keys(self::GROUPS, 0);
        $estates = [];
        foreach ($rows as $row) {
            foreach (self::GROUPS as $group) {
                $counts[$group] += $this->inGroup($row, $group) ? 1 : 0;
            }
            if ($row['estate'] !== null) {
                $estates[$row['estate']] = ($estates[$row['estate']] ?? 0) + 1;
            }
        }
        ksort($estates, SORT_NATURAL | SORT_FLAG_CASE);

        $group = $filters['status'] ?? 'all';
        $rows = array_values(array_filter($rows, fn (array $r): bool => $this->inGroup($r, $group)));
        $total = count($rows);
        $paged = isset($filters['page']) || isset($filters['per_page']);
        $perPage = (int) ($filters['per_page'] ?? 50);
        $page = max(1, (int) ($filters['page'] ?? 1));
        if ($paged) {
            $rows = array_slice($rows, ($page - 1) * $perPage, $perPage);
        }

        return [
            'lettings' => array_map(fn (array $r): Letting => $r['letting'], $rows),
            'counts' => $counts,
            'estates' => array_map(fn (string $e, int $n): array => ['estate' => $e, 'count' => $n], array_keys($estates), array_values($estates)),
            // Without page or per_page every letting comes back, as it always did.
            'page' => ['page' => $paged ? $page : 1, 'per_page' => $paged ? $perPage : null, 'has_more' => $paged && $page * $perPage < $total, 'total' => $total],
        ];
    }

    /**
     * Every letting this member may see, with what the board needs to know about each.
     *
     * @return list<array<string, mixed>>
     */
    private function rows(WkUser $user): array
    {
        $lettings = $this->lookup->forUser($user);
        if ($lettings === []) {
            return [];
        }
        $listings = DB::table('listings')->whereIn('id', array_map(fn (Letting $l): int => (int) $l->listing_id, $lettings))->get()->keyBy('id');
        $names = WkUser::query()->whereIn('id', array_unique(array_merge(...array_map(fn (Letting $l): array => [(int) $l->tenant_user_id, (int) $l->landlord_user_id], $lettings))))->pluck('name', 'id');

        foreach ($lettings as $letting) {
            $letting->beginMemo(); // the response resource reads the same answers; it ends the memo
        }
        app(LettingPrimer::class)->prime($lettings, $listings, $names);

        $rows = [];
        foreach ($lettings as $letting) {
            $deal = $this->lookup->dealState($letting);
            $transfer = $this->accounts->transferStatus($letting);
            $listing = $listings[(int) $letting->listing_id] ?? null;
            $role = $this->next->roleOf($user, $letting);
            $rows[] = [
                'letting' => $letting, 'deal' => $deal, 'transfer' => $transfer, 'role' => $role,
                'label' => $this->next->for($user, $letting, $deal), 'kind' => $this->next->kind($user, $letting, $deal),
                'open' => $this->lookup->isOpen($letting, $deal, (string) $transfer['state']),
                'estate' => $listing === null || $listing->neighborhood === null || $listing->neighborhood === '' ? null : (string) $listing->neighborhood,
                'title' => (string) ($listing->title ?? $letting->ref),
                'deadline' => $this->deadline($letting),
                'haystack' => mb_strtolower(implode(' ', [$letting->ref, $listing->title ?? '', $listing->street_address ?? '', $listing->neighborhood ?? '', $listing->city ?? '', $listing->unit_label ?? '',
                    $names[(int) $letting->tenant_user_id] ?? '', $names[(int) $letting->landlord_user_id] ?? ''])),
            ];
        }

        return $rows;
    }

    /** @param array<string, mixed> $row @param array<string, mixed> $filters */
    private function matches(array $row, array $filters): bool
    {
        if (isset($filters['role']) && $row['role'] !== $filters['role']) {
            return false;
        }
        if (isset($filters['estate']) && mb_strtolower((string) $row['estate']) !== mb_strtolower($filters['estate'])) {
            return false;
        }

        return ! isset($filters['q']) || $filters['q'] === '' || str_contains($row['haystack'], mb_strtolower($filters['q']));
    }

    /** @param array<string, mixed> $row */
    private function inGroup(array $row, string $group): bool
    {
        return match ($group) {
            'needs_me' => $row['kind'] !== null,
            'held' => DealState::tryFrom((string) $row['deal'])?->holdsMoney() ?? false,
            'disputed' => $row['deal'] === 'disputed_pending_resolution',
            'done' => ! $row['open'],
            default => true,
        };
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function card(array $row, string $kind, string $label, ?string $dueAt, string $amount): array
    {
        return ['letting_ref' => (string) $row['letting']->ref, 'title' => $row['title'], 'kind' => $kind, 'label' => $label, 'due_at' => $dueAt, 'amount_display' => $amount];
    }

    /** The running deal deadline (dispatch, pickup, dispute) as ISO 8601 in Lagos time, or null. */
    private function deadline(Letting $letting): ?string
    {
        if ($letting->deal_id === null) {
            return null;
        }
        $at = $this->lookup->dealRow($letting)?->deadline_at;

        return $at === null ? null : CarbonImmutable::parse((string) $at)->setTimezone((string) config('escrow.rent_windows.timezone', 'Africa/Lagos'))->toIso8601String();
    }

    private function extendIsDue(Letting $letting): bool
    {
        $window = $this->windows->status($letting);
        if ($window === null || ! $window['can_extend']) {
            return false;
        }
        $left = CarbonImmutable::parse($window['ends_at'])->getTimestamp() - Clocks::forWorkspace((int) $letting->workspace_id)->now()->getTimestamp();

        return $left <= self::EXTEND_WITHIN_HOURS * 3600;
    }
}
