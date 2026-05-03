<?php

namespace Pterodactyl\Billing\Models;

use Pterodactyl\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BillingInvoice extends BillingModel
{
    protected $table = 'billing_invoices';

    protected $fillable = [
        'uuid', 'invoice_number', 'user_id', 'currency', 'status', 'subtotal', 'tax_total', 'discount_total', 'total',
        'amount_paid', 'amount_due', 'issued_at', 'due_at', 'paid_at', 'meta',
    ];

    protected $casts = [
        'subtotal' => 'int',
        'tax_total' => 'int',
        'discount_total' => 'int',
        'total' => 'int',
        'amount_paid' => 'int',
        'amount_due' => 'int',
        'issued_at' => 'datetime',
        'due_at' => 'datetime',
        'paid_at' => 'datetime',
        'meta' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(BillingInvoiceItem::class, 'invoice_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(BillingTransaction::class, 'invoice_id');
    }
}
