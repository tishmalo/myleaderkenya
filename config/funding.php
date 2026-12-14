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
];
