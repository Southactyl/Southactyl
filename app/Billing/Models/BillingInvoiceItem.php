<?php

namespace Pterodactyl\Billing\Models;

class BillingInvoiceItem extends BillingModel
{
    protected $table = 'billing_invoice_items';

    protected $fillable = [
        'invoice_id', 'product_id', 'description', 'quantity', 'unit_price', 'subtotal', 'tax_total', 'discount_total', 'total', 'meta',
    ];

    protected $casts = [
        'quantity' => 'int',
        'unit_price' => 'int',
        'subtotal' => 'int',
        'tax_total' => 'int',
        'discount_total' => 'int',
        'total' => 'int',
        'meta' => 'array',
    ];
}