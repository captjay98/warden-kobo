<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Catalog\LiveSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** `inputrun:live`: creates the live workspace and its Sample Feed Mill Catalog (idempotent), and lists the supplier ids a mill grant needs. */
final class LiveSeed extends Command
{
    protected $signature = 'inputrun:live';

    protected $description = 'Create the live workspace and seed the Sample Feed Mill Catalog (idempotent)';

    public function handle(LiveSeeder $seeder): int
    {
        $ws = $seeder->seed();
        $this->info("Live workspace {$ws} is ready with the Sample Feed Mill Catalog.");
        foreach (DB::table('suppliers')->where('workspace_id', $ws)->orderBy('id')->get(['id', 'name']) as $s) {
            $this->line("  supplier:{$s->id}  {$s->name}   (tie a mill: php artisan warden:grant {phone} seller --scope=supplier:{$s->id})");
        }

        return self::SUCCESS;
    }
}
