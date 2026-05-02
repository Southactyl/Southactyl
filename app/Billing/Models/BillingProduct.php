<?php

namespace Pterodactyl\Billing\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BillingProduct extends BillingModel
{
    protected $table = 'billing_products';

    protected $fillable = ['uuid', 'type', 'slug', 'name', 'description', 'is_public', 'is_active', 'meta'];

    protected $casts = [
        'is_public' => 'bool',
        'is_active' => 'bool',
        'meta' => 'array',
    ];

    public function prices(): HasMany
    {
        return $this->hasMany(BillingPrice::class, 'product_id');
    }

    public function serverTemplate(): HasOne
    {
        return $this->hasOne(BillingProductServerTemplate::class, 'product_id');
    }
}
