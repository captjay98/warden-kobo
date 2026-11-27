<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Renewal\RenewalReminderSender;
use Illuminate\Console\Command;

final class SendRenewalReminders extends Command
{
    protected $signature = 'maigida:renewal-reminders';

    protected $description = 'Send the Year-2 renewal reminders whose date has arrived into the tenant inbox (simulated SMS, never twice)';

    public function handle(RenewalReminderSender $sender): int
    {
        $this->line('renewal reminders sent '.$sender->sendDue());

        return self::SUCCESS;
    }
}
