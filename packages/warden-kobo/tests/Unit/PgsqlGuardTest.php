<?php

declare(strict_types=1);

// R2.2: the run must fail when the test driver is not pgsql.
// The guard is a standalone script so `composer test` can call it first.
function runGuard(?string $driver): array
{
    $env = ['PATH' => (string) getenv('PATH')];
    if ($driver !== null) {
        $env['DB_CONNECTION'] = $driver;
    }
    $command = [PHP_BINARY, dirname(__DIR__).'/pgsql-guard.php'];
    $pipes = [];
    $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $env);
    $output = stream_get_contents($pipes[1]).stream_get_contents($pipes[2]);
    $code = proc_close($process);

    return [$code, $output];
}

it('passes when the driver is pgsql', function () {
    [$code] = runGuard('pgsql');

    expect($code)->toBe(0);
});

it('fails the run when the driver is sqlite', function () {
    [$code, $output] = runGuard('sqlite');

    expect($code)->toBe(1)->and($output)->toContain('pgsql');
});

it('fails the run when the driver is mysql', function () {
    [$code] = runGuard('mysql');

    expect($code)->toBe(1);
});

it('falls back to .env.testing, which must say pgsql', function () {
    [$code] = runGuard(null);

    expect($code)->toBe(0);
});
