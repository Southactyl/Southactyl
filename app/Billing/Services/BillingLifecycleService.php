<?php

namespace Pterodactyl\Billing\Services;

use Pterodactyl\Billing\Enums\ServiceStatus;
use Pterodactyl\Billing\Jobs\ProvisionBillingServiceJob;
use Pterodactyl\Billing\Models\BillingInvoice;
use Pterodactyl\Billing\Models\BillingService;

class BillingLifecycleService
{
    public function __construct(private BillingProvisioningService $provisioning)
    {
    }

    public function activateForPaidInvoice(BillingInvoice $invoice): void
    {
        $services = BillingService::query()->where('invoice_id', $invoice->id)->get();
        foreach ($services as $service) {
            if (in_array($service->status, [ServiceStatus::Active->value, ServiceStatus::Terminated->value], true)) {
                continue;
            }

            $service->status = ServiceStatus::Active->value;
            $service->activated_at = $service->activated_at ?? now();
            if (!$service->next_due_at && $service->price_id) {
                $interval = $service->price?->interval_unit;
                $count = $service->price?->interval_count ?? 1;
                if ($interval) {
                    $service->next_due_at = match ($interval) {
                        'day', 'days' => now()->addDays($count),
                        'week', 'weeks' => now()->addWeeks($count),
                        'month', 'months' => now()->addMonths($count),
                        'year', 'years' => now()->addYears($count),
                        default => null,
                    };
                }
            }
            $service->save();

            if ($service->product?->type === 'server') {
                ProvisionBillingServiceJob::dispatch($service->id);
            }
        }
    }

    public function suspend(BillingService $service): BillingService
    {
        $service->status = ServiceStatus::Suspended->value;
        $service->suspended_at = now();
        $service->save();

        return $service->fresh();
    }

    public function unsuspend(BillingService $service): BillingService
    {
        $service->status = ServiceStatus::Active->value;
        $service->suspended_at = null;
        $service->save();

        return $service->fresh();
    }

    public function terminate(BillingService $service): BillingService
    {
        $service->status = ServiceStatus::Terminated->value;
        $service->terminated_at = now();
        $service->save();

        return $service->fresh();
    }

    public function cancel(BillingService $service): BillingService
    {
        $service->status = ServiceStatus::Cancelled->value;
        $service->save();

        return $service->fresh();
    }

    public function attachServer(BillingService $service, int $serverId): BillingService
    {
        $service->server_id = $serverId;
        if ($service->status !== ServiceStatus::Terminated->value) {
            $service->status = ServiceStatus::Active->value;
        }
        $service->save();

        return $service->fresh();
    }
}
