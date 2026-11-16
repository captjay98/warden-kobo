@php($naira = fn (int $kobo): string => \WardenKobo\Money\NairaFormatter::forRole($kobo))
<div class="ir-stack">
    <p class="ir-muted">Waybill <span class="wk-mono">IR-{{ $draft->ref }}</span>: {{ $draft->payload['item']['description'] }}</p>

    @if ($outcome !== null)
        <section class="ir-card" aria-label="Outcome">
            <x-wk::status-chip kind="done" :label="$outcome" />
            <h1>{{ $outcome }}</h1>
            @if ($state === 'completed_auto_released')
                <p>{{ __('outcomes.pickup_expired.buyer_none') }}.</p>
            @endif
        </section>
        <section class="ir-ticket" aria-label="Where the money went">
            <div class="ir-ticket__head"><span class="ir-ticket__title">Where {{ $naira($draft->payload['total_minor']) }} went</span></div>
            <div class="ir-ticket__body">
                @foreach ($paid as $row)
                    @php($who = $row['account'] === 'party:'.$payer ? 'You (refund)' : (str_starts_with($row['account'], 'party:seller') ? \App\Support\RoleLabel::for('seller') : (str_starts_with($row['account'], 'party:carrier') ? \App\Support\RoleLabel::for('carrier') : 'Platform fee')))
                    <p class="ir-money"><span>{{ $who }}</span><span class="wk-mono">{{ $naira($row['amount_minor']) }}</span></p>
                @endforeach
            </div>
        </section>
        @if (in_array($state, ['completed_returned_refunded'], true))
            @include('partials.return-fee-rule')
        @endif
    @else
        <h1>Tracking</h1>
        @if ($status['payment_blocked'] ?? false)
            <p class="ir-card ir-card--stop"><x-wk::status-chip kind="blocked" label="Payment stopped" /> Nothing was paid. A person will decide.</p>
        @endif
        <x-wk::next-step :step="$step" :now="$now" />
        @if ($state === 'funded')
            <button type="button" class="ir-button ir-button--secondary" wire:click="cancel">Cancel and get {{ $naira($draft->payload['total_minor']) }} back</button>
        @endif
    @endif
    @if ($error !== null) <p class="ir-error" role="alert">{{ $error }}</p> @endif

    <section class="ir-card" aria-label="Timeline">
        <h2>Timeline</h2>
        <x-wk::deal-timeline :events="$events" />
    </section>
</div>
