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
    'grace_days' => (int) env('BILLING_GRACE_DAYS', 3),
    'termination_days' => (int) env('BILLING_TERMINATION_DAYS', 14),
    'stripe' => [
        'secret_key' => env('BILLING_STRIPE_SECRET_KEY'),
        'webhook_secret' => env('BILLING_STRIPE_WEBHOOK_SECRET'),
        'return_url' => env('BILLING_STRIPE_RETURN_URL', env('APP_URL') . '/account/billing/invoices'),
        'cancel_url' => env('BILLING_STRIPE_CANCEL_URL', env('APP_URL') . '/account/billing/invoices'),
    ],
];
