<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;

// 10.6d (R18.5): after a quiet spell the database takes up to about 20 s to wake. A slow action shows why, in words,
// through wire:loading, and only once the wait is noticeable.

it('renders a status line that wire:loading shows only for its own action', function () {
    $html = Blade::render('<x-wk::waking-up target="approve" class="note" />');

    expect($html)->toContain('wire:loading')->toContain('wire:target="approve"')->toContain('role="status"')
        ->toContain('Waking up')->toContain('up to 20 seconds')->toContain('class="note"');
});

it('waits before it appears, so a quick action never flashes it', function () {
    expect(Blade::render('<x-wk::waking-up target="send" />'))->toContain('wire:loading.delay.longest');
});
