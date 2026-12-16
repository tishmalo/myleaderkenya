<?php

return [
    'currency' => 'KES',

    // Whole shillings: OneKitty takes integer amounts.
    'min_contribution' => (int) env('FUNDING_MIN_CONTRIBUTION', 10),
    'max_contribution' => (int) env('FUNDING_MAX_CONTRIBUTION', 150000),
    'min_withdrawal' => (int) env('FUNDING_MIN_WITHDRAWAL', 100),

    'preset_amounts' => [100, 500, 1000, 2500, 5000],

    // Payment options offered to contributors. Codes are OneKitty channel codes.
    'channels' => [
        'mpesa' => ['label' => 'M-Pesa', 'code' => 63902],
        'airtel' => ['label' => 'Airtel Money', 'code' => 63903],
        'tkash' => ['label' => 'T-Kash', 'code' => 63907],
        'checkout' => ['label' => 'Card or other (OneKitty checkout page)', 'code' => 0],
    ],

    // Every withdrawal is filed under one of these, so contributors can see
    // what their money paid for.
    'usage_categories' => [
        'campaign-materials' => 'Campaign materials & branding',
        'advertising' => 'Advertising & media',
        'events' => 'Events & rallies',
        'transport' => 'Transport & logistics',
        'agents' => 'Agents & campaign staff',
        'communication' => 'SMS, airtime & communication',
        'community' => 'Community projects',
        'office' => 'Office & administration',
        'other' => 'Other',
    ],

    'payout_methods' => [
        'mpesa' => 'M-Pesa',
        'bank' => 'Bank transfer',
    ],

    'receipt_max_kb' => 5120,

    // The Aspirant Code of Conduct and Campaign Funds Undertaking signed
    // before contributions are switched on. Raise the version when the text
    // in resources/views/aspirants/funding/agreement/_terms.blade.php
    // changes; aspirants then sign the new version on their next request.
    'agreement' => [
        'version' => '2026-12',
        // Kenya's National Flag, Emblems and Names Act (Cap. 99) restricts
        // using the Coat of Arms without the Cabinet Secretary's written
        // permission. Set to false to print the agreement without it.
        'show_coat_of_arms' => (bool) env('FUNDING_AGREEMENT_COAT_OF_ARMS', true),
    ],
];
