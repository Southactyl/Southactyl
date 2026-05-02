<?php

namespace Pterodactyl\Billing\Models;

class BillingAuditLog extends BillingModel
{
    protected $table = 'billing_audit_logs';

    protected $fillable = ['actor_id', 'action', 'subject_type', 'subject_id', 'reason', 'context'];

    protected $casts = [
        'subject_id' => 'int',
        'context' => 'array',
    ];
}