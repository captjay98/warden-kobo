<div class="ir-page">
    <div class="ir-page__main ir-primary">
    <h1>{{ \App\Support\RoleLabel::for('origin') }}</h1>
    <section class="ir-card">
        <p class="ir-muted">Order <span class="wk-mono">IR-{{ $draft->ref }}</span></p>
        <p>A rejected load is coming back to {{ $park['name'] }}: {{ $draft->payload['item']['description'] }}.</p>
    </section>
    @if ($logged)
        <p class="ir-card" aria-live="polite"><x-wk::status-chip kind="done" label="Back at the depot" /> {{ __('outcomes.windows.collection', ['duration' => \WardenKobo\Escrow\WindowWords::duration($windows->hours('collection'))]) }}</p>
    @else
        <button type="button" class="ir-button" wire:click="logReturn">The load is back at {{ $park['short'] }}</button>
    @endif
    @if ($error !== null) <p class="ir-error" role="alert">{{ $error }}</p> @endif
    </div>
    <div class="ir-page__side">
        @include('partials.order-summary', ['draft' => $draft])
    </div>
</div>
