<?php

return [
    'enabled' => env('BILLING_ENABLED', false),
    'default_currency' => env('BILLING_CURRENCY', 'EUR'),
    'invoice_prefix' => env('BILLING_INVOICE_PREFIX', 'INV'),
    'invoice_due_days' => (int) env('BILLING_INVOICE_DUE_DAYS', 7),
    'wallet' => [
        'enabled' => env('BILLING_WALLET_ENABLED', true),
        'auto_pay' => env('BILLING_WALLET_AUTO_PAY', true),
        'allow_negative' => env('BILLING_WALLET_ALLOW_NEGATIVE', false),
        'min_topup' => (int) env('BILLING_WALLET_MIN_TOPUP', 500),
        'max_topup' => (int) env('BILLING_WALLET_MAX_TOPUP', 500000),
    ],
];