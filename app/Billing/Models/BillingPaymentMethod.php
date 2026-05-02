<?php

namespace Pterodactyl\Billing\Models;

class BillingPaymentMethod extends BillingModel
{
    protected $table = 'billing_payment_methods';

    protected $fillable = [
        'user_id', 'gateway_customer_id', 'gateway', 'gateway_method_id', 'brand', 'last4', 'expiry_month', 'expiry_year', 'is_default', 'meta',
    ];

    protected $casts = [
        'is_default' => 'bool',
        'meta' => 'array',
    ];
}