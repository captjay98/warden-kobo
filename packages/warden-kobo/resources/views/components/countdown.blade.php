@props(['until', 'now'])
@php($text = \WardenKobo\Ui\TimeLeft::format($now, $until))
<time {{ $attributes->class(['wk-countdown', 'wk-mono']) }} role="timer" datetime="{{ $until->toIso8601String() }}"
      x-data="{ t: @js($text) }"
      x-init="setInterval(() => { const m = Math.floor((Date.parse(@js($until->toIso8601String())) - Date.now()) / 60000); t = m <= 0 ? 'due now' : Math.floor(m / 60) + 'h ' + (m % 60) + 'm'; }, 60000)"
      x-text="t">{{ $text }}</time>
