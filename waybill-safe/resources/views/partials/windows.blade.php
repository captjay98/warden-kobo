{{-- The deal's own times (deal-deadlines DL-R6): read from the payload's windows, never hard-coded. Needs $windows, $payload, $parks, $viewer ('buyer' or 'vendor'), optional $only (list of lines). --}}
@php
    $dest = $parks[$payload['locations']['destination'] ?? ''] ?? null;
    $words = fn (string $step): string => \WardenKobo\Escrow\WindowWords::duration($windows->hours($step));
    $roleWords = ['vendor' => \App\Support\RoleLabel::inSentence('seller'), 'driver' => \App\Support\RoleLabel::inSentence('carrier'), 'buyer' => \App\Support\RoleLabel::inSentence('buyer')];
    $only ??= ['dispatch', 'transit', 'pickup'];
@endphp
<ul class="wb-windows">
    @if (in_array('dispatch', $only, true))
        <li>{{ $viewer === 'vendor'
            ? __('outcomes.windows.dispatch_vendor', $roleWords + ['duration' => $words('dispatch')])
            : __('outcomes.windows.dispatch', $roleWords + ['duration' => $words('dispatch'), 'amount' => \WardenKobo\Money\NairaFormatter::forRole($payload['total_minor'])]) }}</li>
    @endif
    @if (in_array('transit', $only, true))
        <li>{{ __('outcomes.windows.transit', ['park' => ($dest['short'] ?? 'the destination').' Park', 'duration' => $words('transit')]) }}</li>
    @endif
    @if (in_array('pickup', $only, true))
        <li>{{ $viewer === 'vendor'
            ? __('outcomes.windows.pickup_vendor', $roleWords + ['duration' => $words('pickup')])
            : __('outcomes.windows.pickup', ['duration' => $words('pickup')]) }}</li>
    @endif
</ul>
