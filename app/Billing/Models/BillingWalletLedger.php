<?php

namespace Pterodactyl\Billing\Models;

class BillingWalletLedger extends BillingModel
{
    protected $table = 'billing_wallet_ledger';

    protected $fillable = [
        'uuid', 'wallet_id', 'user_id', 'invoice_id', 'type', 'amount', 'balance_before', 'balance_after', 'description', 'meta',
    ];

    protected $casts = [
        'amount' => 'int',
        'balance_before' => 'int',
        'balance_after' => 'int',
        'meta' => 'array',
    ];
}