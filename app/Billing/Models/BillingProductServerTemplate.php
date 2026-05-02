<?php

namespace Pterodactyl\Billing\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BillingProductServerTemplate extends BillingModel
{
    protected $table = 'billing_product_server_templates';

    protected $fillable = ['product_id', 'template'];

    protected $casts = [
        'template' => 'array',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(BillingProduct::class, 'product_id');
    }
}