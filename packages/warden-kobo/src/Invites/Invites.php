<?php

declare(strict_types=1);

namespace WardenKobo\Invites;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use WardenKobo\Accounts\PhoneNumber;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clocks;
use WardenKobo\Parties\Parties;
use WardenKobo\Parties\PartyRefusedException;
use WardenKobo\Warden\Draft;

/**
 * Invites (R23, design 20.5). A buyer link is the draft's own token, kept only as a hash; a carrier invite has no token and is
 * bound to a phone number. Invites live in the live workspace and expire on the real clock. Nothing here logs a token.
 */
final class Invites
{
    public function __construct(private readonly Parties $parties)
    {
    }

    /** The buyer link of a draft: single use, expires with the draft, optionally bound to the buyer's phone (R23.2, R23.3). */
    public function issueBuyerLink(Draft $draft, WkUser $issuer, ?PhoneNumber $phone = null): void
    {
        $this->insertBuyerLink($draft->workspaceId, $draft->id, $issuer->id, $draft->token, $phone?->format(), $draft->expiresAt, null);
    }

    /**
     * What a link is to this member right now: open, mine, used, expired, revoked, mismatch or unknown. Shows no deal data.
     */
    public function inspect(string $token, ?WkUser $user): string
    {
        $invite = $this->byToken($token);
        if ($invite === null || $user === null || (int) $invite->workspace_id !== (int) $user->workspace_id) {
            return 'unknown';
        }
        if ($invite->revoked_at !== null || $this->draftCancelled((int) $invite->draft_id)) {
            return 'revoked';
        }
        if ($invite->used_at !== null) {
            return (int) $invite->used_by_user_id === (int) $user->id ? 'mine' : 'used';
        }
        if ($this->expired($invite)) {
            return 'expired';
        }
        if ($invite->phone !== null && $invite->phone !== $user->phone) {
            return 'mismatch';
        }

        return 'open';
    }

    /**
     * Claim a buyer link. Lock order: draft row, invite row, party insert (the unique (draft, role) index is the last guard).
     *
     * @return string the draft ref, to send the claimant to the deal
     *
     * @throws InviteRefusedException
     */
    public function claim(WkUser $user, string $token): string
    {
        $found = $this->byToken($token);
        if ($found === null || (int) $found->workspace_id !== (int) $user->workspace_id) {
            throw new InviteRefusedException('unknown');
        }
        if (! Gate::forUser($user)->allows('verified-member')) {
            throw new InviteRefusedException('unverified');
        }

        return DB::transaction(function () use ($user, $found): string {
            $draft = DB::table('warden_drafts')->where('id', $found->draft_id)->lockForUpdate()->first();
            $invite = DB::table('wk_invites')->where('id', $found->id)->lockForUpdate()->first();
            if ($draft === null || $invite === null) {
                throw new InviteRefusedException('unknown');
            }
            if ($invite->revoked_at !== null || $draft->cancelled_at !== null) {
                throw new InviteRefusedException('revoked');
            }
            if ($invite->used_at !== null) {
                if ((int) $invite->used_by_user_id === (int) $user->id) {
                    return (string) $draft->ref;
                }
                throw new InviteRefusedException('used');
            }
            if (DB::table('warden_approvals')->where('draft_id', $draft->id)->exists()) {
                throw new InviteRefusedException('used');
            }
            if ($this->expired($invite)) {
                throw new InviteRefusedException('expired');
            }
            if ($invite->phone !== null && $invite->phone !== $user->phone) {
                throw new InviteRefusedException('mismatch');
            }
            $holders = $this->parties->holders((int) $draft->id);
            if (in_array((int) $user->id, [$holders['proposer'] ?? 0, $holders['seller'] ?? 0, (int) $invite->issuer_user_id], true)) {
                throw new InviteRefusedException('issuer');
            }

            $snapshot = $this->draftOf($draft);
            try {
                $this->parties->add($snapshot, 'approver', $user, $user);
                $this->parties->add($snapshot, 'buyer', $user, $user);
            } catch (PartyRefusedException $e) {
                throw new InviteRefusedException($e->reason === 'conflict' ? 'issuer' : ($e->reason === 'role_taken' ? 'used' : $e->reason));
            }
            DB::table('wk_invites')->where('id', $invite->id)->update(['used_at' => Clocks::base()->now()->toIso8601String(), 'used_by_user_id' => $user->id]);

            return (string) $draft->ref;
        });
    }

    /**
     * The proposer replaces the link before approval (R23.8): a new token, the claimant removed, the old link revoked.
     *
     * @return string the new token (shown once, to the proposer)
     *
     * @throws InviteRefusedException
     */
    public function reissue(WkUser $by, Draft $draft): string
    {
        return DB::transaction(function () use ($by, $draft): string {
            $row = DB::table('warden_drafts')->where('id', $draft->id)->lockForUpdate()->first() ?? throw new InviteRefusedException('unknown');
            if (DB::table('warden_approvals')->where('draft_id', $draft->id)->exists()) {
                throw new InviteRefusedException('approved');
            }
            if (($this->parties->holders($draft->id)['proposer'] ?? 0) !== (int) $by->id) {
                throw new InviteRefusedException('not_proposer');
            }
            $now = Clocks::base()->now();
            $old = DB::table('wk_invites')->where('draft_id', $draft->id)->where('kind', 'buyer_link')->whereNull('revoked_at')->orderByDesc('id')->first();
            DB::table('wk_invites')->where('draft_id', $draft->id)->where('kind', 'buyer_link')->whereNull('revoked_at')->update(['revoked_at' => $now->toIso8601String()]);
            foreach (['approver', 'buyer'] as $role) {
                $this->parties->remove($this->draftOf($row), $role, $by);
            }
            $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
            DB::table('warden_drafts')->where('id', $draft->id)->update(['token' => $token]);
            $this->insertBuyerLink((int) $row->workspace_id, $draft->id, $by->id, $token, $old?->phone, CarbonImmutable::parse($row->expires_at), $now);

            return $token;
        });
    }

