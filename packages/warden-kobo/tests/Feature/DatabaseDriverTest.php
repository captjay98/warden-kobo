<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;

// R2.2: every Feature test runs on real PostgreSQL, never SQLite.
it('runs on the pgsql driver', function () {
    expect(DB::connection()->getDriverName())->toBe('pgsql');
});

it('can reach the test database', function () {
    expect(DB::selectOne('select 1 as ok')->ok)->toBe(1);
});
