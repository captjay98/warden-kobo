<div class="wb-split">
    <div class="wb-split__main">
    <h1>Hand it to the driver</h1>
    @if ($sent)
        <section class="wb-card" aria-live="polite">
            <x-wk::status-chip kind="done" label="Sent" />
            <p>The parcel is on its way. The buyer has been told.</p>
        </section>
    @else
        <form class="wb-form" wire:submit="submit">
            <div class="wb-field">
                <x-wk::file-picker id="photo" model="photo" label="Photo of the waybill ticket (JPEG or PNG, up to 5 MB)" />
                @error('photo') <p class="wb-error" role="alert">{{ $message }}</p> @enderror
            </div>
            <label class="wb-check">
                <input type="checkbox" wire:model="sealed">
                <span>The parcel is sealed</span>
            </label>
            @error('sealed') <p class="wb-error" role="alert">{{ $message }}</p> @enderror
            <div class="wb-field">
                <label for="phone">{{ \App\Support\RoleLabel::for('carrier') }}'s phone</label>
                <input id="phone" class="wk-mono" type="tel" inputmode="tel" autocomplete="off" wire:model="carrier_phone">
                @error('carrier_phone') <p class="wb-error" role="alert">{{ $message }}</p> @enderror
            </div>
            @if ($error !== null) <p class="wb-error" role="alert">{{ $error }}</p> @endif
            <button type="submit" class="wb-button" wire:loading.attr="disabled" wire:target="photo">Record dispatch</button>
            <p class="sr-only" role="status" aria-live="polite" wire:loading.class.remove="sr-only" wire:loading.class="wb-muted" wire:target="photo"><span wire:loading wire:target="photo">Uploading the photo. Record dispatch unlocks when it is done.</span></p>
            <x-wk::waking-up target="submit" class="wb-muted" />
        </form>
    @endif
    </div>
    @unless ($sent)
        <div class="wb-split__side wb-split__side--lead">
            <p class="wb-banner">{{ $label }}</p>
        </div>
    @endunless
</div>