    /** @return array{name: string, phone_last4: string}|null the member who holds the buyer link, for the proposer to see */
    public function claimant(Draft $draft): ?array
    {
        $row = DB::table('deal_parties as p')->join('users as u', 'u.id', '=', 'p.user_id')->where('p.draft_id', $draft->id)->where('p.role', 'approver')->first(['u.name', 'u.phone']);

        return $row === null ? null : ['name' => (string) $row->name, 'phone_last4' => substr((string) $row->phone, -4)];
    }

    /**
     * Carrier invites addressed to this member's verified phone that can still be accepted.
     *
     * @return list<array{id: int, from_name: string, expires_at: string}>
     */
    public function pendingFor(WkUser $user): array
    {
        if (! Gate::forUser($user)->allows('verified-member')) {
            return [];
        }
        $now = Clocks::base()->now()->toIso8601String();

        return DB::table('wk_invites as i')->join('users as u', 'u.id', '=', 'i.issuer_user_id')
            ->where('i.kind', 'carrier')->where('i.phone', $user->phone)->where('i.workspace_id', $user->workspace_id)
            ->whereNull('i.used_at')->whereNull('i.revoked_at')->where('i.expires_at', '>', $now)->orderBy('i.id')
            ->get(['i.id', 'u.name', 'i.expires_at'])
            ->map(fn ($r): array => ['id' => (int) $r->id, 'from_name' => (string) $r->name, 'expires_at' => (string) $r->expires_at])->all();
    }

    /** @throws InviteRefusedException */
    public function acceptCarrier(WkUser $user, int $inviteId): void
    {
        DB::transaction(function () use ($user, $inviteId): void {
            $invite = $this->lockedCarrierInvite($user, $inviteId);
            $first = ! DB::table('wk_carrier_links')->where('seller_user_id', $invite->issuer_user_id)->exists();
            $now = Clocks::base()->now()->toIso8601String();
            DB::table('wk_carrier_links')->insertOrIgnore([
                'workspace_id' => $invite->workspace_id, 'seller_user_id' => $invite->issuer_user_id, 'carrier_user_id' => $user->id,
                'invite_id' => $invite->id, 'accepted_at' => $now, 'is_default' => $first,
            ]);
            DB::table('wk_invites')->where('id', $invite->id)->update(['used_at' => $now, 'used_by_user_id' => $user->id]);
        });
    }

    /** @throws InviteRefusedException */
    public function declineCarrier(WkUser $user, int $inviteId): void
    {
        DB::transaction(function () use ($user, $inviteId): void {
            $invite = $this->lockedCarrierInvite($user, $inviteId);
            DB::table('wk_invites')->where('id', $invite->id)->update(['revoked_at' => Clocks::base()->now()->toIso8601String()]);
        });
    }

    private function lockedCarrierInvite(WkUser $user, int $inviteId): object
    {
        $invite = DB::table('wk_invites')->where('id', $inviteId)->where('kind', 'carrier')->lockForUpdate()->first();
        if ($invite === null || (int) $invite->workspace_id !== (int) $user->workspace_id) {
            throw new InviteRefusedException('unknown');
        }
        if (! Gate::forUser($user)->allows('verified-member')) {
            throw new InviteRefusedException('unverified');
        }
        if ($invite->phone !== $user->phone) {
            throw new InviteRefusedException('mismatch');
        }
        if ($invite->used_at !== null) {
            throw new InviteRefusedException('used');
        }
        if ($invite->revoked_at !== null) {
            throw new InviteRefusedException('revoked');
        }
        if ($this->expired($invite)) {
            throw new InviteRefusedException('expired');
        }

        return $invite;
    }

    private function insertBuyerLink(int $workspaceId, int $draftId, int $issuerId, string $token, ?string $phone, CarbonImmutable $expiresAt, ?CarbonImmutable $now): void
    {
        DB::table('wk_invites')->insert([
            'workspace_id' => $workspaceId, 'kind' => 'buyer_link', 'draft_id' => $draftId, 'issuer_user_id' => $issuerId, 'role' => 'approver',
            'phone' => $phone, 'token_hash' => hash('sha256', $token), 'expires_at' => $expiresAt->toIso8601String(),
            'created_at' => ($now ?? Clocks::base()->now())->toIso8601String(),
        ]);
    }

    private function byToken(string $token): ?object
    {
        return DB::table('wk_invites')->where('kind', 'buyer_link')->where('token_hash', hash('sha256', $token))->orderByDesc('id')->first();
    }

    private function expired(object $invite): bool
    {
        return ! Clocks::base()->now()->lessThan(CarbonImmutable::parse($invite->expires_at));
    }

    private function draftCancelled(int $draftId): bool
    {
        return DB::table('warden_drafts')->where('id', $draftId)->whereNotNull('cancelled_at')->exists();
    }

    private function draftOf(object $row): Draft
    {
        return new Draft(
            (int) $row->id, (int) $row->workspace_id, (string) $row->token, json_decode((string) $row->payload, true, 512, JSON_THROW_ON_ERROR),
            (string) $row->payload_hash, (string) $row->proposer_ref, CarbonImmutable::parse($row->expires_at)->utc(), $row->ref, (string) $row->origin, $row->origin_label,
        );
    }
}
