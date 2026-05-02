<?php

namespace Pterodactyl\Billing\Models;

class BillingWebhookEvent extends BillingModel
{
    protected $table = 'billing_webhook_events';

    protected $fillable = [
        'gateway', 'event_id', 'event_type', 'status', 'headers', 'payload', 'processed_at', 'error_message',
    ];

    protected $casts = [
        'headers' => 'array',
        'processed_at' => 'datetime',
    ];
}