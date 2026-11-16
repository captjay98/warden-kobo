<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Deals\DealDrafting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use WardenKobo\Accounts\PayoutAccountStore;
use WardenKobo\Accounts\PhoneNumber;
use WardenKobo\Auth\WkUser;
use WardenKobo\Invites\CarrierLinks;
use WardenKobo\Invites\Invites;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Parties\Grants;
use WardenKobo\Warden\Draft;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Workspace;

/** Real members in the live workspace (R21 to R26), made through the package's own API. */
final class Members
{
    private static int $n = 0;

    public static function make(string $name = 'Member', bool $account = true, bool $verified = true): WkUser
    {
        $n = ++self::$n;
        $live = Workspace::live();
        CurrentWorkspace::set($live->id);
        $user = WkUser::forceCreate([
            'name' => $name, 'email' => null, 'password' => Hash::make('password-one'), 'kind' => 'member',
            'phone' => '+23480'.str_pad((string) (20_000_000 + $n), 8, '0', STR_PAD_LEFT),
            'phone_verified_at' => $verified ? now() : null, 'workspace_id' => $live->id,
        ]);
        if ($account) {
            app(PayoutAccountStore::class)->save($user, '058', str_pad((string) (2_000_000_000 + $n), 10, '0', STR_PAD_LEFT));
        }

        return $user;
    }

    /** The vendor adds the driver by phone and the driver accepts, as in the app. */
    public static function accept(WkUser $vendor, WkUser $driver): void
    {
        $id = app(CarrierLinks::class)->invite($vendor, PhoneNumber::parse((string) $driver->phone));
        app(Invites::class)->acceptCarrier($driver, $id);
    }

    public static function grant(WkUser $user, string $role, ?string $scope = null): void
    {
        app(Grants::class)->grant($user, $role, $scope);
    }

    /** @return array{vendor: WkUser, driver: WkUser, buyer: WkUser} three verified members; the driver has accepted the vendor */
    public static function trio(): array
    {
        $vendor = self::make('Vendor');
        $driver = self::make('Driver');
        self::accept($vendor, $driver);

        return ['vendor' => $vendor, 'driver' => $driver, 'buyer' => self::make('Buyer', account: false)];
    }

    /** A drafted deal by the vendor naming the driver, with the buyer link issued. */
    public static function draft(WkUser $vendor, WkUser $driver, string $item = 'HP EliteBook 840 G8'): Draft
    {
        CurrentWorkspace::set((int) $vendor->workspace_id);

        return app(DealDrafting::class)->draft(
            ['item' => $item, 'price_naira' => '150000', 'carrier_fee_naira' => '5000', 'origin' => 'jibowu', 'destination' => 'kawo', 'driver' => (string) $driver->id],
            DraftOrigin::App, null, null, $vendor,
        );
    }

    public static function claim(WkUser $buyer, Draft $draft): void
    {
        app(Invites::class)->claim($buyer, (string) DB::table('warden_drafts')->where('id', $draft->id)->value('token'));
    }
}
