{{-- The order beside the action on a wide screen: reference, mill and bags. No amounts, so every role can show it. --}}
<section class="ir-card ir-order-summary" aria-label="The order">
    <p class="ir-label">{{ $draft->payload['extras']['catalog'] ?? config('inputrun.catalog_label') }}</p>
    <h2>{{ $draft->payload['extras']['mill'] ?? '' }}</h2>
    <p class="ir-muted">Order <span class="wk-mono">IR-{{ $draft->ref }}</span></p>
    <ul class="ir-list">
        @foreach ($draft->payload['extras']['lines'] ?? [] as $line)
            <li>{{ $line['qty'] }} &times; {{ $line['name'] }}</li>
        @endforeach
    </ul>
</section>
