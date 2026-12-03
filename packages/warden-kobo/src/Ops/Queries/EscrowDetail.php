<?php

declare(strict_types=1);

namespace WardenKobo\Ops\Queries;

use Illuminate\Support\Facades\DB;
use WardenKobo\Money\NairaFormatter;
use WardenKobo\Ops\OpsProfile;
use WardenKobo\Ops\OpsRedact;
use WardenKobo\Queries\LedgerTapeQuery;
use WardenKobo\Queries\LedgerVerifier;

/** One deal of the workspace, by ref. Reads no code, token or phone-code table. Null when the ref is not in this workspace. */
final class EscrowDetail
{
    /** @return array<string, mixed>|null */
    public static function find(int $workspaceId, string $ref, OpsProfile $profile): ?array
    {
        $deal = DB::table('escrow_deals as d')->join('warden_drafts as dr', 'dr.id', '=', 'd.draft_id')
            ->where('d.workspace_id', $workspaceId)->where('dr.ref', $ref)
            ->first(['d.id', 'd.draft_id', 'd.state', 'd.deadline_at', 'd.deadline_kind', 'd.version', 'd.created_at', 'dr.ref']);
        if ($deal === null) {
            return null;
        }
        $dealId = (int) $deal->id;

        $events = DB::table('escrow_events')->where('workspace_id', $workspaceId)
            ->where(fn ($q) => $q->where('deal_id', $dealId)->orWhere('draft_id', (int) $deal->draft_id))
            ->orderBy('id')->get(['created_at', 'from_state', 'to_state', 'event', 'actor_role', 'result', 'meta'])
            ->map(fn (object $e): array => [
                'at' => (string) $e->created_at, 'from' => $e->from_state, 'to' => (string) $e->to_state, 'event' => (string) $e->event,
                'actor' => $profile->roleLabel((string) $e->actor_role), 'result' => OpsRedact::json($e->result), 'meta' => OpsRedact::json($e->meta),
            ])->all();

        $parties = DB::table('deal_parties as p')->join('users as u', 'u.id', '=', 'p.user_id')
            ->leftJoin('wk_payout_accounts as a', 'a.user_id', '=', 'p.user_id')
            ->where('p.workspace_id', $workspaceId)->where('p.draft_id', (int) $deal->draft_id)->orderBy('p.id')
            ->get(['p.role', 'u.name', 'a.bank', 'a.last4', 'a.fingerprint'])
            ->map(fn (object $p): array => [
                'role' => $profile->roleLabel((string) $p->role), 'name' => (string) $p->name,
                'bank' => $p->bank, 'last4' => $p->last4, 'fingerprint' => $p->fingerprint === null ? null : substr((string) $p->fingerprint, 0, 8),
            ])->all();

        $proofs = DB::table('escrow_proofs')->where('workspace_id', $workspaceId)->where('deal_id', $dealId)->orderBy('id')
            ->get(['id', 'kind', 'meta', 'created_at'])
            ->map(fn (object $p): array => [
                'kind' => (string) $p->kind, 'meta' => OpsRedact::json($p->meta), 'at' => (string) $p->created_at, 'url' => $profile->proofLink((int) $p->id),
            ])->all();

        $postings = DB::table('kobo_postings as p')->whereIn('p.id', fn ($q) => $q->select('e.posting_id')->from('kobo_entries as e')
            ->join('kobo_accounts as a', 'a.id', '=', 'e.account_id')->where('a.workspace_id', $workspaceId)->where('a.kind', 'hold')->where('a.ref', "hold:{$dealId}"))
            ->where('p.workspace_id', $workspaceId)->orderBy('p.id')->get(['p.id', 'p.operation', 'p.created_at'])
            ->map(fn (object $p): array => ['id' => (int) $p->id, 'operation' => (string) $p->operation, 'at' => (string) $p->created_at])->all();

        $hold = DB::table('kobo_holds')->where('workspace_id', $workspaceId)->where('deal_id', $dealId)->first();
        $verify = LedgerVerifier::verify($workspaceId, $dealId);

        return [
            'ref' => (string) $deal->ref, 'state' => (string) $deal->state, 'deadline_at' => $deal->deadline_at, 'deadline_kind' => $deal->deadline_kind,
            'created_at' => (string) $deal->created_at,
            'events' => $events, 'parties' => $parties, 'proofs' => $proofs, 'postings' => $postings,
            'tape' => LedgerTapeQuery::forDeal($workspaceId, $dealId),
            'hold' => $hold === null ? null : [
                'status' => (string) $hold->status,
                'placed' => NairaFormatter::forRole((int) $hold->placed_minor), 'remaining' => NairaFormatter::forRole((int) $hold->remaining_minor),
                'frozen' => NairaFormatter::forRole((int) $hold->frozen_minor),
            ],
            'balanced' => $verify['ok'], 'verify_note' => $verify['note'],
            'resolve_url' => $profile->resolveLink((string) $deal->ref),
        ];
    }
}
