<?php

namespace Pterodactyl\Billing\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BillingTransaction extends BillingModel
{
    protected $table = 'billing_transactions';

    protected $fillable = [
        'uuid', 'invoice_id', 'user_id', 'type', 'status', 'gateway', 'gateway_reference', 'currency', 'amount', 'fee_amount', 'meta',
    ];

    protected $casts = [
        'amount' => 'int',
        'fee_amount' => 'int',
        'meta' => 'array',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(BillingInvoice::class, 'invoice_id');
    }
}
