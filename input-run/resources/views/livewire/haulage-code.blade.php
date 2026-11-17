@php($fee = \WardenKobo\Money\NairaFormatter::forRole($fee))
<div class="ir-page">
    <div class="ir-page__main ir-primary">
    <section class="ir-card" aria-label="Driver's copy">
        <div class="ir-money">
            <span class="ir-label">{{ \App\Support\RoleLabel::for('carrier') }}'s copy</span>
            <span class="wk-mono">IR-{{ $draft->ref }}</span>
        </div>
        <div class="ir-stack">
            <p class="ir-muted">Your fee</p>
            <p class="ir-amount wk-mono">{{ $fee }}</p>
            <p>Enter the farmer's code: you're paid {{ $fee }} whichever code they give.</p>
        </div>
    </section>

    @if ($outcome !== null)
        <section class="ir-card" aria-live="polite">
            <x-wk::status-chip :kind="$outcome === 'Released' ? 'release' : 'reject'" :label="$outcome" />
            <p>{{ $outcome === 'Released' ? 'The feed mill is being paid. Hand over the load.' : 'Take the load back to the depot.' }}</p>
        </section>
    @else
        <x-wk::waking-up target="submit" class="ir-muted" />
        <form class="ir-form" wire:submit="submit" x-data="{ digits: @entangle('code') }">
            <div class="ir-field">
                <label for="code">Farmer's code</label>
                <input id="code" class="wk-mono ir-code-input" type="text" inputmode="numeric" pattern="\d{4}" maxlength="4" autocomplete="off" wire:model="code">
            </div>
            <div class="ir-keypad" role="group" aria-label="Keypad">
                @foreach (['1','2','3','4','5','6','7','8','9'] as $k)
                    <button type="button" x-on:click="if (digits.length < 4) digits += '{{ $k }}'">{{ $k }}</button>
                @endforeach
                <button type="button" x-on:click="digits = digits.slice(0, -1)" aria-label="Delete last digit"><x-wk::icon name="x" /></button>
                <button type="button" x-on:click="if (digits.length < 4) digits += '0'">0</button>
                <button type="submit" aria-label="Enter code"><x-wk::icon name="check" /></button>
            </div>
            @error('code') <p class="ir-error" role="alert">{{ $message }}</p> @enderror
            @if ($notice !== null) <p class="ir-error" role="alert"><x-wk::status-chip kind="blocked" label="Not accepted" /> {{ $notice }}</p> @endif
            <p class="ir-muted">Five wrong codes lock entry for 15 minutes.</p>
            <p class="ir-muted">The farmer's codes are in the drawer bar.</p>
        </form>
    @endif
    </div>
    <div class="ir-page__side">
        @include('partials.order-summary', ['draft' => $draft])
    </div>
</div>
