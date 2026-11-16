<?php

declare(strict_types=1);

namespace App\Catalog;

use Illuminate\Support\Facades\DB;
use WardenKobo\Workspace\Workspace;

/**
 * The live workspace's reference data: the "Sample Feed Mill Catalog" suppliers, items and delivery options (design 20, R28).
 * No payout accounts and no mill members are created here; the owner ties a mill account to a supplier with
 * `php artisan warden:grant {phone} seller --scope=supplier:{id}`. Safe to run on every deploy.
 */
final class LiveSeeder
{
    public function seed(): int
    {
        $ws = Workspace::live()->id;
        if (! DB::table('suppliers')->where('workspace_id', $ws)->exists()) {
            SampleSeeder::seedCatalog($ws, false);
        }

        return $ws;
    }
}
