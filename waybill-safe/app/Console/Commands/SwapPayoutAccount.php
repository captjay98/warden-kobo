<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Escrow\PayoutAccounts;
use Illuminate\Console\Command;

/** Testing only: replaces the vendor's payout account so the end-to-end tests can prove a swap after approval is blocked. */
final class SwapPayoutAccount extends Command
{
    protected $signature = 'wk:swap-payout {workspace : The workspace id}';

    protected $description = 'Testing only: swap the vendor payout account of a workspace.';

    public function handle(): int
    {
        if (! app()->environment('testing')) {
            $this->error('This command only runs when APP_ENV=testing.');

            return self::FAILURE;
        }
        $ws = (int) $this->argument('workspace');
        $fingerprint = PayoutAccounts::store($ws, "seller:ws{$ws}", 'Test Bank', '9999999999');
        $this->info("Swapped; new fingerprint {$fingerprint}");

        return self::SUCCESS;
    }
}
