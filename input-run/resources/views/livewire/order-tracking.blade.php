@php($naira = fn (int $kobo): string => \WardenKobo\Money\NairaFormatter::forRole($kobo))
<div class="ir-stack">
    <p class="ir-muted">Order <span class="wk-mono">IR-{{ $draft->ref }}</span>: {{ $draft->payload['item']['description'] }}</p>

    @if ($outcome !== null)
        <section class="ir-card" aria-label="Outcome">
            <x-wk::status-chip kind="done" :label="$outcome" />
            <h1>{{ $outcome }}</h1>
            @if ($state === 'completed_auto_released')
                <p>{{ __('outcomes.pickup_expired.buyer_none') }}.</p>
            @endif
        </section>
        <section class="ir-card" aria-label="Where the money went">
            <h2>Where {{ $naira($draft->payload['total_minor']) }} went</h2>
            <div class="ir-stack">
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
        @if ($status['payment_blocked'] ?? false)
            @php($why = $status['blocked_reason'] ?? '')
            <section class="ir-card ir-card--stop" aria-label="Payment blocked">
                <p class="ir-label ir-label--stop"><x-wk::icon name="shield-alert" /> Nothing was paid</p>
                <x-wk::status-chip kind="blocked" label="Payment blocked" />
                <h1>We stopped this payment</h1>
                @if ($why === 'payout_account')
                    <p>The mill's account changed after you approved. Nothing was paid; a person will check it.</p>
                    <div class="ir-two">
                        <div class="ir-account ir-account--old"><p class="ir-label">You approved</p><p class="wk-mono">{{ $draft->payload['extras']['payee_label'] ?? '' }}</p></div>
                        <div class="ir-account ir-account--new"><p class="ir-label">Account now</p><p class="wk-mono">{{ $accountNow }}</p></div>
                    </div>
                @elseif ($why === 'budget_cap')
                    <p>This order is now over your limit, so nothing was paid. A person will check it.</p>
                @elseif ($why === 'supplier_allowlist')
                    <p>The mill is no longer on the approved list, so nothing was paid. A person will check it.</p>
                @else
                    <p>Something changed after you approved, so nothing was paid. A person will check it.</p>
                @endif
            </section>
        @else
            <h1>Tracking</h1>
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
