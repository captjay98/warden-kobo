@php
    $from = $parks[$draft->payload['locations']['origin']] ?? null;
    $to = $parks[$draft->payload['locations']['destination']] ?? null;
@endphp
<div class="ir-stack">
    <section class="ir-ticket" aria-label="Job card">
        <div class="ir-ticket__head">
            <span class="ir-ticket__title">{{ \App\Support\RoleLabel::for('carrier') }}'s copy</span>
            <span class="ir-ticket__serial">IR-{{ $draft->ref }}</span>
        </div>
        <div class="ir-ticket__body">
            <p class="ir-ticket__route">{{ $from['short'] ?? '' }} <span aria-hidden="true">&rarr;</span><span class="sr-only">to</span> {{ $to['short'] ?? '' }}</p>
            <p class="ir-muted">Pick up at {{ $from['name'] ?? '' }}, drop at {{ $to['name'] ?? '' }}</p>
            <p class="ir-money"><span>Your fee</span><span class="wk-mono">{{ \WardenKobo\Money\NairaFormatter::forRole($fee) }}</span></p>
            <p><x-wk::status-chip kind="done" label="Fee locked" /></p>
        </div>
    </section>
    @if ($logged)
        <p class="ir-card" aria-live="polite"><x-wk::status-chip kind="done" label="Arrival logged" /> The farmer has been sent a message.</p>
    @elseif (($status['state'] ?? '') === 'dispatched')
        <button type="button" class="ir-button" wire:click="logArrival">Log arrival at {{ $to['short'] ?? 'the park' }}</button>
    @endif
    @if ($error !== null) <p class="ir-error" role="alert">{{ $error }}</p> @endif
</div>
