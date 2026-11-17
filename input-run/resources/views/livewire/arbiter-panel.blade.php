<div class="ir-page">
    <div class="ir-page__main ir-primary">
    <h1>{{ \App\Support\RoleLabel::for('resolver') }}</h1>
    <p class="ir-muted">Order <span class="wk-mono">IR-{{ $draft->ref }}</span>: {{ $draft->payload['item']['description'] }}</p>

    @if ($blocked !== null)
        <section class="ir-card ir-card--stop">
            <x-wk::status-chip kind="blocked" label="Payment blocked" />
            <p>Warden stopped a payment: the {{ str_replace('_', ' ', $blocked['check'] ?? 'check') }} check failed. Nothing was paid; <span class="wk-mono">{{ $naira((int) ($blocked['frozen_minor'] ?? 0)) }}</span> was frozen.</p>
        </section>
    @endif

    @if ($done !== null)
        <p class="ir-card" aria-live="polite"><x-wk::status-chip kind="done" label="Resolved" /> The split has been paid out and the hold is closed.</p>
    @elseif ($state !== 'disputed_pending_resolution')
        <p class="ir-card">This deal is not waiting for a decision.</p>
    @else
        <p class="ir-amount">{{ $naira($remaining) }} held</p>
        <form class="ir-form" wire:submit="resolve">
            @foreach (['buyer' => 'buyer', 'seller' => 'seller', 'carrier' => 'carrier', 'platform' => null] as $party => $role)
                <div class="ir-field">
                    <label for="r-{{ $party }}">{{ $role === null ? 'Platform fee' : \App\Support\RoleLabel::for($role) }} (₦)</label>
                    <input id="r-{{ $party }}" class="wk-mono" type="text" inputmode="decimal" wire:model.live.debounce.300ms="{{ $party }}">
                </div>
                @if (isset($changed[$party]))
                    <div class="ir-card ir-card--stop">
                        <p><x-wk::status-chip kind="blocked" label="Changed after approval" /></p>
                        <p class="ir-muted">Approved payout account fingerprint <span class="wk-mono">{{ $changed[$party]['old'] }}</span></p>
                        <p class="ir-muted">Now on file <span class="wk-mono">{{ $changed[$party]['new'] }}</span></p>
                        <label class="ir-check"><input type="checkbox" value="{{ $party }}" wire:model.live="confirm"> <span>I've confirmed this new account belongs to the {{ \App\Support\RoleLabel::for($party) }}</span></label>
                    </div>
                @endif
            @endforeach

            <p class="ir-difference" aria-live="polite">
                @if ($difference === null)
                    Enter naira, like 150000 or 150000.50.
                @elseif ($difference === 0)
                    <span class="wk-mono">₦0.00</span> left to allocate
                @elseif ($difference > 0)
                    <span class="wk-mono">{{ $naira($difference) }}</span> still to allocate
                @else
                    <span class="wk-mono">{{ $naira(-$difference) }}</span> over
                @endif
            </p>
            @if ($error !== null) <p class="ir-error" role="alert">{{ $error }}</p> @endif
            <button type="submit" class="ir-button" @disabled(! $balanced)>Pay out this split</button>
            <x-wk::waking-up target="resolve" class="ir-muted" />
        </form>
    @endif
    </div>
    <div class="ir-page__side">
        @include('partials.order-summary', ['draft' => $draft])
    </div>
</div>
