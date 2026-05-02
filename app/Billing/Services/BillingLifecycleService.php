<?php

namespace Pterodactyl\Billing\Services;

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
            if (in_array($service->status, ['active', 'terminated'], true)) {
                continue;
            }

            $service->status = 'active';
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
                $this->provisioning->provision($service);
            }
        }
    }
}
