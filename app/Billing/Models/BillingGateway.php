<?php

namespace Pterodactyl\Billing\Models;

class BillingGateway extends BillingModel
{
    protected $table = 'billing_gateways';

    protected $fillable = ['driver', 'is_enabled', 'is_test_mode', 'config', 'capabilities', 'last_webhook_at', 'last_webhook_status'];

    protected $casts = [
        'is_enabled' => 'bool',
        'is_test_mode' => 'bool',
        'config' => 'encrypted:array',
        'capabilities' => 'array',
        'last_webhook_at' => 'datetime',
    ];
}