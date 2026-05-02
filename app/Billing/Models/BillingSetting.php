<?php

namespace Pterodactyl\Billing\Models;

class BillingSetting extends BillingModel
{
    protected $table = 'billing_settings';

    protected $fillable = ['key', 'value'];

    protected $casts = [
        'value' => 'array',
    ];
}