<?php

namespace Pterodactyl\Billing\Models;

use Ramsey\Uuid\Uuid;
use Pterodactyl\Models\Model;

abstract class BillingModel extends Model
{
    protected static function boot()
    {
        parent::boot();

        static::creating(function (self $model) {
            if (!$model->getAttribute('uuid') && $model->isFillable('uuid')) {
                $model->setAttribute('uuid', Uuid::uuid4()->toString());
            }
        });
    }
}