<?php

declare(strict_types=1);

namespace App\Catalog;

use Illuminate\Support\Facades\DB;
use WardenKobo\Accounts\PayoutAccountStore;
use WardenKobo\Invites\CarrierLinks;
use WardenKobo\Parties\Grants;

/**
 * In the live workspace a feed mill is offered only when it has a mill member (a `seller` grant scoped to the supplier) with a
 * saved payout account and a default haulage driver who accepted the invite and has an account (design 20.1). A judge's sandbox
 * offers every supplier, as before.
 */
final class LiveOffers
{
    public static function scope(string $supplier): string
    {
        return "supplier:{$supplier}";
    }

    /** @return list<int>|null supplier ids that may be offered, or null when the workspace is not the live one (no filter) */
    public static function supplierIds(int $workspaceId): ?array
    {
        if (DB::table('workspaces')->where('id', $workspaceId)->value('kind') !== 'live') {
            return null;
        }
        $ids = [];
        foreach (DB::table('suppliers')->where('workspace_id', $workspaceId)->pluck('id') as $id) {
            if (self::team((int) $id, $workspaceId) !== null) {
                $ids[] = (int) $id;
            }
        }

        return $ids;
    }

    /** @return array{mill: int, driver: int}|null the mill member and the driver a supplier's orders would name */
    public static function team(int $supplierId, int $workspaceId): ?array
    {
        $mill = app(Grants::class)->holderOf('seller', self::scope((string) $supplierId), $workspaceId);
        if ($mill === null) {
            return null;
        }
        $driver = app(CarrierLinks::class)->defaultFor($mill);
        $accounts = app(PayoutAccountStore::class);
        if ($driver === null || ! $accounts->has($mill) || ! $accounts->has($driver)) {
            return null;
        }

        return ['mill' => $mill, 'driver' => $driver];
    }
}
