<?php

declare(strict_types=1);

use WardenKobo\Tests\Support\DirectNowScanner;

$pkg = dirname(__DIR__, 2);

it('has no direct clock read under src/Escrow, src/Warden, src/Kobo', function () use ($pkg) {
    $violations = [];

    // Directories that do not exist yet are skipped; existing ones are always scanned.
    foreach (['Escrow', 'Warden', 'Kobo'] as $dir) {
        $violations = [...$violations, ...DirectNowScanner::scanDirectory($pkg . '/src/' . $dir)];
    }

    expect($violations)->toBe([]);
});

it('scanner flags every kind of direct clock read in the bad fixture', function () use ($pkg) {
    $bad = (string) file_get_contents($pkg . '/tests/Fixtures/clock/bad-now.php.txt');

    expect(DirectNowScanner::violations($bad))->toHaveCount(9);
});

it('scanner accepts Clock-based code, method named now/time, comments and strings', function () use ($pkg) {
    $good = (string) file_get_contents($pkg . '/tests/Fixtures/clock/good-clock.php.txt');

    expect(DirectNowScanner::violations($good))->toBe([]);
});

it('scanner tolerates a missing directory', function () use ($pkg) {
    expect(DirectNowScanner::scanDirectory($pkg . '/src/DoesNotExist'))->toBe([]);
});

it('scanner flags a violating file on disk', function () use ($pkg) {
    $dir = sys_get_temp_dir() . '/wk-now-' . bin2hex(random_bytes(4));
    mkdir($dir);
    file_put_contents($dir . '/Bad.php', "<?php\nfunction f() { return now(); }\n");

    try {
        $found = DirectNowScanner::scanDirectory($dir);
    } finally {
        unlink($dir . '/Bad.php');
        rmdir($dir);
    }

    expect($found)->toHaveCount(1)->and($found[0])->toContain('Bad.php:2');
});
