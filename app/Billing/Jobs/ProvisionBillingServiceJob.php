<?php

namespace Pterodactyl\Billing\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Pterodactyl\Billing\Models\BillingService;
use Pterodactyl\Billing\Services\BillingProvisioningService;

class ProvisionBillingServiceJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(private int $serviceId)
    {
    }

    public function handle(BillingProvisioningService $provisioning): void
    {
        $service = BillingService::query()->find($this->serviceId);
        if (!$service) {
            return;
        }

        $provisioning->provision($service);
    }
}