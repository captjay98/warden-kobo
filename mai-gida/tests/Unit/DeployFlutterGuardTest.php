<?php

declare(strict_types=1);

// Deploy blocker (e): bin/deploy syncs public/app to S3 with --delete and never builds Flutter, so a missing or
// stale build must stop the deploy with a clear message. `bin/deploy --app mai-gida --check-flutter` runs only that guard.

function dgTree(): string
{
    $root = sys_get_temp_dir().'/wk-deploy-guard-'.bin2hex(random_bytes(4));
    foreach (['bin', 'mai-gida/mobile/lib', 'mai-gida/mobile/web', 'mai-gida/public/app'] as $dir) {
        mkdir($root.'/'.$dir, 0777, true);
    }
    copy(dirname(__DIR__, 3).'/bin/deploy', $root.'/bin/deploy');
    file_put_contents($root.'/mai-gida/mobile/pubspec.yaml', 'name: x');
    file_put_contents($root.'/mai-gida/mobile/pubspec.lock', '');
    file_put_contents($root.'/mai-gida/mobile/lib/main.dart', 'void main() {}');
    file_put_contents($root.'/mai-gida/mobile/web/index.html', '<html>');

    return $root;
}

function dgBuilt(string $root, int $at): void
{
    file_put_contents($root.'/mai-gida/public/app/index.html', '<base href="/app/">');
    file_put_contents($root.'/mai-gida/public/app/main.dart.js', '//');
    foreach (['index.html', 'main.dart.js'] as $f) {
        touch($root.'/mai-gida/public/app/'.$f, $at);
    }
}

/** @return array{0: int, 1: string} */
function dgGuard(string $root, string $app = 'mai-gida'): array
{
    $proc = proc_open([PHP_BINARY, $root.'/bin/deploy', '--app', $app, '--check-flutter'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root);
    $out = (string) stream_get_contents($pipes[1]).(string) stream_get_contents($pipes[2]);

    return [proc_close($proc), $out];
}

function dgClean(string $root): void
{
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $f) {
        $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
    }
    rmdir($root);
}

test('the guard fails with a clear message when public/app/index.html is missing', function (): void {
    $root = dgTree();
    [$code, $out] = dgGuard($root);
    dgClean($root);

    expect($code)->toBe(1)->and($out)->toContain('public/app/index.html is missing')->toContain('bin/build-flutter-web');
});

test('the guard fails when a mobile source is newer than the build', function (): void {
    $root = dgTree();
    foreach (['mobile/lib/main.dart', 'mobile/pubspec.yaml', 'mobile/pubspec.lock', 'mobile/web/index.html'] as $f) {
        touch($root.'/mai-gida/'.$f, time() - 3600);
    }
    dgBuilt($root, time() - 600);
    touch($root.'/mai-gida/mobile/lib/main.dart', time() - 10);
    [$code, $out] = dgGuard($root);
    dgClean($root);

    expect($code)->toBe(1)->and($out)->toContain('older than')->toContain('lib/main.dart')->toContain('bin/build-flutter-web');
});

test('the guard fails when the build has no main.dart.js', function (): void {
    $root = dgTree();
    dgBuilt($root, time());
    unlink($root.'/mai-gida/public/app/main.dart.js');
    [$code, $out] = dgGuard($root);
    dgClean($root);

    expect($code)->toBe(1)->and($out)->toContain('main.dart.js');
});

test('the guard passes for a build newer than every mobile source', function (): void {
    $root = dgTree();
    foreach (['mobile/lib/main.dart', 'mobile/pubspec.yaml', 'mobile/pubspec.lock', 'mobile/web/index.html'] as $f) {
        touch($root.'/mai-gida/'.$f, time() - 600);
    }
    dgBuilt($root, time() - 60);
    [$code, $out] = dgGuard($root);
    dgClean($root);

    expect($code)->toBe(0)->and($out)->toContain('Flutter build is current');
});

test('the guard ignores apps other than mai-gida', function (): void {
    $root = dgTree();
    [$code] = dgGuard($root, 'waybill-safe');
    dgClean($root);

    expect($code)->toBe(0);
});
