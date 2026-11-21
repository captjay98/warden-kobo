<?php

declare(strict_types=1);

// Motor parks a deal can start or end at (sandbox list). Keys are what a draft's payload stores.
// `region` is a road region used only to pick default windows (not a geopolitical zone): Abuja, Kaduna and Kano sit on one highway corridor.
return [
    'list' => [
        'jibowu' => ['name' => 'Jibowu Motor Park', 'short' => 'Jibowu', 'city' => 'Lagos', 'region' => 'south_west'],
        'ojota' => ['name' => 'Ojota Motor Park', 'short' => 'Ojota', 'city' => 'Lagos', 'region' => 'south_west'],
        'kawo' => ['name' => 'Kawo Motor Park', 'short' => 'Kawo', 'city' => 'Kaduna', 'region' => 'north'],
        'utako' => ['name' => 'Utako Motor Park', 'short' => 'Utako', 'city' => 'Abuja', 'region' => 'north'],
        'naibawa' => ['name' => 'Naibawa Motor Park', 'short' => 'Naibawa', 'city' => 'Kano', 'region' => 'north'],
        'iwo_road' => ['name' => 'Iwo Road Motor Park', 'short' => 'Iwo Road', 'city' => 'Ibadan', 'region' => 'south_west'],
    ],

    // Default transit hours by tier (deal-deadlines DL-R2). Assumptions for the owner to adjust, not measured travel times:
    // road time, waiting for a vehicle to fill, and a buffer (design section 2).
    'transit_hours' => ['same_city' => 24, 'same_region' => 48, 'cross_country' => 96],
];
