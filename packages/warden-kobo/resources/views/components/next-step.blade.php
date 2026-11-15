@props(['step', 'now', 'namespace' => null])
@php($prefix = $namespace === null ? '' : $namespace.'::')
<section {{ $attributes->class(['wk-next-step']) }} aria-label="What happens next">
    @if ($step === null)
        <p class="wk-next-step__text">{{ __($prefix.'next.nothing') }}</p>
    @else
        <p class="wk-next-step__text">{{ __($prefix.$step->textKey, ['when' => $step->deadlineAt?->format('j M, H:i')]) }}</p>
        @if ($step->deadlineAt !== null)
            <p class="wk-next-step__left"><x-wk::countdown :until="$step->deadlineAt" :now="$now" /></p>
        @endif
    @endif
</section>
