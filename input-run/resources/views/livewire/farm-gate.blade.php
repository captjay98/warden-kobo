@php
    $from = $parks[$draft->payload['locations']['origin']] ?? null;
    $naira = fn (int $kobo): string => \WardenKobo\Money\NairaFormatter::forRole($kobo);
@endphp
<div class="ir-page">
    <div class="ir-page__main ir-primary">
    <h1>Your load is here</h1>
    <div class="ir-banner">
        <p><b>Count the bags first</b></p>
        <p>Count them with the driver watching. Only then give a code.</p>
    </div>

    {{-- A reading aid only: it never sends anything. The right code is still the farmer's choice. --}}
    <div class="ir-card" x-data="{ ordered: {{ $ordered }}, counted: {{ $ordered }} }">
        <p class="ir-label">Bags counted</p>
        <div class="ir-count">
            <button type="button" class="ir-keypad-btn" aria-label="One fewer bag" x-on:click="counted = Math.max(0, counted - 1)">&minus;</button>
            <output class="wk-mono ir-count__n" x-text="counted" aria-live="polite">{{ $ordered }}</output>
            <button type="button" class="ir-keypad-btn" aria-label="One more bag" x-on:click="counted = counted + 1">+</button>
        </div>
        <p x-show="counted === ordered" class="ir-verdict"><x-wk::icon name="check" /> The count matches the {{ $ordered }} ordered: give the release code.</p>
        <p x-show="counted !== ordered" x-cloak class="ir-verdict"><x-wk::icon name="x" /> The count does not match the {{ $ordered }} ordered: give the reject code.</p>
    </div>

    {{-- Codes arrive once in the codes-revealed event and live only in this browser tab's memory. --}}
    <div class="ir-stack" x-data="{ codes: null }" x-on:codes-revealed.window="if ($event.detail.dealId === {{ $deal->id }}) codes = $event.detail">
        <div class="wk-code-card wk-code-card--release" role="group" x-bind:aria-label="codes ? 'Release code: ' + codes.release.split('').join(', ') : 'Release code'">
            <p class="wk-code-card__label"><x-wk::icon name="check" /><span>Release code</span></p>
            <p class="ir-muted">The count is right</p>
            <p class="wk-code-card__digits" aria-hidden="true"><span class="wk-code-card__cell" x-text="codes ? codes.release : '····'">····</span></p>
            <p>The feed mill is paid <span class="wk-mono">{{ $naira($releaseSeller) }}</span> and the driver <span class="wk-mono">{{ $naira($releaseCarrier) }}</span>.</p>
        </div>
        <div class="wk-code-card wk-code-card--reject" role="group" x-bind:aria-label="codes ? 'Reject code: ' + codes.reject.split('').join(', ') : 'Reject code'">
            <p class="wk-code-card__label"><x-wk::icon name="x" /><span>Reject code</span></p>
            <p class="ir-muted">Short, wrong or spoiled</p>
            <p class="wk-code-card__digits" aria-hidden="true"><span class="wk-code-card__cell" x-text="codes ? codes.reject : '····'">····</span></p>
            <p>The driver takes it back to {{ $from['short'] ?? 'the depot' }}. @foreach ($rejectBuyer as $s){{ $s->text }}.@endforeach</p>
        </div>
    </div>

    @if ($deal->deadlineAt !== null)
        <p class="ir-card">If you do nothing, the feed mill is paid in <x-wk::countdown :until="$deal->deadlineAt" :now="$now" /></p>
    @endif
    <livewire:wk-code-reveal :deal-id="$deal->id" />
    @if ($disputed !== null)
        <p class="ir-card" aria-live="polite"><x-wk::status-chip kind="waiting" label="Dispute open" /> {{ $disputed }}</p>
    @else
        <button type="button" class="ir-button ir-button--secondary" wire:click="dispute">Something's wrong: open a dispute</button>
    @endif
    </div>
    <div class="ir-page__side">
        @include('partials.order-summary', ['draft' => $draft])
    </div>
</div>
