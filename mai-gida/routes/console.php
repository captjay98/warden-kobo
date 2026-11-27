<?php

declare(strict_types=1);

use App\Console\Commands\SendRenewalReminders;
use Illuminate\Support\Facades\Schedule;

// MaiGida artisan console commands.
Schedule::command(SendRenewalReminders::class)->dailyAt('08:00');
