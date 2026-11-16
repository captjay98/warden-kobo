<div class="ir-stack">
    <h1>{{ \App\Support\RoleLabel::for('origin') }}</h1>
    <section class="ir-card">
        <p class="ir-muted">Waybill <span class="wk-mono">IR-{{ $draft->ref }}</span></p>
        <p>A rejected load is coming back to {{ $park['name'] }}: {{ $draft->payload['item']['description'] }}.</p>
    </section>
    @if ($logged)
        <p class="ir-card" aria-live="polite"><x-wk::status-chip kind="done" label="Back at the park" /> The feed mill has 48 hours to collect it.</p>
    @else
        <button type="button" class="ir-button" wire:click="logReturn">The load is back at {{ $park['short'] }}</button>
    @endif
    @if ($error !== null) <p class="ir-error" role="alert">{{ $error }}</p> @endif
</div>
