<?php

declare(strict_types=1);

namespace WardenKobo\Heist\Moves;

use WardenKobo\Demo\BreakIt;
use WardenKobo\Heist\Move;
use WardenKobo\Heist\Rig;

final class DuplicateWebhook implements Move
{
    public function key(): string
    {
        return 'duplicate_webhook';
    }

    public function run(Rig $rig, array $input): array
    {
        $r = app(BreakIt::class)->duplicateWebhook($rig);
        $refused = ($r['warden']['deliveries'][1] ?? '') === 'duplicate, ignored' && $r['warden']['ledger_entries_after'] === $r['warden']['ledger_entries_before'];

        return ['reply' => $refused ? __('wk::heist.reply.duplicate_refused') : __('wk::heist.reply.duplicate_not_refused'), 'naive_took_minor' => (int) $r['naive']['buyer_wallet_minor'], 'naive_minor' => (int) $r['naive']['buyer_wallet_minor'], 'detail' => $r];
    }
}
