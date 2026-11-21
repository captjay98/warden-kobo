<?php

declare(strict_types=1);

namespace WardenKobo\Deals;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use WardenKobo\Auth\WkUser;
use WardenKobo\Escrow\DealState;
use WardenKobo\Invites\Invites;
use WardenKobo\Money\NairaFormatter;
use WardenKobo\Parties\PartyGate;
use WardenKobo\Parties\VisibleDeals;
use WardenKobo\Ui\NextStepData;
use WardenKobo\Ui\NextStepResolver;

/**
 * "My deals" (R25, design 20.7): every deal or draft where the member holds a role or a matching grant, from the party rows and
 * grants only, plus pending carrier invites. Nearest deadline first, then the latest change.
 */
final class MyDeals
{
    /** Which role speaks for the row when a member holds several on one deal. Apps may change it in config. */
    public const DEFAULT_PRIORITY = ['resolver', 'seller', 'carrier', 'approver', 'buyer', 'origin', 'destination', 'proposer'];

    public function __construct(private readonly PartyGate $gate, private readonly Invites $invites)
    {
    }

    /**
     * Split rows for the list screen (tour B5): live deals and invites; open drafts still waiting for the member's approval;
     * finished deals. An expired draft is in none of them: it can no longer be approved, and the sweeper cancels it.
     *
     * @param  list<DealRow>  $rows
     * @return array{live: list<DealRow>, drafts: list<DealRow>, finished: list<DealRow>}
     */
    public static function groups(array $rows, CarbonImmutable $now): array
    {
        $out = ['live' => [], 'drafts' => [], 'finished' => []];
        foreach ($rows as $r) {
            if ($r->kind === 'deal' && $r->state === 'drafted') {
                if ($r->deadline !== null && $r->deadline->greaterThan($now)) {
                    $out['drafts'][] = $r;
                }
            } elseif ($r->kind === 'deal' && DealState::from($r->state)->isTerminal()) {
                $out['finished'][] = $r;
            } else {
                $out['live'][] = $r;
            }
        }

        return $out;
    }

    /** @return list<DealRow> */
    public function for(WkUser $user): array
    {
        $query = DB::table('warden_drafts as d')->leftJoin('escrow_deals as e', 'e.draft_id', '=', 'd.id')
            ->where('d.workspace_id', $user->workspace_id)->whereNull('d.cancelled_at')
            ->select(['d.id', 'd.workspace_id', 'd.ref', 'd.payload', 'd.expires_at', 'd.created_at', 'e.id as deal_id', 'e.state', 'e.deadline_at', 'e.updated_at']);
        $drafts = VisibleDeals::constrain($query, $user, 'd.id')->limit(200)->get();
        $priority = (array) config('warden-kobo.deals.role_priority', self::DEFAULT_PRIORITY);

        $rows = [];
        foreach ($drafts as $d) {
            $hasDeal = $d->deal_id !== null;
            $roles = $this->gate->rolesOnDraft($user, (int) $d->workspace_id, (int) $d->id, $hasDeal);
            if ($roles === []) {
                continue;
            }
            usort($roles, fn (string $a, string $b): int => (array_search($a, $priority, true) <=> array_search($b, $priority, true)));
            $payload = json_decode((string) $d->payload, true, 512, JSON_THROW_ON_ERROR);
            $state = $hasDeal ? DealState::from((string) $d->state) : null;
            $deadline = $hasDeal ? ($d->deadline_at === null ? null : CarbonImmutable::parse($d->deadline_at)->utc()) : CarbonImmutable::parse($d->expires_at)->utc();

            $next = null;
            foreach ($roles as $role) {
                $next = $state === null ? NextStepResolver::forDraft($role, CarbonImmutable::parse($d->expires_at)->utc()) : NextStepResolver::forState($state, $role, $deadline);
                if ($next !== null) {
                    break;
                }
            }
            $total = $payload['total_minor'] ?? null;
            $rows[] = new DealRow(
                'deal', (string) $d->ref, (string) ($payload['item']['description'] ?? ''), $roles[0], $state?->value ?? 'drafted',
                is_int($total) ? NairaFormatter::forRole($total) : null, $next, $next?->deadlineAt ?? $deadline,
                CarbonImmutable::parse($d->updated_at ?? $d->created_at)->utc(),
            );
        }
        foreach ($this->invites->pendingFor($user) as $invite) {
            $expires = CarbonImmutable::parse($invite['expires_at'])->utc();
            $rows[] = new DealRow('invite', null, '', 'carrier', 'invited', null, null, $expires, $expires, $invite['id'], $invite['from_name']);
        }

        usort($rows, function (DealRow $a, DealRow $b): int {
            $da = $a->deadline?->getTimestamp() ?? PHP_INT_MAX;
            $db = $b->deadline?->getTimestamp() ?? PHP_INT_MAX;

            return $da <=> $db ?: ($b->updatedAt?->getTimestamp() ?? 0) <=> ($a->updatedAt?->getTimestamp() ?? 0);
        });

        return $rows;
    }
}
