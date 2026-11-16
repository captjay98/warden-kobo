<?php

declare(strict_types=1);

// 10.8 (R14.5): one partial is the only copy of the return-fee rule; the deal page and the README both use it.

const WK_RULE = 'To keep deal creation frictionless (no upfront deposit from the seller), the ₦5,000 return haulage fee on a rejected parcel is taken from the ₦150,000 item hold (₦145,000 refunded to the buyer, ₦5,000 to the carrier on return to origin). In production with vetted merchants, sellers would lock a ₦5,000 return bond at deal creation so the buyer gets the full ₦150,000 back.';

it('the partial renders the rule verbatim', function () {
    expect(trim(strip_tags(view('partials.return-fee-rule')->render())))->toBe(WK_RULE);
});

it('the README carries the same text, written by the build step from the partial', function () {
    $root = dirname(base_path());
    exec(PHP_BINARY.' '.escapeshellarg($root.'/bin/readme-return-fee').' --check', $out, $code);

    expect($code)->toBe(0, implode("\n", $out))->and((string) file_get_contents($root.'/README.md'))->toContain(WK_RULE);
});
