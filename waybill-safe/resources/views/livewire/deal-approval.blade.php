@php
    $from = $parks[$payload['locations']['origin']] ?? null;
    $to = $parks[$payload['locations']['destination']] ?? null;
    $naira = fn (int $kobo): string => \WardenKobo\Money\NairaFormatter::forRole($kobo);
@endphp
<div class="wb-split">
    <div class="wb-split__main">
    @if ($aiLabel !== null)
        <p class="wb-banner">{{ __('outcomes.origin.mcp', ['client' => $aiLabel]) }}</p>
    @endif

    @if ($cancelled)
        <p class="wb-card wb-card--stop" role="status"><x-wk::status-chip kind="blocked" label="Cancelled" /> This deal link was cancelled, so nothing can be paid on it. Ask the vendor for a new link.</p>
    @elseif ($funded)
        <section class="wb-card" aria-live="polite">
            <x-wk::status-chip kind="paid" label="Held" />
            <h1>Your {{ $naira($payload['total_minor']) }} is held</h1>
            <p>The vendor cannot touch it yet.</p>
        </section>
        <x-wk::next-step :step="$step" :now="$now" />
    @else
        <ol class="wb-steps">
            <li>Your money is <b>held</b>. The vendor can't touch it yet.</li>
            <li>At {{ $to['short'] ?? 'the destination' }} Park, <b>open the carton</b> in front of the driver.</li>
            <li>Right item? Give the driver the <b>release code</b>. Wrong or empty? Give the <b>reject code</b> and get <span class="wk-mono">{{ $naira($rejectRefund) }}</span> back.</li>
        </ol>
        <p class="wb-muted">No driver handover within 24 hours? You get all {{ $naira($payload['total_minor']) }} back.</p>
        <p class="wb-muted wb-return-fee">{{ __('approve.return_fee_short') }} <a href="{{ url('/about') }}#return-fee">{{ __('approve.return_fee_more') }}</a></p>
        <p><x-wk::fingerprint :hash="$draft->payloadHash" /></p>
        <p class="wb-muted wb-agree">{{ __('approve.agree') }}</p>
        @if ($error !== null)
            <p class="wb-error" role="alert"><x-wk::status-chip kind="blocked" /> {{ $error }}</p>
        @endif
        <button type="button" class="wb-button" wire:click="approve">Pay {{ $naira($payload['total_minor']) }} into hold</button>
        <x-wk::waking-up target="approve" class="wb-muted" />
    @endif
    </div>
    <div class="wb-split__side wb-split__side--lead">
    <section class="wb-ticket" aria-label="Waybill">
        <div class="wb-ticket__head">
            <span class="wb-ticket__title">Waybill</span>
            <span class="wb-ticket__serial">No. WS-{{ $draft->ref }}</span>
        </div>
        <div class="wb-ticket__body">
            <p class="wb-muted">{{ \App\Support\RoleLabel::for('seller') }} is selling you</p>
            <p class="wb-ticket__item">{{ $payload['item']['description'] }}</p>
            <p class="wb-ticket__route">{{ $from['short'] ?? '' }} <span aria-hidden="true">&rarr;</span><span class="sr-only">to</span> {{ $to['short'] ?? '' }}</p>
            <p class="wb-muted">{{ $from['city'] ?? '' }} to {{ $to['city'] ?? '' }}</p>
        </div>
        <div class="wb-tear" aria-hidden="true"></div>
        <div class="wb-ticket__copy">
            <p class="wb-muted">Buyer's copy</p>
            <p class="wb-money"><span>Item</span><span class="wk-mono">{{ $naira($payload['item']['amount_minor']) }}</span></p>
            <p class="wb-money"><span>{{ \App\Support\RoleLabel::for('carrier') }} fee</span><span class="wk-mono">{{ $naira($payload['carrier_fee_minor']) }}</span></p>
            <p class="wb-money wb-money--total"><span>You pay</span><span class="wk-mono">{{ $naira($payload['total_minor']) }}</span></p>
        </div>
    </section>
    </div>
</div>
