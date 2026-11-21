{{-- The order's own times (deal-deadlines DL-R9.3): read from the payload's windows, never hard-coded. Needs $windows, $payload, $to (the farm gate place or null). --}}
@php
    $words = fn (string $step): string => \WardenKobo\Escrow\WindowWords::duration($windows->hours($step));
@endphp
<ul class="ir-windows">
    <li>{{ __('outcomes.windows.dispatch', ['mill' => \App\Support\RoleLabel::inSentence('seller'), 'driver' => \App\Support\RoleLabel::inSentence('carrier'), 'duration' => $words('dispatch'), 'amount' => \WardenKobo\Money\NairaFormatter::forRole($payload['total_minor'])]) }}</li>
    <li>{{ __('outcomes.windows.transit', ['place' => 'the '.($to['short'] ?? 'farm gate'), 'duration' => $words('transit')]) }}</li>
    <li>{{ __('outcomes.windows.pickup', ['duration' => $words('pickup')]) }}</li>
</ul>
