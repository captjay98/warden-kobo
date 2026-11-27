<?php

declare(strict_types=1);

use App\Console\Commands\CloseExpiredTransfers;
use App\Console\Commands\SendRenewalReminders;
use App\Console\Commands\SendWindowReminders;
use Illuminate\Support\Facades\Schedule;

// MaiGida artisan console commands.
Schedule::command(SendRenewalReminders::class)->dailyAt('08:00');
Schedule::command(CloseExpiredTransfers::class)->hourly();
Schedule::command(SendWindowReminders::class)->everyFifteenMinutes();
