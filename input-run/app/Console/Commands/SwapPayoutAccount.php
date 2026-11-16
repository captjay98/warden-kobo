<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Escrow\PayoutAccounts;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Testing only: replaces the mill's payout account so the end-to-end tests can prove a swap after approval is blocked. */
final class SwapPayoutAccount extends Command
{
    protected $signature = 'wk:swap-payout {workspace : The workspace id}';

    protected $description = 'Testing only: swap the Kano Feed Mill payout account of a workspace.';

    public function handle(): int
    {
        if (! app()->environment('testing')) {
            $this->error('This command only runs when APP_ENV=testing.');

            return self::FAILURE;
        }
        $ws = (int) $this->argument('workspace');
        $ref = DB::table('suppliers')->where('workspace_id', $ws)->where('name', 'Kano Feed Mill')->value('party_ref');
        if ($ref === null) {
            $this->error('No such workspace.');

            return self::FAILURE;
        }
        $fingerprint = PayoutAccounts::store($ws, (string) $ref, 'Test Bank', '9999999999');
        $this->info("Swapped; new fingerprint {$fingerprint}");

        return self::SUCCESS;
    }
}
