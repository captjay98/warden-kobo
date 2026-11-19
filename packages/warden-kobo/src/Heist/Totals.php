<?php

declare(strict_types=1);

namespace WardenKobo\Heist;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** The one aggregate row across all judges (HEIST-R5): attempts tried and kobo stolen. Increase only; no workspace data. */
final class Totals
{
    public static function add(int $tried, int $stolenMinor): void
    {
        if ($tried < 0 || $stolenMinor < 0) {
            throw new InvalidArgumentException('The heist totals only increase.');
        }

        DB::update('UPDATE wk_heist_totals SET tried = tried + ?, stolen_minor = stolen_minor + ? WHERE id = 1', [$tried, $stolenMinor]);
    }

    /** @return array{tried: int, stolen_minor: int} */
    public static function read(): array
    {
        $row = DB::table('wk_heist_totals')->where('id', 1)->first(['tried', 'stolen_minor']);

        return ['tried' => (int) ($row->tried ?? 0), 'stolen_minor' => (int) ($row->stolen_minor ?? 0)];
    }
}
