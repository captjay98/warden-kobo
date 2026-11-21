<div class="ir-page">
    <div class="ir-page__main ir-primary">
    <h1>Your load came back</h1>
    <section class="ir-card">
        <p>{{ $draft->payload['item']['description'] }} is at {{ $park['name'] }}.</p>
        @foreach ($mine as $s) <p>{{ $s->text }}.</p> @endforeach
        <p class="ir-muted">The farmer gets <span class="wk-mono">{{ \WardenKobo\Money\NairaFormatter::forRole($buyer) }}</span> back.</p>
        @include('partials.return-fee-deal', ['payload' => $draft->payload])
    </section>
    @if ($done === 'Collected')
        <p class="ir-card" aria-live="polite"><x-wk::status-chip kind="done" label="Collected" /> The refund and the return fee have been paid.</p>
    @elseif ($done === 'Contested')
        <p class="ir-card" aria-live="polite"><x-wk::status-chip kind="waiting" label="Contested" /> A person will decide. The clocks are stopped.</p>
    @else
        <button type="button" class="ir-button" wire:click="confirm">I collected it, the load is fine</button>
        <button type="button" class="ir-button ir-button--secondary" wire:click="contest">Something is wrong: contest</button>
    @endif
    @if ($error !== null) <p class="ir-error" role="alert">{{ $error }}</p> @endif
    </div>
    <div class="ir-page__side">
        @include('partials.order-summary', ['draft' => $draft])
    </div>
</div>
