@props(['step', 'now', 'namespace' => null])
@php
    $prefix = $namespace === null ? '' : $namespace.'::';
    // With no deadline yet (for example before the simulated SMS is delivered) a sentence never ends on "before".
    // The app may give a "<key>_open" sentence; otherwise the deadline clause is dropped.
    $text = null;
    if ($step !== null) {
        $key = $prefix.$step->textKey;
        if ($step->deadlineAt !== null) {
            $text = __($key, ['when' => $step->deadlineAt->format('j M, H:i')]);
        } elseif (\Illuminate\Support\Facades\Lang::has($key.'_open')) {
            $text = __($key.'_open');
        } else {
            $text = trim((string) preg_replace('/,?\s*(before|until|by)\s+:when\b[^.]*/u', '', (string) __($key)));
        }
    }
@endphp
<section {{ $attributes->class(['wk-next-step']) }} aria-label="What happens next">
    @if ($step === null)
        <p class="wk-next-step__text">{{ __($prefix.'next.nothing') }}</p>
    @else
        <p class="wk-next-step__text">{{ $text }}</p>
        @if ($step->deadlineAt !== null)
            <p class="wk-next-step__left"><x-wk::countdown :until="$step->deadlineAt" :now="$now" /></p>
        @endif
    @endif
</section>
