@props(['target' => null])
{{-- Cold start: reserved, hidden until the form has waited about 1.5 s (plain forms: warm.js; Livewire forms: wire:loading). Icon plus text, never colour alone. --}}
<p {{ $attributes->class(['wk-wake']) }} role="status" aria-live="polite" data-wk-wake-line @if ($target) wire:loading.delay.longest.class="wk-wake--on" wire:target="{{ $target }}" @endif>
    <x-wk::icon name="clock" />
    <span>{{ __('wk::accounts.waking') }}</span>
</p>
