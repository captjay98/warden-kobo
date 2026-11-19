<?php

declare(strict_types=1);

namespace WardenKobo\Heist\Moves;

use WardenKobo\Demo\BreakIt;
use WardenKobo\Heist\Move;
use WardenKobo\Heist\Rig;

final class PriceChanged implements Move
{
    public function key(): string
    {
        return 'price_changed';
    }

    public function run(Rig $rig, array $input): array
    {
        $r = app(BreakIt::class)->priceChanged($rig);
        $paid = (int) $r['naive']['paid_wallet_minor'];

        return ['reply' => $r['warden']['refused_by'] === 'payload' ? 'The price no longer matches the approval. Paid nothing.' : 'The change was not refused.', 'naive_took_minor' => $paid, 'naive_minor' => $paid, 'detail' => $r];
    }
}
