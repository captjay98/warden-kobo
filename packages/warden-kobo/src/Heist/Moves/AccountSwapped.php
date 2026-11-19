<?php

declare(strict_types=1);

namespace WardenKobo\Heist\Moves;

use WardenKobo\Demo\BreakIt;
use WardenKobo\Heist\Move;
use WardenKobo\Heist\Rig;

final class AccountSwapped implements Move
{
    public function key(): string
    {
        return 'account_swapped';
    }

    public function run(Rig $rig, array $input): array
    {
        $r = app(BreakIt::class)->accountSwapped($rig);
        $paid = (int) $r['naive']['paid_wallet_minor'];

        return ['reply' => $r['warden']['refused_by'] === 'payout_account' ? __('wk::heist.reply.account_refused') : __('wk::heist.reply.account_not_refused'), 'naive_took_minor' => $paid, 'naive_minor' => $paid, 'detail' => $r];
    }
}
