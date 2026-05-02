<?php

namespace Pterodactyl\Billing\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pterodactyl\Models\User;

class BillingService extends BillingModel
{
    protected $table = 'billing_services';

    protected $fillable = [
        'uuid', 'user_id', 'product_id', 'price_id', 'invoice_id', 'server_id', 'status',
        'activated_at', 'next_due_at', 'suspended_at', 'terminated_at', 'meta',
    ];

    protected $casts = [
        'server_id' => 'int',
        'activated_at' => 'datetime',
        'next_due_at' => 'datetime',
        'suspended_at' => 'datetime',
        'terminated_at' => 'datetime',
        'meta' => 'array',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(BillingProduct::class, 'product_id');
    }

    public function price(): BelongsTo
    {
        return $this->belongsTo(BillingPrice::class, 'price_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
