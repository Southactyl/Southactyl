<?php

namespace Pterodactyl\Billing\Services;

use Pterodactyl\Billing\Enums\ServiceStatus;
use Pterodactyl\Billing\Models\BillingService;

class SuspensionService
{
    public function suspendOverdue(): int
    {
        return BillingService::query()
            ->where('status', ServiceStatus::PastDue->value)
            ->where('updated_at', '<=', now()->subDays((int) config('billing.grace_days', 3)))
            ->update([
                'status' => ServiceStatus::Suspended->value,
                'suspended_at' => now(),
            ]);
    }
}