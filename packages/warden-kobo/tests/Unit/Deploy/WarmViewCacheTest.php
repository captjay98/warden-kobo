<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;
use WardenKobo\View\WarmViewCache;

// Found by the first live deploy (10.6): Livewire renders a full page through Blade::render(string), which writes a view file
// into the compiled-views directory on every cold start, so that directory cannot be the read-only build output. The views are
// compiled at build time into bootstrap/cache/views; at boot they are copied once into the writable compiled path.

beforeEach(function () {
    $this->root = sys_get_temp_dir().'/wk-warm-'.bin2hex(random_bytes(4));
    $this->files = new Filesystem();
    $this->files->makeDirectory($this->root.'/from', 0755, true);
    $this->files->put($this->root.'/from/a.php', 'A');
    $this->files->put($this->root.'/from/b.php', 'B');
});
afterEach(fn () => $this->files->deleteDirectory($this->root));

it('copies the precompiled views into the writable path', function () {
    expect(WarmViewCache::apply($this->files, $this->root.'/from', $this->root.'/to'))->toBe(2)
        ->and(file_get_contents($this->root.'/to/a.php'))->toBe('A')
        ->and(file_get_contents($this->root.'/to/b.php'))->toBe('B');
});

it('keeps a file that is already there and copies only what is missing', function () {
    $this->files->makeDirectory($this->root.'/to', 0755, true);
    $this->files->put($this->root.'/to/a.php', 'newer');

    expect(WarmViewCache::apply($this->files, $this->root.'/from', $this->root.'/to'))->toBe(1)
        ->and(file_get_contents($this->root.'/to/a.php'))->toBe('newer')
        ->and(WarmViewCache::apply($this->files, $this->root.'/from', $this->root.'/to'))->toBe(0);
});

it('does nothing when no source is set, the source is missing, or source and target are the same', function () {
    expect(WarmViewCache::apply($this->files, '', $this->root.'/to'))->toBe(0)
        ->and(WarmViewCache::apply($this->files, $this->root.'/nope', $this->root.'/to'))->toBe(0)
        ->and(WarmViewCache::apply($this->files, $this->root.'/from', $this->root.'/from'))->toBe(0)
        ->and(is_dir($this->root.'/to'))->toBeFalse();
});
