<?php

declare(strict_types=1);

// deal-deadlines D5.1 (DL-R10.1 to R10.3): the landing says the vendor sets a delivery window the buyer agrees to, and types no
// transit time as a rule for every deal.

beforeEach(fn () => \Livewire\Livewire::flushState());

$landing = fn (): string => trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) test()->get('/')->assertOk()->getContent()), ENT_QUOTES | ENT_HTML5)) ?? '');

it('the landing says the vendor sets a delivery window the buyer agrees to before paying', function () use ($landing) {
    expect($landing())->toContain('The vendor sets a delivery window the buyer agrees to before paying.');
});

it('the landing states no transit time as a rule for every deal', function () use ($landing) {
    expect($landing())->not->toMatch('/\b(arrives?|delivered|delivery|transit)\b[^.]{0,40}\b\d+\s*(hours?|days?|h)\b/i')
        ->and($landing())->not->toMatch('/\b\d+\s*(hours?|days?)\b/i');
});

it('any window number on the landing equals a config default and is called a default', function () use ($landing) {
    preg_match_all('/(\d+)\s*(hours?|days?)/i', $landing(), $m, PREG_SET_ORDER);
    $defaults = array_merge(array_values((array) config('warden-kobo.deadlines')), array_values((array) config('parks.transit_hours')));
    foreach ($m as [$all, $n, $unit]) {
        $hours = str_starts_with(strtolower($unit), 'day') ? (int) $n * 24 : (int) $n;
        expect($defaults)->toContain($hours)->and($landing())->toMatch('/default[^.]*'.preg_quote($all, '/').'|'.preg_quote($all, '/').'[^.]*default/i');
    }
});
