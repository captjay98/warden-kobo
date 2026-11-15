@props(['code', 'kind', 'label'])
@php
    if (! preg_match('/^\d{4}$/', (string) $code) || ! in_array($kind, ['release', 'reject'], true)) {
        throw new \InvalidArgumentException('A code card needs a four-digit code and a kind of release or reject.');
    }
    $spoken = $label.': '.implode(', ', str_split((string) $code));
@endphp
<div {{ $attributes->class(['wk-code-card', "wk-code-card--{$kind}"]) }} role="group" aria-label="{{ $spoken }}">
    <p class="wk-code-card__label">
        <x-wk::icon :name="$kind === 'release' ? 'check' : 'x'" />
        <span>{{ $label }}</span>
    </p>
    <p class="wk-code-card__digits wk-mono">
        @foreach (str_split((string) $code) as $digit)
            <span class="wk-code-card__cell" aria-hidden="true">{{ $digit }}</span>
        @endforeach
    </p>
    {{ $slot }}
</div>
