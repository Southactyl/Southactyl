<?php

namespace Pterodactyl\Billing\Models;

use Pterodactyl\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BillingWallet extends BillingModel
{
    protected $table = 'billing_wallets';

    protected $fillable = ['uuid', 'user_id', 'currency', 'balance', 'locked_balance'];

    protected $casts = [
        'balance' => 'int',
        'locked_balance' => 'int',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function ledger(): HasMany
    {
        return $this->hasMany(BillingWalletLedger::class, 'wallet_id');
    }
}