<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Heist\Totals;
use WardenKobo\Tests\Support\Workers;

// HEIST-R5.1 to R5.3, design 6: one aggregate row, increase only, no workspace data.

uses(DatabaseMigrations::class);

it('one row only', function () {
    expect(DB::table('wk_heist_totals')->count())->toBe(1)
        ->and(Totals::read())->toBe(['tried' => 0, 'stolen_minor' => 0]);

    expect(fn () => DB::table('wk_heist_totals')->insert(['id' => 2, 'tried' => 0, 'stolen_minor' => 0]))->toThrow(QueryException::class);
    expect(fn () => DB::table('wk_heist_totals')->insert(['id' => 1, 'tried' => 0, 'stolen_minor' => 0]))->toThrow(QueryException::class);
});

it('add is atomic under 8 parallel processes', function () {
    $out = Workers::race(array_fill(0, 8, ['action' => 'totals_add', 'tried' => 1, 'stolen_minor' => 125, 'now' => '2026-11-15T12:00:00Z']));

    expect(collect($out)->pluck('ok')->all())->toBe(array_fill(0, 8, true))
        ->and(Totals::read())->toBe(['tried' => 8, 'stolen_minor' => 1000]);
});

it('a decrease or delete is refused', function () {
    Totals::add(3, 500);

    foreach (['UPDATE wk_heist_totals SET tried = tried - 1', 'UPDATE wk_heist_totals SET stolen_minor = stolen_minor - 1', 'DELETE FROM wk_heist_totals', 'TRUNCATE wk_heist_totals'] as $sql) {
        expect(fn () => DB::unprepared($sql))->toThrow(QueryException::class);
    }
    expect(fn () => Totals::add(-1, 0))->toThrow(InvalidArgumentException::class)
        ->and(fn () => Totals::add(0, -1))->toThrow(InvalidArgumentException::class)
        ->and(Totals::read())->toBe(['tried' => 3, 'stolen_minor' => 500]);
});

it('the row holds no workspace column', function () {
    $columns = DB::table('information_schema.columns')->where('table_name', 'wk_heist_totals')->pluck('column_name')->sort()->values()->all();

    expect($columns)->toBe(['id', 'stolen_minor', 'tried']);
});
