<?php

namespace Pterodactyl\Billing\Models;

class BillingProfile extends BillingModel
{
    protected $table = 'billing_profiles';

    protected $fillable = [
        'user_id', 'company_name', 'tax_id', 'billing_email', 'address_line1', 'address_line2', 'city', 'state', 'postcode', 'country', 'meta',
    ];

    protected $casts = [
        'meta' => 'array',
    ];
}