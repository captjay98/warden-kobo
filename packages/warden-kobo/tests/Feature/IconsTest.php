<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;
use WardenKobo\Ui\EmojiLint;
use WardenKobo\Ui\IconLint;
use WardenKobo\Ui\SpriteBuilder;
use WardenKobo\Ui\StatusColourLint;

// 9A.8 (R19.7, R19.11, design 18.2, 18.8).

$lucide = dirname(__DIR__, 2).'/node_modules/lucide-static/icons';

it('builds a sprite with one symbol per requested icon from the Lucide source', function () use ($lucide) {
    $sprite = SpriteBuilder::build(['check', 'shield-check'], $lucide);

    expect($sprite)->toContain('id="i-check"')->toContain('id="i-shield-check"')->toContain('<symbol')
        ->and($sprite)->toContain('stroke-width="2"')->and($sprite)->not->toContain('class="lucide');
});

it('refuses an icon the source does not have', function () use ($lucide) {
    SpriteBuilder::build(['no-such-icon'], $lucide);
})->throws(InvalidArgumentException::class);

it('renders <x-wk::icon> as an aria-hidden use of the sprite', function () {
    $html = Blade::render('<x-wk::icon name="shield-check" />');

    expect($html)->toContain('aria-hidden="true"')->toContain('href="#i-shield-check"');
});

it('finds icon names used in views that the app sprite lacks', function () use ($lucide) {
    $dir = sys_get_temp_dir().'/wk-icons-'.bin2hex(random_bytes(4));
    mkdir($dir);
    file_put_contents($dir.'/a.blade.php', '<x-wk::icon name="check" /><x-wk::icon name="truck"/><x-wk::status-chip kind="blocked" />');
    $sprite = SpriteBuilder::build(['check'], $lucide);

    expect(IconLint::missing([$dir], $sprite))->toBe(['truck', 'shield-alert']);

    unlink($dir.'/a.blade.php');
    rmdir($dir);
});

it('the package views use only icons the status chip and components declare', function () use ($lucide) {
    $sprite = SpriteBuilder::build(SpriteBuilder::namesIn([dirname(__DIR__, 2).'/resources/views']), $lucide);

    expect(IconLint::missing([dirname(__DIR__, 2).'/resources/views'], $sprite))->toBe([]);
});

it('flags emoji code points but not naira, minus or ellipsis', function () {
    expect(EmojiLint::violations('Paid ✅ 🚚'))->not->toBe([])
        ->and(EmojiLint::violations('₦5,000 − ₦2,250 … done'))->toBe([]);
});

it('the package views and fixture language file hold no emoji', function () {
    expect(EmojiLint::scanDirectory(dirname(__DIR__, 2).'/resources'))->toBe([])
        ->and(EmojiLint::scanDirectory(dirname(__DIR__).'/Fixtures/lang'))->toBe([]);
});

it('status chip always renders an icon and a text label together', function (string $kind, string $label) {
    $html = Blade::render('<x-wk::status-chip kind="'.$kind.'" />');

    expect($html)->toContain('<svg')->toContain('aria-hidden="true"')->toContain($label);
})->with([['paid', 'Paid'], ['blocked', 'Blocked'], ['release', 'Release'], ['reject', 'Reject'], ['waiting', 'Waiting'], ['done', 'Done']]);

it('status chip refuses an unknown kind', function () {
    Blade::render('<x-wk::status-chip kind="sparkly" />');
})->throws(\Illuminate\View\ViewException::class, "Unknown status chip kind 'sparkly'");

it('flags a status colour token used without a chip, icon or label', function () {
    expect(StatusColourLint::violations('<span style="color: var(--wk-danger)">x</span>'))->not->toBe([])
        ->and(StatusColourLint::violations('<x-wk::status-chip kind="paid" /><i style="color:var(--wk-ok)"></i>'))->toBe([])
        ->and(StatusColourLint::violations('<p>no colour</p>'))->toBe([]);
});
