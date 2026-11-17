@php
    $from = $parks[$draft->payload['locations']['origin']] ?? null;
    $to = $parks[$draft->payload['locations']['destination']] ?? null;
@endphp
<div class="ir-page">
    <div class="ir-page__main ir-primary">
    <section class="ir-card" aria-label="Job card">
        <div class="ir-money">
            <span class="ir-label">{{ \App\Support\RoleLabel::for('carrier') }}'s copy</span>
            <span class="wk-mono">IR-{{ $draft->ref }}</span>
        </div>
        <div class="ir-stack">
            <p class="ir-route">{{ $from['short'] ?? '' }} <span aria-hidden="true">&rarr;</span><span class="sr-only">to</span> {{ $to['short'] ?? '' }}</p>
            <p class="ir-muted">Pick up at {{ $from['name'] ?? '' }}, drop at {{ $to['name'] ?? '' }}</p>
            <p class="ir-money"><span>Your fee</span><span class="wk-mono">{{ \WardenKobo\Money\NairaFormatter::forRole($fee) }}</span></p>
            <p><x-wk::status-chip kind="done" label="Fee locked" /></p>
        </div>
    </section>
    @if ($logged)
        <p class="ir-card" aria-live="polite"><x-wk::status-chip kind="done" label="Arrival logged" /> The farmer has been sent a message.</p>
    @elseif (($status['state'] ?? '') === 'dispatched')
        <button type="button" class="ir-button" wire:click="logArrival">Log arrival at {{ $to['short'] ?? 'the farm gate' }}</button>
    @endif
    @if ($error !== null) <p class="ir-error" role="alert">{{ $error }}</p> @endif
    </div>
    <div class="ir-page__side">
        @include('partials.order-summary', ['draft' => $draft])
    </div>
</div>
