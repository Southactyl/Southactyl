<?php

namespace Pterodactyl\Billing\Models;

class BillingGatewayCustomer extends BillingModel
{
    protected $table = 'billing_gateway_customers';

    protected $fillable = ['user_id', 'gateway', 'gateway_customer_id', 'meta'];

    protected $casts = ['meta' => 'array'];
}