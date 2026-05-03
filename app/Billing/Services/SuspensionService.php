<?php

namespace Pterodactyl\Billing\Services;

use Pterodactyl\Billing\Enums\ServiceStatus;
use Pterodactyl\Billing\Models\BillingService;

class SuspensionService
{
    public function __construct(private BillingLifecycleService $lifecycle)
    {
    }

    public function suspendOverdue(): int
    {
        $count = 0;
        $services = BillingService::query()
            ->where('status', ServiceStatus::PastDue->value)
            ->where('updated_at', '<=', now()->subDays((int) config('billing.grace_days', 3)))
            ->get();

        foreach ($services as $service) {
            $this->lifecycle->suspend($service);
            $count++;
        }

        return $count;
    }
}
