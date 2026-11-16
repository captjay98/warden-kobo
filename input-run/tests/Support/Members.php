<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Catalog\CatalogQuery;
use App\Catalog\LiveSeeder;
use App\Deals\OrderDrafting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use WardenKobo\Accounts\MemberSignup;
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

    /** The live workspace with its Sample Feed Mill Catalog, made current. */
    public static function live(): Workspace
    {
        $ws = Workspace::live();
        app(LiveSeeder::class)->seed();
        CurrentWorkspace::set($ws->id);

        return $ws;
    }

    /** A verified member made by the real sign-up, so the farm profile and the farm-gate grant exist. */
    public static function farmer(string $name = 'Farmer'): WkUser
    {
        $n = ++self::$n;
        self::live();
        $user = app(MemberSignup::class)->register($name, '+23480'.str_pad((string) (30_000_000 + $n), 8, '0', STR_PAD_LEFT), 'password-one');
        $user->forceFill(['phone_verified_at' => now()])->save();

        return $user->refresh();
    }

    /** A verified member with a payout account, made the way the owner command makes one (no farm). */
    public static function make(string $name = 'Member', bool $account = true): WkUser
    {
        $n = ++self::$n;
        $live = self::live();
        $user = WkUser::forceCreate([
            'name' => $name, 'email' => null, 'password' => Hash::make('password-one'), 'kind' => 'member',
            'phone' => '+23480'.str_pad((string) (40_000_000 + $n), 8, '0', STR_PAD_LEFT), 'phone_verified_at' => now(), 'workspace_id' => $live->id,
        ]);
        if ($account) {
            app(PayoutAccountStore::class)->save($user, '058', str_pad((string) (3_000_000_000 + $n), 10, '0', STR_PAD_LEFT));
        }

        return $user;
    }

    public static function grant(WkUser $user, string $role, ?string $scope = null): void
    {
        app(Grants::class)->grant($user, $role, $scope);
    }

    public static function supplierId(string $name = 'Kano Feed Mill'): int
    {
        return (int) DB::table('suppliers')->where('workspace_id', Workspace::live()->id)->where('name', $name)->value('id');
    }

    /** The mill invites a driver by phone and the driver accepts, as in the app. */
    public static function accept(WkUser $mill, WkUser $driver): void
    {
        $id = app(CarrierLinks::class)->invite($mill, PhoneNumber::parse((string) $driver->phone));
        app(Invites::class)->acceptCarrier($driver, $id);
    }

    /** @return array{mill: WkUser, driver: WkUser, supplier: int} a mill tied to Kano Feed Mill, with an accepted default driver */
    public static function mill(string $supplier = 'Kano Feed Mill', bool $driverAccepts = true): array
    {
        $mill = self::make('Mill staff');
        $driver = self::make('Haulage driver');
        $id = self::supplierId($supplier);
        self::grant($mill, 'seller', "supplier:{$id}");
        $driverAccepts ? self::accept($mill, $driver) : app(CarrierLinks::class)->invite($mill, PhoneNumber::parse((string) $driver->phone));

        return ['mill' => $mill, 'driver' => $driver, 'supplier' => $id];
    }

    public static function itemId(string $supplier = 'Kano Feed Mill', string $like = 'layer feed'): int
    {
        return (int) collect(CatalogQuery::search($like))->firstWhere('mill', $supplier)['item_id'];
    }

    public static function order(WkUser $farmer, int $qty = 10): Draft
    {
        CurrentWorkspace::set((int) $farmer->workspace_id);

        return app(OrderDrafting::class)->draft([['item_id' => self::itemId(), 'qty' => $qty]], 'standard', DraftOrigin::App, null, null, null, null, null, $farmer)['draft'];
    }
}
