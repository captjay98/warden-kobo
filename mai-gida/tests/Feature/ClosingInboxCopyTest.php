<?php

declare(strict_types=1);

// Closing fix B5: the package's inbox text talks about deals and parcels. MaiGida lets flats, so its own lang/en/inbox.php
// overrides every deal-worded key (the app's `inbox.{key}` wins over the package's `wk::inbox.{key}` in Notifier::to).

use Illuminate\Support\Facades\Lang;

it('words every package deal notice as a flat letting notice', function (): void {
    $keys = ['arrived', 'deadline_dispatch_expired', 'deadline_transit_expired', 'deadline_pickup_expired', 'deadline_return_expired',
        'deadline_collection_expired', 'payment_blocked', 'dispute_opened', 'dispute_resolved'];

    foreach ($keys as $key) {
        expect(Lang::has("inbox.{$key}"))->toBeTrue("inbox.{$key} is not overridden by the app");
        $text = __("inbox.{$key}", ['ref' => 'MG-KD-ABC123']);
        expect(strtolower($text))->not->toContain('deal')->not->toContain('dispatch')->not->toContain('parcel')->not->toContain('delivery')
            ->and($text)->not->toContain('MG-KD-ABC123')->not->toMatch('/code|token/i');
    }
    expect(__('inbox.arrived'))->toContain('Simulated SMS: no real message is sent.');
});
