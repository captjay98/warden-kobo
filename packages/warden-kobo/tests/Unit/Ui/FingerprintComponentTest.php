<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;
use Illuminate\View\ViewException;
use WardenKobo\Tests\TestCase;
use WardenKobo\Warden\Canonical;

uses(TestCase::class);

const WK_HASH = 'abcd1234' . '000000000000000000000000000000000000000000000000' . 'ef567890';

it('shortens a hash to its first and last eight characters in groups of four', function () {
    expect(Canonical::shortHash(WK_HASH))->toBe('abcd 1234...ef56 7890');
});

it('shortens a real canonical hash', function () {
    $hash = Canonical::hash(['amount_minor' => 15_500_000]);

    expect(Canonical::shortHash($hash))->toBe(
        implode(' ', str_split(substr($hash, 0, 8), 4)) . '...' . implode(' ', str_split(substr($hash, -8), 4)),
    );
});

it('refuses anything that is not 64 lowercase hex characters', function (string $bad) {
    expect(fn () => Canonical::shortHash($bad))->toThrow(InvalidArgumentException::class);
})->with([
    'empty' => [''],
    'short' => ['abcd1234'],
    'long' => [WK_HASH . '0'],
    'non hex' => [str_repeat('g', 64)],
    'uppercase' => [strtoupper(WK_HASH)],
    'trailing newline' => [WK_HASH . "\n"],
]);

it('renders the fingerprint with a visible label, the short hash and a spelled-out reader label', function () {
    $html = Blade::render('<x-wk::fingerprint :hash="$hash" />', ['hash' => WK_HASH]);

    expect($html)->toContain('Deal fingerprint')
        ->and($html)->toContain('abcd 1234...ef56 7890')
        ->and($html)->toContain('Deal fingerprint: a b c d 1 2 3 4 ... e f 5 6 7 8 9 0');
});

it('hides the visual hash from screen readers so it is not read twice', function () {
    $html = Blade::render('<x-wk::fingerprint :hash="$hash" />', ['hash' => WK_HASH]);

    expect($html)->toMatch('/aria-hidden="true"[^>]*>\s*abcd 1234\.\.\.ef56 7890/');
});

it('fails loudly for an invalid hash instead of printing a wrong fingerprint', function () {
    expect(fn () => Blade::render('<x-wk::fingerprint hash="nope" />'))->toThrow(ViewException::class, 'A hash must be 64 lowercase hex characters.');
});

it('equals the characters of the hash printed by warden-inspector', function () {
    $hash = Canonical::hash(['amount_minor' => 15_500_000, 'item' => 'sample']);
    $inspector = Blade::render('<x-wk::warden-inspector :inspection="$i" />', ['i' => ['payload_hash' => $hash, 'approved_hash' => $hash, 'checks' => []]]);
    $fingerprint = Blade::render('<x-wk::fingerprint :hash="$hash" />', ['hash' => $hash]);

    // The inspector prints the full 64 characters once; the fingerprint is the first and last eight of exactly that string.
    expect($inspector)->toContain($hash);
    [$head, $tail] = explode('...', Canonical::shortHash($hash));
    expect(str_replace(' ', '', $head))->toBe(substr($hash, 0, 8))
        ->and(str_replace(' ', '', $tail))->toBe(substr($hash, -8))
        ->and($fingerprint)->toContain($head.'...'.$tail);
});
