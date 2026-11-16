@props(['target'])
<p {{ $attributes }} role="status" wire:loading.delay.longest wire:target="{{ $target }}">Waking up the database after a quiet spell. This can take up to 20 seconds; please wait.</p>
