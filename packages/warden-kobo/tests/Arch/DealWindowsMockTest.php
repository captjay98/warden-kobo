<?php

declare(strict_types=1);

// deal-deadlines D0.1 (DL-R7.5): the windows are drawn in both mocks before they are built, tokens only.

$root = dirname(__DIR__, 4);
$blocks = static function (string $app) use ($root): array {
    $html = (string) file_get_contents("{$root}/docs/ui/mocks/{$app}.html");
    preg_match_all('/<!-- DW:([A-Z0-9]+) -->(.*?)<!-- \/DW:\1 -->/s', $html, $m, PREG_SET_ORDER);
    $out = [];
    foreach ($m as [, $id, $body]) {
        $out[$id] = $body;
    }

    return [$out, $html];
};

it('both mocks hold the windows blocks on V1, B1, B2, B3 and F2 with no literal colour, no font size below 12px and no target under 44px', function (string $app, array $ids) use ($blocks) {
    [$found, $html] = $blocks($app);
    expect(array_keys($found))->toBe($ids);
    preg_match('/\/\* DW:.*?(?=<\/style>)/s', $html, $css);
    $css = $css[0] ?? '';
    expect($css)->not->toBe('');

    foreach ($found as $id => $block) {
        $all = $block.$css;
        expect(preg_match('/#[0-9a-fA-F]{3,8}\b(?![-\w])/', $all))->toBe(0, "{$id}: hex colour")
            ->and(preg_match('/\b(rgb|rgba|hsl|hsla)\(/i', $all))->toBe(0, "{$id}: functional colour");
        preg_match_all('/font-size:\s*(\d+(?:\.\d+)?)px/', $all, $sizes);
        foreach ($sizes[1] as $px) {
            expect((float) $px)->toBeGreaterThanOrEqual(12.0);
        }
        preg_match_all('/<(?:button|summary)\b[^>]*\bclass="([^"]+)"/', $block, $tags);
        $classes = [];
        foreach ($tags[1] as $c) {
            $classes = array_merge($classes, explode(' ', $c));
        }
        foreach (array_unique($classes) as $class) {
            if (in_array($class, ['btn', 'primary', 'ghost'], true)) {
                continue;
            }
            expect(preg_match('/\.'.preg_quote($class, '/').'\s*\{[^}]*min-height:\s*44px/', $css))->toBe(1, "{$id}: .{$class} has no 44px min-height");
        }
    }
    expect(implode(' ', $found))->toContain('within');
})->with([['waybill-safe', ['V1', 'B1', 'B2', 'B3']], ['input-run', ['F2']]]);

it('screens.md lists the windows screens', function () use ($root) {
    $screens = (string) file_get_contents("{$root}/docs/ui/screens.md");
    expect($screens)->toContain('deal-deadlines')->toContain('Change the times')->toContain('Details');
});
