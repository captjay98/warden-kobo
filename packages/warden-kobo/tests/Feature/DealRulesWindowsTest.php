<?php

declare(strict_types=1);

use WardenKobo\Queries\DealRules;

// deal-deadlines D1.4 (DL-R8.5)

beforeEach(fn () => app('translator')->addNamespace('wkfixture', dirname(__DIR__).'/Fixtures/lang'));

it('the rules text gives each step default and bounds and keeps the existing line starts', function () {
    $text = DealRules::build(['item_minor' => 1_500_000, 'carrier_fee_minor' => 50_000, 'fee_bps' => 150], 'wkfixture');
    expect($text)->toContain('- funded: 24 hours')
        ->and($text)->toContain('- dispatched: 72 hours')
        ->and($text)->toContain('a deal may set 12 to 72 hours')
        ->and($text)->toContain('a deal may set 12 to 168 hours')
        ->and($text)->toContain('Each deal carries its own approved windows.');
});
