<div class="wb-split">
    <div class="wb-split__main">
    <h1>{{ \App\Support\RoleLabel::for('origin') }}</h1>
    <section class="wb-card">
        <p class="wb-muted">Waybill <span class="wk-mono">WS-{{ $draft->ref }}</span></p>
        <p>A rejected parcel is coming back to {{ $park['name'] }}: {{ $draft->payload['item']['description'] }}.</p>
    </section>
    @if ($logged)
        <p class="wb-card" aria-live="polite"><x-wk::status-chip kind="done" label="Back at the park" /> {{ __('outcomes.windows.collection', ['duration' => \WardenKobo\Escrow\WindowWords::duration($windows->hours('collection'))]) }}</p>
    @else
        <button type="button" class="wb-button" wire:click="logReturn">The parcel is back at {{ $park['short'] }}</button>
    @endif
    @if ($error !== null) <p class="wb-error" role="alert">{{ $error }}</p> @endif
    </div>
</div>
