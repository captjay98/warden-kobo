@php
    $from = $parks[$draft->payload['locations']['origin']] ?? null;
    $naira = fn (int $kobo): string => \WardenKobo\Money\NairaFormatter::forRole($kobo);
@endphp
<div class="ir-stack">
    <h1>Your load is here</h1>
    <div class="ir-banner">
        <p><b>Open the carton first</b></p>
        <p>Check it with the driver watching. Only then give a code.</p>
    </div>

    {{-- Codes arrive once in the codes-revealed event and live only in this browser tab's memory. --}}
    <div class="ir-stack" x-data="{ codes: null }" x-on:codes-revealed.window="if ($event.detail.dealId === {{ $deal->id }}) codes = $event.detail">
        <div class="wk-code-card wk-code-card--release" role="group" x-bind:aria-label="codes ? 'Release code: ' + codes.release.split('').join(', ') : 'Release code'">
            <p class="wk-code-card__label"><x-wk::icon name="check" /><span>Release code</span></p>
            <p class="ir-muted">It's right</p>
            <p class="wk-code-card__digits" aria-hidden="true"><span class="wk-code-card__cell" x-text="codes ? codes.release : '····'">····</span></p>
            <p>The feed mill is paid <span class="wk-mono">{{ $naira($releaseSeller) }}</span> and the driver <span class="wk-mono">{{ $naira($releaseCarrier) }}</span>.</p>
        </div>
        <div class="wk-code-card wk-code-card--reject" role="group" x-bind:aria-label="codes ? 'Reject code: ' + codes.reject.split('').join(', ') : 'Reject code'">
            <p class="wk-code-card__label"><x-wk::icon name="x" /><span>Reject code</span></p>
            <p class="ir-muted">Wrong, broken or empty</p>
            <p class="wk-code-card__digits" aria-hidden="true"><span class="wk-code-card__cell" x-text="codes ? codes.reject : '····'">····</span></p>
            <p>The driver takes it back to {{ $from['short'] ?? 'the origin' }} Depot. @foreach ($rejectBuyer as $s){{ $s->text }}.@endforeach</p>
        </div>
    </div>

    @if ($deal->deadlineAt !== null)
        <p class="ir-card">If you do nothing, the feed mill is paid in <x-wk::countdown :until="$deal->deadlineAt" :now="$now" /></p>
    @endif
    <livewire:wk-code-reveal :deal-id="$deal->id" />
    <p class="ir-muted">Codes are shown once. Lost them? Get new codes; the old ones stop working.</p>
    @if ($disputed !== null)
        <p class="ir-card" aria-live="polite"><x-wk::status-chip kind="waiting" label="Dispute open" /> {{ $disputed }}</p>
    @else
        <button type="button" class="ir-button ir-button--secondary" wire:click="dispute">Something's wrong: open a dispute</button>
    @endif
</div>
