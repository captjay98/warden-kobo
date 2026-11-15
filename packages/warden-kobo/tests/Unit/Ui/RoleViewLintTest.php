<?php

declare(strict_types=1);

use WardenKobo\Ui\RoleViewLint;

it('passes a role view that uses forRole', function () {
    expect(RoleViewLint::violations('<p>{{ NairaFormatter::forRole($deal->total) }}</p>'))->toBe([]);
});

it('flags forLedger in a role view', function () {
    expect(RoleViewLint::violations('<p>{{ NairaFormatter::forLedger($x) }}</p>'))->not->toBe([]);
});

it('flags a raw *_minor value', function () {
    expect(RoleViewLint::violations('<p>{{ $deal->total_minor }}</p>'))->not->toBe([])
        ->and(RoleViewLint::violations('<p>{!! $row->fee_minor !!}</p>'))->not->toBe([]);
});

it('scans a directory and reports the offending file', function () {
    $dir = sys_get_temp_dir() . '/wk-lint-' . bin2hex(random_bytes(4));
    mkdir($dir);
    file_put_contents($dir . '/a.blade.php', '{{ $x->fee_minor }}');
    file_put_contents($dir . '/b.blade.php', '{{ $x }}');
    $found = RoleViewLint::scanDirectory($dir);
    expect(array_keys($found))->toBe([$dir . '/a.blade.php']);
    unlink($dir . '/a.blade.php');
    unlink($dir . '/b.blade.php');
    rmdir($dir);
});

it('lints every role view of both apps once they exist', function () {
    $root = dirname(__DIR__, 5);
    foreach (['waybill-safe', 'input-run'] as $app) {
        expect(RoleViewLint::scanDirectory($root . '/' . $app . '/resources/views/roles'))->toBe([]);
    }
});
