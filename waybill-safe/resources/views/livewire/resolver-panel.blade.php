<div class="wb-split">
    <div class="wb-split__main">
    <h1>{{ \App\Support\RoleLabel::for('resolver') }}</h1>
    <p class="wb-muted">Waybill <span class="wk-mono">WS-{{ $draft->ref }}</span>: {{ $draft->payload['item']['description'] }}</p>

    @if ($blocked !== null)
        <section class="wb-card wb-card--stop">
            <x-wk::status-chip kind="blocked" label="Payment blocked" />
            <p>Warden stopped a payment: the {{ str_replace('_', ' ', $blocked['check'] ?? 'check') }} check failed. Nothing was paid; <span class="wk-mono">{{ $naira((int) ($blocked['frozen_minor'] ?? 0)) }}</span> was frozen.</p>
        </section>
    @endif

    @if ($done !== null)
        <p class="wb-card" aria-live="polite"><x-wk::status-chip kind="done" label="Resolved" /> The split has been paid out and the hold is closed.</p>
    @elseif ($state !== 'disputed_pending_resolution')
        <p class="wb-card">This deal is not waiting for a decision.</p>
    @else
        <form id="resolve-form" class="wb-form" wire:submit="resolve">
            @foreach (['buyer' => 'buyer', 'seller' => 'seller', 'carrier' => 'carrier', 'platform' => null] as $party => $role)
                <div class="wb-field">
                    <label for="r-{{ $party }}">{{ $role === null ? 'Platform fee' : \App\Support\RoleLabel::for($role) }} (₦)</label>
                    <input id="r-{{ $party }}" class="wk-mono" type="text" inputmode="decimal" wire:model.live.debounce.300ms="{{ $party }}">
                </div>
                @if (isset($changed[$party]))
                    <div class="wb-card wb-card--stop">
                        <p><x-wk::status-chip kind="blocked" label="Changed after approval" /></p>
                        <p class="wb-muted">Approved payout account fingerprint <span class="wk-mono">{{ $changed[$party]['old'] }}</span></p>
                        <p class="wb-muted">Now on file <span class="wk-mono">{{ $changed[$party]['new'] }}</span></p>
                        <label class="wb-check"><input type="checkbox" value="{{ $party }}" wire:model.live="confirm"> <span>I've confirmed this new account belongs to the {{ \App\Support\RoleLabel::for($party) }}</span></label>
                    </div>
                @endif
            @endforeach

        </form>
    @endif
    </div>
    @if ($done === null && $state === 'disputed_pending_resolution')
    <div class="wb-split__side">
        <section class="wb-card" aria-label="Allocation">
            <p class="wb-amount">{{ $naira($remaining) }} held</p>
            <p class="wb-difference" aria-live="polite">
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
            @if ($error !== null) <p class="wb-error" role="alert">{{ $error }}</p> @endif
            <button type="submit" form="resolve-form" class="wb-button" @disabled(! $balanced)>Pay out this split</button>
            <x-wk::waking-up target="resolve" class="wb-muted" />
        </section>
    </div>
    @endif
</div>
