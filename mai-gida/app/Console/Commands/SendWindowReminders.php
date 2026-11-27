<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Handover\RentWindowService;
use Illuminate\Console\Command;

/** R-07: remind the landlord (flat ready) and the tenant (test the keys) at 50, 80 and 95% of the running window. */
final class SendWindowReminders extends Command
{
    protected $signature = 'maigida:window-reminders';

    protected $description = 'Send in-app reminders as a letting handover window runs down (simulated SMS)';

    public function handle(RentWindowService $windows): int
    {
        $this->info('Sent '.$windows->sendReminders().' reminder(s).');

        return self::SUCCESS;
    }
}
