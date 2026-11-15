<?php

declare(strict_types=1);

namespace WardenKobo\Console;

use Illuminate\Console\Command;
use WardenKobo\Escrow\DeadlineSweeper;

final class SweepCommand extends Command
{
    protected $signature = 'warden:sweep';

    protected $description = 'Apply due deal deadlines, deliver simulated SMS and cancel expired drafts, per workspace clock';

    public function handle(DeadlineSweeper $sweeper): int
    {
        $done = $sweeper->sweep();
        $this->line("deals {$done['deals']}, drafts {$done['drafts']}, sms {$done['sms']}");

        return self::SUCCESS;
    }
}
