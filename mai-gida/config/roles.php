<?php

declare(strict_types=1);

// MaiGida's labels for the package's neutral roles (R3.2, MG-R10) and how each role is filled (R22.5).
return [
    'proposer' => ['label' => 'Letting Agent', 'mode' => 'self_serve', 'screen' => ['default' => 'lettings.show']],
    'approver' => ['label' => 'Tenant', 'mode' => 'self_serve', 'screen' => ['default' => 'lettings.show']],
    'buyer' => ['label' => 'Tenant', 'mode' => 'self_serve', 'screen' => ['default' => 'lettings.show']],
    'seller' => ['label' => 'Landlord', 'mode' => 'self_serve', 'screen' => ['default' => 'lettings.show']],
    'carrier' => ['label' => 'Letting Agent', 'mode' => 'invited', 'screen' => ['default' => 'lettings.show']],
    'origin' => ['label' => 'Landlord Verification Desk', 'mode' => 'owner', 'screen' => ['default' => 'lettings.show']],
    'destination' => ['label' => 'Handover Desk', 'mode' => 'owner', 'screen' => ['default' => 'lettings.show']],
    'resolver' => ['label' => 'MaiGida Dispute Resolver', 'mode' => 'owner', 'screen' => ['default' => 'lettings.show']],
];
