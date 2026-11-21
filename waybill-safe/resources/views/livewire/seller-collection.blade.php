<div class="wb-split">
    <div class="wb-split__main">
    <h1>Your parcel came back</h1>
    <section class="wb-card">
        <p>{{ $draft->payload['item']['description'] }} is at {{ $park['name'] }}.</p>
        @foreach ($mine as $s) <p>{{ $s->text }}.</p> @endforeach
        <p class="wb-muted">The buyer gets <span class="wk-mono">{{ \WardenKobo\Money\NairaFormatter::forRole($buyer) }}</span> back.</p>
        @include('partials.return-fee-deal', ['payload' => $draft->payload])
    </section>
    @if ($done === 'Collected')
        <p class="wb-card" aria-live="polite"><x-wk::status-chip kind="done" label="Collected" /> The refund and the return fee have been paid.</p>
    @elseif ($done === 'Contested')
        <p class="wb-card" aria-live="polite"><x-wk::status-chip kind="waiting" label="Contested" /> A person will decide. The clocks are stopped.</p>
    @else
        <button type="button" class="wb-button" wire:click="confirm">I collected it, the parcel is fine</button>
        <button type="button" class="wb-button wb-button--secondary" wire:click="contest">Something is wrong: contest</button>
    @endif
    @if ($error !== null) <p class="wb-error" role="alert">{{ $error }}</p> @endif
    </div>
</div>
