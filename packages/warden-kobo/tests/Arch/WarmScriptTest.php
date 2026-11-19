<?php

declare(strict_types=1);

// EDGE-R3.1, R3.2, design 3, EP5: warm.js is a same-origin, fire-and-forget script, loaded async, with no inline code on guest pages.

const WARM_TAG = '<script src="/js/warm.js" async></script>';

function warmRoot(): string
{
    return dirname(__DIR__, 2);
}

/** @return list<string> the guest layouts of the package and of every sibling app that has them */
function warmGuestLayouts(): array
{
    $apps = glob(dirname(warmRoot(), 2).'/*/resources/views/layouts/{marketing,account,judge}.blade.php', GLOB_BRACE) ?: [];

    return array_merge([warmRoot().'/resources/views/judge/layout.blade.php'], $apps);
}

it('no absolute URL', function () {
    $js = (string) file_get_contents(warmRoot().'/resources/js/warm.js');

    expect($js)->not->toMatch('~https?:|//[a-z0-9.-]+\.[a-z]{2,}~i')->and($js)->toContain("'/health/warm'");
});

it('uses keepalive and credentials omit', function () {
    $js = (string) file_get_contents(warmRoot().'/resources/js/warm.js');

    expect($js)->toContain('keepalive: true')->and($js)->toContain("credentials: 'omit'")->and($js)->toContain('pointerenter')->and($js)->toContain('touchstart')
        ->and($js)->toContain('data-warm')->and($js)->toContain('60000');
});

it('layout loads it async from the app\'s own origin', function () {
    $layouts = warmGuestLayouts();

    expect(count($layouts))->toBeGreaterThanOrEqual(7);
    foreach ($layouts as $file) {
        expect(str_contains((string) file_get_contents($file), WARM_TAG))->toBeTrue();
    }
    // The same file is served from each app's own public/js (same origin, the assets bucket).
    $copies = glob(dirname(warmRoot(), 2).'/*/public/js/warm.js') ?: [];
    expect(count($copies))->toBeGreaterThanOrEqual(2);
    foreach ($copies as $copy) {
        expect(file_get_contents($copy))->toBe(file_get_contents(warmRoot().'/resources/js/warm.js'));
    }
});

it('no inline script on guest pages', function () {
    foreach (warmGuestLayouts() as $file) {
        $html = (string) file_get_contents($file);
        expect($html)->not->toMatch('/<script\b(?![^>]*\bsrc=)/i');
    }
});

it('CSP is unchanged', function () {
    $mw = (string) file_get_contents(warmRoot().'/src/Http/Middleware/FontSrcSelf.php');

    expect($mw)->toContain('"font-src \'self\'"');
    foreach (glob(warmRoot().'/src/Http/Middleware/*.php') ?: [] as $file) {
        expect((string) file_get_contents($file))->not->toMatch('/Content-Security-Policy.*script-src/s');
    }
});
