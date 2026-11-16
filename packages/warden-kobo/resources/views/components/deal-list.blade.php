@props(['rows', 'now', 'empty' => null])
@if (count($rows) === 0)
    <div {{ $attributes->class(['wk-deal-list', 'wk-deal-list--empty']) }}>{{ $empty }}</div>
@else
    <ul {{ $attributes->class(['wk-deal-list']) }}>
        {{ $slot }}
    </ul>
@endif
