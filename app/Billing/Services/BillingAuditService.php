<?php

namespace Pterodactyl\Billing\Services;

use Pterodactyl\Models\User;
use Illuminate\Http\Request;
use Pterodactyl\Billing\Models\BillingAuditLog;

class BillingAuditService
{
    public function log(
        string $action,
        ?User $actor = null,
        ?object $subject = null,
        ?string $reason = null,
        array $context = [],
        ?Request $request = null,
    ): BillingAuditLog {
        return BillingAuditLog::query()->create([
            'actor_id' => $actor?->id,
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject && property_exists($subject, 'id') ? (int) $subject->id : null,
            'reason' => $reason,
            'context' => array_merge($context, [
                'ip' => $request?->ip(),
                'user_agent' => $request?->userAgent(),
            ]),
        ]);
    }
}