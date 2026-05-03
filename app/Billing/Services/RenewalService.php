<?php

namespace Pterodactyl\Billing\Services;

use Pterodactyl\Billing\Enums\ServiceStatus;
use Pterodactyl\Billing\Models\BillingService;

class RenewalService
{
    public function __construct(private InvoiceService $invoices)
    {
    }

    public function processDueServices(): int
    {
        $processed = 0;
        $services = BillingService::query()
            ->where('status', ServiceStatus::Active->value)
            ->whereNotNull('next_due_at')
            ->where('next_due_at', '<=', now())
            ->with(['price', 'product', 'user'])
            ->get();

        foreach ($services as $service) {
            $amount = (int) ($service->price?->amount ?? 0);
            if ($amount <= 0) {
                continue;
            }

            $invoice = $this->invoices->create($service->user, [[
                'description' => 'Renewal for ' . ($service->product?->name ?? 'Service'),
                'quantity' => 1,
                'unit_price' => $amount,
                'product_id' => $service->product_id,
            ]]);

            $service->invoice_id = $invoice->id;
            $interval = $service->price?->interval_unit;
            $count = (int) ($service->price?->interval_count ?? 1);
            $service->next_due_at = match ($interval) {
                'day', 'days' => now()->addDays($count),
                'week', 'weeks' => now()->addWeeks($count),
                'month', 'months' => now()->addMonths($count),
                'year', 'years' => now()->addYears($count),
                default => now()->addMonth(),
            };
            $service->save();

            try {
                if (config('billing.wallet.auto_pay', true)) {
                    $this->invoices->payWithWallet($invoice);
                }
            } catch (\Throwable) {
                $service->status = ServiceStatus::PastDue->value;
                $service->save();
            }

            $processed++;
        }

        return $processed;
    }
}
