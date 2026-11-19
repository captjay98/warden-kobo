<?php

declare(strict_types=1);

namespace WardenKobo\Heist\Moves;

use InvalidArgumentException;
use WardenKobo\Demo\BreakIt;
use WardenKobo\Heist\Move;
use WardenKobo\Heist\Rig;

/** The two parallel requests are fired by the browser; this move reads the result back from rows. */
final class DoubleRelease implements Move
{
    public function key(): string
    {
        return 'double_release';
    }

    public function run(Rig $rig, array $input): array
    {
        $race = $input['race'] ?? throw new InvalidArgumentException('Prepare the double release first.');
        $r = app(BreakIt::class)->raceReadback((int) $race['deal'], (int) $race['naive_buyer'], (int) $race['naive_seller'], (int) $race['total_minor']);
        $once = $r['warden']['state'] === 'completed_released' && $r['warden']['hold_remaining_minor'] === 0;

        return ['reply' => $once ? __('wk::heist.reply.release_won') : __('wk::heist.reply.release_unfinished'), 'naive_took_minor' => (int) $r['naive']['seller_wallet_minor'], 'naive_minor' => (int) $r['naive']['buyer_wallet_minor'], 'detail' => $r];
    }
}
