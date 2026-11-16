<?php

declare(strict_types=1);

namespace WardenKobo\Tests\Support;

use Illuminate\Support\Facades\DB;
use WardenKobo\Accounts\PayoutAccountStore;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Warden\Draft;
use WardenKobo\Warden\Warden;
use WardenKobo\Workspace\Workspace;

/** Members, drafts and carrier links for the party, invite and inbox tests. Committed rows: use DatabaseMigrations. */
final class PartyWorld
{
    private static int $n = 0;

    public static function member(string $name = 'Member', bool $account = true, bool $verified = true): WkUser
    {
        $n = ++self::$n;
        $phone = '+23480'.str_pad((string) (10_000_000 + $n), 8, '0', STR_PAD_LEFT);
        $user = WkUser::forceCreate([
            'name' => $name, 'email' => null, 'password' => 'x', 'kind' => 'member', 'phone' => $phone,
            'phone_verified_at' => $verified ? now() : null, 'workspace_id' => Workspace::live()->id,
        ]);
        if ($account) {
            app(PayoutAccountStore::class)->save($user, '058', str_pad((string) (1_000_000_000 + $n), 10, '0', STR_PAD_LEFT));
        }

        return $user;
    }

    public static function link(WkUser $seller, WkUser $carrier): void
    {
        if (DB::table('wk_carrier_links')->where('seller_user_id', $seller->id)->where('carrier_user_id', $carrier->id)->exists()) {
            return;
        }
        $workspace = Workspace::live()->id;
        $invite = (int) DB::table('wk_invites')->insertGetId([
            'workspace_id' => $workspace, 'kind' => 'carrier', 'issuer_user_id' => $seller->id, 'role' => 'carrier', 'phone' => $carrier->phone,
            'expires_at' => now()->addDay(), 'used_at' => now(), 'used_by_user_id' => $carrier->id, 'created_at' => now(),
        ]);
        DB::table('wk_carrier_links')->insert([
            'workspace_id' => $workspace, 'seller_user_id' => $seller->id, 'carrier_user_id' => $carrier->id, 'invite_id' => $invite,
            'accepted_at' => now(), 'is_default' => ! DB::table('wk_carrier_links')->where('seller_user_id', $seller->id)->exists(),
        ]);
    }

    /** An unapproved draft in the live workspace; the seller and carrier refs are the members' `user:{id}` refs. */
    public static function draft(WkUser $seller, WkUser $carrier, FakeClock $clock, array $locations = ['origin' => 'loc:o', 'destination' => 'loc:d']): Draft
    {
        $store = app(PayoutAccountStore::class);

        return (new Warden(Workspace::live()->id, $clock))->draft([
            'total_minor' => 15_500_000, 'item' => ['amount_minor' => 15_000_000], 'carrier_fee_minor' => 500_000, 'return_fee_minor' => 500_000,
            'platform_fee_minor' => 225_000, 'locations' => $locations,
            'parties' => ['seller' => "user:{$seller->id}", 'carrier' => "user:{$carrier->id}", 'approver' => 'party:buyer'],
            'payout_accounts' => ['seller' => $store->fingerprintFor($seller->id), 'carrier' => $store->fingerprintFor($carrier->id)],
        ], "user:{$seller->id}");
    }
}
