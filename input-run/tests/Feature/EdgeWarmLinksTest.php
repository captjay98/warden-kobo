<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;

// EDGE-R3.2, design 3: the sign-up and sandbox links tell warm.js where to warm on hover or touch; the page stays static.

it('sign-up and sandbox links carry data-warm', function () {
    $queries = 0;
    DB::listen(function () use (&$queries) {
        $queries++;
    });
    $html = (string) $this->get('/')->assertOk()->getContent();

    preg_match_all('/<a\b[^>]*>/i', $html, $m);
    $targets = [route('warden-kobo.member.signup'), route('warden-kobo.judge.signup')];
    $found = 0;
    foreach ($m[0] as $tag) {
        foreach ($targets as $href) {
            if (str_contains($tag, 'href="'.$href.'"')) {
                $found++;
                expect($tag)->toContain('data-warm');
            }
        }
    }

    expect($found)->toBeGreaterThanOrEqual(3)->and($queries)->toBe(0);
});
