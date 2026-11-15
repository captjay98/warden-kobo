<?php

declare(strict_types=1);

use WardenKobo\Ui\NoLookScanner;

$pkg = dirname(__DIR__, 2);

it('finds no look value anywhere in packages/warden-kobo/resources', function () use ($pkg) {
    expect(NoLookScanner::scanDirectory($pkg . '/resources'))->toBe([]);
});

it('scanner reports each kind of look value', function (string $snippet) {
    expect(NoLookScanner::violations($snippet))->not->toBe([]);
})->with([
    'hex6' => ['a{color:#ff00aa}'],
    'hex3' => ['a{color: #f0a}'],
    'rgb' => ['a{color:rgb(1,2,3)}'],
    'rgba' => ['a{color:rgba(1,2,3,.5)}'],
    'hsl' => ['a{color:hsl(10 20% 30%)}'],
    'named' => ['a{background: red}'],
    'named attr' => ['<svg fill="blue">'],
    'font literal' => ['a{font-family: Arial, sans-serif}'],
    'font-face' => ['@font-face{src:url(x)}'],
]);

it('scanner accepts token-only styling and plain prose', function (string $snippet) {
    expect(NoLookScanner::violations($snippet))->toBe([]);
})->with([
    'var' => ['a{color:var(--wk-ink);background:var(--wk-surface);font-family:var(--wk-font-body)}'],
    'anchor' => ['<a href="#main">Skip to the red button</a>'],
    'entity' => ['<p>&#8358;5,000</p>'],
]);

it('proves red: a view fixture with a hex colour is caught', function () use ($pkg) {
    $bad = (string) file_get_contents($pkg . '/tests/Fixtures/ui/bad-view.blade.php.txt');
    expect(NoLookScanner::violations($bad))->not->toBe([]);
});
