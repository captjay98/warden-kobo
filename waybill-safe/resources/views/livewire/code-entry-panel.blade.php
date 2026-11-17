@php($fee = \WardenKobo\Money\NairaFormatter::forRole($fee))
<div class="wb-split">
    <div class="wb-split__main">
    @if ($outcome !== null)
        <section class="wb-card" aria-live="polite">
            <x-wk::status-chip :kind="$outcome === 'Released' ? 'release' : 'reject'" :label="$outcome" />
            <p>{{ $outcome === 'Released' ? 'The vendor is being paid. Hand over the parcel.' : 'Take the parcel back to the origin park.' }}</p>
        </section>
    @else
        <x-wk::waking-up target="submit" class="wb-muted" />
        <form class="wb-form" wire:submit="submit" x-data="{ digits: @entangle('code') }">
            <div class="wb-field">
                <label for="code">Buyer's code</label>
                <input id="code" class="wk-mono wb-code-input" type="text" inputmode="numeric" pattern="\d{4}" maxlength="4" autocomplete="off" wire:model="code">
            </div>
            <div class="wb-keypad" role="group" aria-label="Keypad">
                @foreach (['1','2','3','4','5','6','7','8','9'] as $k)
                    <button type="button" x-on:click="if (digits.length < 4) digits += '{{ $k }}'">{{ $k }}</button>
                @endforeach
                <button type="button" x-on:click="digits = digits.slice(0, -1)" aria-label="Delete last digit"><x-wk::icon name="x" /></button>
                <button type="button" x-on:click="if (digits.length < 4) digits += '0'">0</button>
                <button type="submit" aria-label="Enter code"><x-wk::icon name="check" /></button>
            </div>
            @error('code') <p class="wb-error" role="alert">{{ $message }}</p> @enderror
            @if ($notice !== null) <p class="wb-error" role="alert"><x-wk::status-chip kind="blocked" label="Not accepted" /> {{ $notice }}</p> @endif
            <p class="wb-muted">Five wrong codes lock entry for 15 minutes.</p>
            <p class="wb-muted">The buyer's codes are in the drawer bar.</p>
        </form>
    @endif
    </div>
    <div class="wb-split__side wb-split__side--lead">
    <section class="wb-ticket" aria-label="Driver's copy">
        <div class="wb-ticket__head">
            <span class="wb-ticket__title">{{ \App\Support\RoleLabel::for('carrier') }}'s copy</span>
            <span class="wb-ticket__serial">WS-{{ $draft->ref }}</span>
        </div>
        <div class="wb-ticket__body">
            <p class="wb-muted">Your fee</p>
            <p class="wb-amount">{{ $fee }}</p>
            <p>Enter the buyer's code: you're paid {{ $fee }} whichever code they give.</p>
        </div>
    </section>
    </div>
</div>
