<?php

declare(strict_types=1);

// HEIST-R8.1 to R8.3: the heist screen H1 is drawn in both mocks before it is built, tokens only.

$root = dirname(__DIR__, 4);
$block = static function (string $app) use ($root): string {
    $html = (string) file_get_contents("{$root}/docs/ui/mocks/{$app}.html");

    return preg_match('/<!-- H1 -->(.*?)<!-- \/H1 -->/s', $html, $m) === 1 ? $m[1] : '';
};

it('both mocks hold an H1 block with no literal colour, no font size below 12px and no target under 44px', function (string $app) use ($block) {
    $h1 = $block($app);
    expect($h1)->not->toBe('', "{$app} has no H1 block");

    // no literal colour
    expect(preg_match('/#[0-9a-fA-F]{3,8}\b(?![-\w])/', preg_replace('/href="#[a-z]+"/', '', $h1)))->toBe(0, 'hex colour in H1')
        ->and(preg_match('/\b(rgb|rgba|hsl|hsla)\(/i', $h1))->toBe(0, 'functional colour in H1');

    // no font size below 12px
    preg_match_all('/font-size:\s*(\d+(?:\.\d+)?)px/', $h1, $sizes);
    foreach ($sizes[1] as $px) {
        expect((float) $px)->toBeGreaterThanOrEqual(12.0);
    }

    // every interactive element has a class, and that class has a 44px minimum height
    preg_match_all('/<(?:button|a|textarea|input)\b[^>]*\bclass="([^"]+)"/', $h1, $tags);
    expect($tags[1])->not->toBeEmpty();
    preg_match_all('/([^{}]+)\{([^{}]*)\}/', (string) preg_replace('/\/\*.*?\*\//s', '', $h1), $rules, PREG_SET_ORDER);
    foreach (array_unique(array_merge(...array_map(fn ($c) => explode(' ', $c), $tags[1]))) as $class) {
        $ok = false;
        foreach ($rules as [, $selector, $body]) {
            if (str_contains($selector, '.'.$class) && preg_match('/min-height:\s*(?:var\(--tap\)|(\d+)px)/', $body, $m) === 1 && (($m[1] ?? '') === '' || (int) $m[1] >= 44)) {
                $ok = true;
            }
        }
        if (in_array($class, ['primary', 'ghost'], true)) { // modifier classes of .btn
            continue;
        }
        expect($ok)->toBeTrue("class .{$class} has no min-height of 44px or var(--tap)");
    }
})->with(['waybill-safe', 'input-run']);

it('both H1 blocks carry the counter, the nine moves, the board, the payload box, the lock line and the fee path sentence', function (string $app, string $amount) use ($block) {
    $h1 = $block($app);

    expect($h1)->toContain("Stolen: ₦0 of {$amount}")->toContain('Naive wallet')->toContain('Warden + Kobo')
        ->toContain('Locked until')->toContain('<textarea')->toContain('Only a new draft that the buyer approves or declines can change the price.');
    foreach (['Duplicate webhook', 'Double release', 'Price changed', 'Account swapped', 'Hostile agent', 'Guess the code', 'Time travel', 'Edit the approved text', 'Add a fee at the door'] as $move) {
        expect($h1)->toContain($move);
    }
})->with([['waybill-safe', '₦155,000'], ['input-run', '₦187,000']]);

it('screens.md lists H1 and its C2 note', function () use ($root) {
    $screens = (string) file_get_contents("{$root}/docs/ui/screens.md");

    expect($screens)->toContain('H1 Heist')->toContain('C2 becomes the heist');
});
