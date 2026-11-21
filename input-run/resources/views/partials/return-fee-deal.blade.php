{{-- The return-fee rule with this order's own amounts. The partial return-fee-rule is the labelled example (README). Needs $payload. --}}
@php
    $naira = fn (int $kobo): string => \WardenKobo\Money\NairaFormatter::forRole($kobo);
    $item = $payload['item']['amount_minor'];
    $fee = $payload['return_fee_minor'];
@endphp
<p class="ir-muted">{{ __('outcomes.approve.return_fee_deal', ['fee' => $naira($fee), 'item' => $naira($item), 'refund' => $naira($item - $fee)]) }}</p>
