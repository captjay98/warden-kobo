@php
    $to = $parks[$payload['locations']['destination']] ?? null;
    $naira = fn (int $kobo): string => \WardenKobo\Money\NairaFormatter::forRole($kobo);
    $percent = $limit > 0 ? min(100, intdiv($payload['total_minor'] * 100, $limit)) : 100;
@endphp
<div class="ir-page">
    @if ($aiLabel !== null)
        <p class="ir-banner ir-page__wide">{{ __('outcomes.origin.mcp', ['client' => $aiLabel]) }}</p>
    @endif

    <div class="ir-page__side">
    <section class="ir-card" aria-label="Order">
        <p class="ir-label">{{ $payload['extras']['catalog'] ?? config('inputrun.catalog_label') }}</p>
        <h1>{{ $payload['extras']['mill'] ?? '' }}</h1>
        <ul class="ir-list">
            @foreach ($payload['extras']['lines'] ?? [] as $line)
                <li>{{ $line['qty'] }} &times; {{ $line['name'] }} <span class="wk-mono">{{ $naira($line['unit_price_minor']) }}</span> each</li>
            @endforeach
        </ul>
        <p class="ir-money"><span>Feed</span><span class="wk-mono">{{ $naira($payload['item']['amount_minor']) }}</span></p>
        <p class="ir-money"><span>Delivery</span><span class="wk-mono">{{ $naira($payload['carrier_fee_minor']) }}</span></p>
        <p class="ir-money ir-money--total"><span>You pay</span><span class="wk-mono">{{ $naira($payload['total_minor']) }}</span></p>
        <div class="ir-meter" role="img" aria-label="{{ $naira($payload['total_minor']) }} of your {{ $naira($limit) }} limit"><span style="width: {{ $percent }}%"></span></div>
        <p class="ir-muted">{{ $naira($payload['total_minor']) }} of your {{ $naira($limit) }} limit</p>
        @if ($payee === null && ! empty($payload['extras']['payee_label']))
            <p class="ir-payee">Pays {{ $payload['extras']['mill'] ?? '' }} &middot; <span class="wk-mono">{{ $payload['extras']['payee_label'] }}</span></p>
        @endif
        @if ($payee !== null)
            <p class="ir-payee">Pays {{ $payload['extras']['mill'] ?? '' }} &middot; <span class="wk-mono">{{ $payee->bank }} {{ $payee->account_number_masked }}</span></p>
        @endif
        <p class="ir-muted">Delivered to the {{ $to['short'] ?? 'farm gate' }}.</p>
    </section>
    </div>

    <div class="ir-page__main ir-primary">

    @if ($cancelled)
        <p class="ir-card ir-card--stop" role="status"><x-wk::status-chip kind="blocked" label="Cancelled" /> This order was cancelled or replaced, so nothing can be paid on this link. Ask your agent for the new link.</p>
    @elseif ($funded)
        <section class="ir-card" aria-live="polite">
            <x-wk::status-chip kind="paid" label="Held" />
            <h2>Your {{ $naira($payload['total_minor']) }} is held</h2>
            <p>The feed mill cannot touch it yet.</p>
        </section>
        <x-wk::next-step :step="$step" :now="$now" />
    @else
        <p class="ir-gate-line">{{ __('outcomes.approve.gate_line') }}</p>
        <p class="ir-muted">You're agreeing to exactly this order. Your AI cannot approve, even with the link.</p>
        <details class="ir-details">
            <summary>{{ __('outcomes.approve.details') }}</summary>
            @include('partials.windows', ['windows' => $windows, 'payload' => $payload, 'to' => $to])
            <p class="ir-money"><span>{{ __('outcomes.approve.return_back', ['refund' => $naira($rejectRefund)]) }}</span><span class="ir-muted">{{ __('outcomes.approve.return_pays', ['fee' => $naira($payload['carrier_fee_minor'])]) }}</span></p>
            <p><x-wk::fingerprint :hash="$draft->payloadHash" /></p>
        </details>
        @if ($error !== null)
            <p class="ir-error" role="alert"><x-wk::status-chip kind="blocked" /> {{ $error }}</p>
        @endif
        <button type="button" class="ir-button" wire:click="approve">Approve this exact order</button>
        <x-wk::waking-up target="approve" class="ir-muted" />
    @endif
    </div>
</div>
