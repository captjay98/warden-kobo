<div class="ir-page">
    <div class="ir-page__main ir-primary">
    <h1>Hand it to the driver</h1>
    @if ($sent)
        <section class="ir-card" aria-live="polite">
            <x-wk::status-chip kind="done" label="Sent" />
            <p>The load is on its way. The farmer has been told.</p>
        </section>
    @else
        <form class="ir-form" wire:submit="submit">
            <p class="ir-banner">{{ $label }}</p>
            <div class="ir-field">
                <x-wk::file-picker id="photo" model="photo" label="Photo of the delivery ticket (JPEG or PNG, up to 5 MB)" />
                @error('photo') <p class="ir-error" role="alert">{{ $message }}</p> @enderror
            </div>
            <label class="ir-check">
                <input type="checkbox" wire:model="sealed">
                <span>The load is sealed</span>
            </label>
            @error('sealed') <p class="ir-error" role="alert">{{ $message }}</p> @enderror
            <div class="ir-field">
                <label for="phone">{{ \App\Support\RoleLabel::for('carrier') }}'s phone</label>
                <input id="phone" class="wk-mono" type="tel" inputmode="tel" autocomplete="off" wire:model="carrier_phone">
                @error('carrier_phone') <p class="ir-error" role="alert">{{ $message }}</p> @enderror
            </div>
            @if ($error !== null) <p class="ir-error" role="alert">{{ $error }}</p> @endif
            <button type="submit" class="ir-button">Record dispatch</button>
            <x-wk::waking-up target="submit" class="ir-muted" />
        </form>
    @endif
    </div>
    <div class="ir-page__side">
        @include('partials.order-summary', ['draft' => $draft])
    </div>
</div>
