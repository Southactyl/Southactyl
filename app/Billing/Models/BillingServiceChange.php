<?php

namespace Pterodactyl\Billing\Models;

class BillingServiceChange extends BillingModel
{
    protected $table = 'billing_service_changes';

    protected $fillable = ['service_id', 'type', 'status', 'from_snapshot', 'to_snapshot', 'reason'];

    protected $casts = [
        'from_snapshot' => 'array',
        'to_snapshot' => 'array',
    ];
}