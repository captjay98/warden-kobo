@php($naira = fn (int $kobo): string => \WardenKobo\Money\NairaFormatter::forRole($kobo))
<div class="wb-split">
    <div class="wb-split__main">
    <p class="wb-muted">Waybill <span class="wk-mono">WS-{{ $draft->ref }}</span>: {{ $draft->payload['item']['description'] }}</p>

    @if ($outcome !== null)
        <section class="wb-card" aria-label="Outcome">
            <x-wk::status-chip kind="done" :label="$outcome" />
            <h1>{{ $outcome }}</h1>
            @if ($state === 'completed_auto_released')
                <p>{{ __('outcomes.pickup_expired.buyer_none') }}.</p>
            @endif
        </section>
    @else
        <h1>Tracking</h1>
        @if ($status['payment_blocked'] ?? false)
            <p class="wb-card wb-card--stop"><x-wk::status-chip kind="blocked" label="Payment stopped" />
                @if (($status['blocked_reason'] ?? '') === 'payout_account')
                    {{ __('outcomes.blocked.payout_account') }}
                @else
                    Nothing was paid. A person will decide.
                @endif
            </p>
        @endif
        <x-wk::next-step :step="$step" :now="$now" />
        <section class="wb-card" aria-label="{{ __('outcomes.windows.heading') }}">
            <h2>{{ __('outcomes.windows.heading') }}</h2>
            @include('partials.windows', ['windows' => $windows, 'payload' => $draft->payload, 'parks' => $parks, 'viewer' => 'buyer'])
        </section>
        @if ($state === 'funded')
            <button type="button" class="wb-button wb-button--secondary" wire:click="cancel">Cancel and get {{ $naira($draft->payload['total_minor']) }} back</button>
        @endif
    @endif
    @if ($error !== null) <p class="wb-error" role="alert">{{ $error }}</p> @endif
    </div>
    <div class="wb-split__side">
    @if ($outcome !== null)
        <section class="wb-ticket" aria-label="Where the money went">
            <div class="wb-ticket__head"><span class="wb-ticket__title">Where {{ $naira($draft->payload['total_minor']) }} went</span></div>
            <div class="wb-ticket__body">
                @foreach ($paid as $row)
                    @php($who = in_array($row['role'], ['seller', 'carrier'], true) ? \App\Support\RoleLabel::for($row['role']) : __('outcomes.went.'.$row['role']))
                    @php($who = $row['leg'] === null ? $who : __('outcomes.went.leg.'.$row['leg'], ['role' => $who]))
                    <p class="wb-money"><span>{{ $who }}</span><span class="wk-mono">{{ $naira($row['amount_minor']) }}</span></p>
                @endforeach
            </div>
        </section>
        @if (in_array($state, ['completed_returned_refunded'], true))
            @include('partials.return-fee-deal', ['payload' => $draft->payload])
        @endif
    @endif
    @if (count($events) > 0)
        <section class="wb-card" aria-label="Timeline">
            <h2>Timeline</h2>
            <x-wk::deal-timeline :events="$events" />
        </section>
    @endif
    </div>
</div>
