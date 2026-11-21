@php
    $open = $deal->state === \WardenKobo\Escrow\DealState::Arrived;
    $from = $parks[$draft->payload['locations']['origin']] ?? null;
    $naira = fn (int $kobo): string => \WardenKobo\Money\NairaFormatter::forRole($kobo);
@endphp
<div class="wb-split">
    <div class="wb-split__main">
    @if (! $open)
    <h1>{{ __('outcomes.closed.title') }}</h1>
    <p class="wb-card" aria-live="polite">
        @if ($deal->state === \WardenKobo\Escrow\DealState::DisputedPendingResolution)
            <x-wk::status-chip kind="waiting" label="Dispute open" /> {{ __('outcomes.closed.disputed', ['resolver' => \App\Support\RoleLabel::inSentence('resolver')]) }}
        @else
            {{ __('outcomes.closed.other') }}
        @endif
    </p>
    @if ($disputed !== null)
        <p class="wb-muted" role="status">{{ $disputed }}</p>
    @endif
    @else
    <h1>Your parcel is here</h1>
    <div class="wb-banner">
        <p><b>Open the carton first</b></p>
        <p>Check it with the driver watching. Only then give a code.</p>
    </div>

    {{-- Codes arrive once in the codes-revealed event and live only in this browser tab's memory. --}}
    <div class="wb-codes" x-data="{ codes: null }" x-on:codes-revealed.window="if ($event.detail.dealId === {{ $deal->id }}) codes = $event.detail">
        <div class="wk-code-card wk-code-card--release" role="group" x-bind:aria-label="codes ? 'Release code: ' + codes.release.split('').join(', ') : 'Release code'">
            <p class="wk-code-card__label"><x-wk::icon name="check" /><span>Release code</span></p>
            <p class="wb-muted">It's right</p>
            <p class="wk-code-card__digits" aria-hidden="true"><span class="wk-code-card__cell" x-text="codes ? codes.release : '····'">····</span></p>
            <p>The vendor is paid <span class="wk-mono">{{ $naira($releaseSeller) }}</span> and the driver <span class="wk-mono">{{ $naira($releaseCarrier) }}</span>.</p>
        </div>
        <div class="wk-code-card wk-code-card--reject" role="group" x-bind:aria-label="codes ? 'Reject code: ' + codes.reject.split('').join(', ') : 'Reject code'">
            <p class="wk-code-card__label"><x-wk::icon name="x" /><span>Reject code</span></p>
            <p class="wb-muted">Wrong, broken or empty</p>
            <p class="wk-code-card__digits" aria-hidden="true"><span class="wk-code-card__cell" x-text="codes ? codes.reject : '····'">····</span></p>
            <p>The driver takes it back to {{ $from['short'] ?? 'the origin' }} Park. @foreach ($rejectBuyer as $s){{ $s->text }}.@endforeach</p>
        </div>
    </div>
    @endif

    </div>
    <div class="wb-split__side">
    @if ($open)
    @if ($deal->deadlineAt !== null)
        <p class="wb-card">If you do nothing, the vendor is paid in <x-wk::countdown :until="$deal->deadlineAt" :now="$now" /></p>
    @else
        <p class="wb-card">{{ __('outcomes.windows.pickup', ['duration' => \WardenKobo\Escrow\WindowWords::duration($windows->hours('pickup'))]) }}</p>
    @endif
    <livewire:wk-code-reveal :deal-id="$deal->id" />
    @if ($disputed !== null)
        <p class="wb-card" aria-live="polite"><x-wk::status-chip kind="waiting" label="Dispute open" /> {{ $disputed }}</p>
    @else
        <button type="button" class="wb-button wb-button--secondary" wire:click="dispute">Something's wrong: open a dispute</button>
    @endif
    @endif
    </div>
</div>
