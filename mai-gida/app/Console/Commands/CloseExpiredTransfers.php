<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Payments\VirtualAccountService;
use Illuminate\Console\Command;

/** R-06: close every virtual account whose 24 hours ran out; a part payment left in one becomes an underpaid refund task. */
final class CloseExpiredTransfers extends Command
{
    protected $signature = 'maigida:close-transfers';

    protected $description = 'Close expired virtual accounts and refund part payments left in them';

    public function handle(VirtualAccountService $accounts): int
    {
        $this->info('Closed '.$accounts->closeAllExpired().' account(s).');

        return self::SUCCESS;
    }
}
