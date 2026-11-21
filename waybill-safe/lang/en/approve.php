<?php

declare(strict_types=1);

// The buyer's pay screen. The full return-fee rule (R14.5) lives on About this demo; the pay screen keeps one short line.
return [
    'return_fee_short' => 'A rejected parcel costs a :fee return fee, taken from the hold.',
    'return_fee_deal' => 'To keep deal creation frictionless (no upfront deposit from the seller), the :fee return haulage fee on a rejected parcel is taken from the :item item hold (:refund refunded to the buyer, :fee to the carrier on return to origin). In production with vetted merchants, sellers would lock a :fee return bond at deal creation so the buyer gets the full :item back.',
    'details' => 'Details',
    'park_line' => 'At :park Park, open the carton with the driver watching. Right item: give the release code. Wrong or empty: give the reject code and get :refund back.',
    'return_fee_more' => 'Why? See About this demo',
    'agree' => "You're agreeing to exactly these terms.",
];
