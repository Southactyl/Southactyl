<?php

namespace Pterodactyl\Billing\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BillingPrice extends BillingModel
{
    protected $table = 'billing_prices';

    protected $fillable = [
        'uuid', 'product_id', 'currency', 'amount', 'setup_fee', 'interval_unit', 'interval_count', 'trial_days', 'is_default', 'is_active',
    ];

    protected $casts = [
        'amount' => 'int',
        'setup_fee' => 'int',
        'interval_count' => 'int',
        'trial_days' => 'int',
        'is_default' => 'bool',
        'is_active' => 'bool',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(BillingProduct::class, 'product_id');
    }
}