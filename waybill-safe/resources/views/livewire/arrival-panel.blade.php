@php
    $from = $parks[$draft->payload['locations']['origin']] ?? null;
    $to = $parks[$draft->payload['locations']['destination']] ?? null;
@endphp
<div class="wb-split">
    <div class="wb-split__main">
    @if ($logged)
        <p class="wb-card" aria-live="polite"><x-wk::status-chip kind="done" label="Arrival logged" /> The buyer has been sent a message.</p>
    @elseif (($status['state'] ?? '') === 'dispatched')
        <button type="button" class="wb-button" wire:click="logArrival">Log arrival at {{ $to['short'] ?? 'the park' }}</button>
    @endif
    @if ($error !== null) <p class="wb-error" role="alert">{{ $error }}</p> @endif
    </div>
    <div class="wb-split__side wb-split__side--lead">
    <section class="wb-ticket" aria-label="Job card">
        <div class="wb-ticket__head">
            <span class="wb-ticket__title">{{ \App\Support\RoleLabel::for('carrier') }}'s copy</span>
            <span class="wb-ticket__serial">WS-{{ $draft->ref }}</span>
        </div>
        <div class="wb-ticket__body">
            <p class="wb-ticket__route">{{ $from['short'] ?? '' }} <span aria-hidden="true">&rarr;</span><span class="sr-only">to</span> {{ $to['short'] ?? '' }}</p>
            <p class="wb-muted">Pick up at {{ $from['name'] ?? '' }}, drop at {{ $to['name'] ?? '' }}</p>
            <p class="wb-money"><span>Your fee</span><span class="wk-mono">{{ \WardenKobo\Money\NairaFormatter::forRole($fee) }}</span></p>
            <p><x-wk::status-chip kind="done" label="Fee locked" /></p>
        </div>
    </section>
    </div>
</div>
