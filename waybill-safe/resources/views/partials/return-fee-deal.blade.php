{{-- The return-fee rule (R14.5) with this deal's own amounts. The partial return-fee-rule is the labelled example on About. Needs $payload. --}}
@php
    $naira = fn (int $kobo): string => \WardenKobo\Money\NairaFormatter::forRole($kobo);
    $item = $payload['item']['amount_minor'];
    $fee = $payload['return_fee_minor'];
@endphp
<p class="wb-muted wb-return-fee">{{ __('approve.return_fee_deal', ['fee' => $naira($fee), 'item' => $naira($item), 'refund' => $naira($item - $fee)]) }}</p>
