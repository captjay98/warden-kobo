<?php

declare(strict_types=1);

namespace WardenKobo\Console;

use Illuminate\Console\Command;
use WardenKobo\Workspace\Workspace;

/** `warden:live`: creates the one live workspace of this database, on the real clock. Safe to run on every deploy. */
final class LiveCommand extends Command
{
    protected $signature = 'warden:live';

    protected $description = 'Create the live workspace if it does not exist (idempotent)';

    public function handle(): int
    {
        $this->info('Live workspace '.Workspace::live()->id.' is ready.');

        return self::SUCCESS;
    }
}
