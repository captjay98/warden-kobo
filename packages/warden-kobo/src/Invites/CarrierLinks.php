<?php

declare(strict_types=1);

namespace WardenKobo\Invites;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use WardenKobo\Accounts\PhoneNumber;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clocks;
use WardenKobo\Inbox\Notifier;

/**
 * The standing carrier relationship (R23.9, decided 17 Nov 2026): a seller adds a carrier by phone number, the carrier accepts
 * in the inbox, and only then may the seller name that carrier on a new deal. The carrier's payout fingerprint is part of the
 * approved payload, so the carrier has to be a known member before the draft exists.
 */
final class CarrierLinks
{
    public function __construct(private readonly Notifier $notifier)
    {
    }

    /**
     * Invite a carrier by phone. The invite is bound to that number, single use, and expires after 72 hours on the real clock.
     * Asking again for a number that already has an open invite returns that invite.
     *
     * @return int the invite id
     *
     * @throws InviteRefusedException
     */
    public function invite(WkUser $seller, PhoneNumber $phone): int
    {
        if (! Gate::forUser($seller)->allows('verified-member')) {
            throw new InviteRefusedException('unverified');
        }
        if ($phone->format() === $seller->phone) {
            throw new InviteRefusedException('self');
        }

        return DB::transaction(function () use ($seller, $phone): int {
            $now = Clocks::base()->now();
            $open = DB::table('wk_invites')->where('kind', 'carrier')->where('issuer_user_id', $seller->id)->where('phone', $phone->format())
                ->whereNull('used_at')->whereNull('revoked_at')->where('expires_at', '>', $now->toIso8601String())->orderByDesc('id')->value('id');
            if ($open !== null) {
                return (int) $open;
            }
            $id = (int) DB::table('wk_invites')->insertGetId([
                'workspace_id' => $seller->workspace_id, 'kind' => 'carrier', 'issuer_user_id' => $seller->id, 'role' => 'carrier', 'phone' => $phone->format(),
                'expires_at' => $now->addHours((int) config('warden-kobo.invites.carrier_ttl_hours', 72))->toIso8601String(), 'created_at' => $now->toIso8601String(),
            ]);
            $member = WkUser::query()->where('kind', 'member')->where('phone', $phone->format())->first();
            if ($member !== null) {
                $this->notifier->to($member, 'invite', 'carrier_invite', ['from' => $seller->name]);
            }

            return $id;
        });
    }

    /**
     * The seller's carrier invites that can still be accepted, for the "My drivers" list.
     *
     * @return list<object{id: int, phone: string, expires_at: string}>
     */
    public function pendingFrom(int $sellerId): array
    {
        $now = Clocks::base()->now()->toIso8601String();

        return DB::table('wk_invites')->where('kind', 'carrier')->where('issuer_user_id', $sellerId)->whereNull('used_at')->whereNull('revoked_at')
            ->where('expires_at', '>', $now)->orderBy('id')->get(['id', 'phone', 'expires_at'])
            ->map(fn ($r): object => (object) ['id' => (int) $r->id, 'phone' => (string) $r->phone, 'expires_at' => (string) $r->expires_at])->all();
    }

    /** The seller withdraws an invite that is still open. @throws InviteRefusedException */
    public function cancel(WkUser $seller, int $inviteId): void
    {
        DB::transaction(function () use ($seller, $inviteId): void {
            $invite = DB::table('wk_invites')->where('id', $inviteId)->where('kind', 'carrier')->where('issuer_user_id', $seller->id)->lockForUpdate()->first();
            if ($invite === null) {
                throw new InviteRefusedException('unknown');
            }
            if ($invite->used_at !== null) {
                throw new InviteRefusedException('used');
            }
            DB::table('wk_invites')->where('id', $invite->id)->whereNull('revoked_at')->update(['revoked_at' => Clocks::base()->now()->toIso8601String()]);
        });
    }

    public function isLinked(int $sellerId, int $carrierId): bool
    {
        return DB::table('wk_carrier_links')->where('seller_user_id', $sellerId)->where('carrier_user_id', $carrierId)->exists();
    }

    /** @return list<object{id: int, name: string, phone: ?string, is_default: bool}> */
    public function acceptedFor(int $sellerId): array
    {
        return DB::table('wk_carrier_links as l')->join('users as u', 'u.id', '=', 'l.carrier_user_id')->where('l.seller_user_id', $sellerId)->orderBy('l.id')
            ->get(['u.id', 'u.name', 'u.phone', 'l.is_default'])->map(fn ($r): object => (object) ['id' => (int) $r->id, 'name' => (string) $r->name, 'phone' => $r->phone, 'is_default' => (bool) $r->is_default])->all();
    }

    public function defaultFor(int $sellerId): ?int
    {
        $id = DB::table('wk_carrier_links')->where('seller_user_id', $sellerId)->where('is_default', true)->value('carrier_user_id');

        return $id === null ? null : (int) $id;
    }
}
