<?php

namespace Pterodactyl\Billing\Services;

use Pterodactyl\Billing\Enums\ServiceStatus;
use Pterodactyl\Billing\Models\BillingService;

class TerminationService
{
    public function terminateExpired(): int
    {
        return BillingService::query()
            ->where('status', ServiceStatus::Suspended->value)
            ->whereNotNull('suspended_at')
            ->where('suspended_at', '<=', now()->subDays((int) config('billing.termination_days', 14)))
            ->update([
                'status' => ServiceStatus::Terminated->value,
                'terminated_at' => now(),
            ]);
    }
}