<?php

namespace Pterodactyl\Billing\Services;

use Pterodactyl\Billing\Enums\ServiceStatus;
use Pterodactyl\Billing\Models\BillingService;

class TerminationService
{
    public function __construct(private BillingLifecycleService $lifecycle)
    {
    }

    public function terminateExpired(): int
    {
        $count = 0;
        $services = BillingService::query()
            ->where('status', ServiceStatus::Suspended->value)
            ->whereNotNull('suspended_at')
            ->where('suspended_at', '<=', now()->subDays((int) config('billing.termination_days', 14)))
            ->get();

        foreach ($services as $service) {
            $this->lifecycle->terminate($service);
            $count++;
        }

        return $count;
    }
}
