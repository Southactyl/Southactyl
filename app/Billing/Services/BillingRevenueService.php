<?php

namespace Pterodactyl\Billing\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Pterodactyl\Billing\Models\BillingInvoice;
use Pterodactyl\Billing\Models\BillingService;
use Pterodactyl\Billing\Models\BillingTransaction;
use Pterodactyl\Billing\Models\BillingWallet;

class BillingRevenueService
{
    /** @return array{from:string,to:string,gross_revenue:int,net_revenue:int,pending_revenue:int,wallet_liabilities:int,mrr:int,arr:int,refunds:int,fees:int,chargebacks:int} */
    public function metrics(?string $from = null, ?string $to = null): array
    {
        [$fromAt, $toAt] = $this->range($from, $to);
        $payments = BillingTransaction::query()->where('type', 'payment')->where('status', 'succeeded');
        $refunds = BillingTransaction::query()->where('type', 'refund')->where('status', 'succeeded');
        $chargebacks = BillingTransaction::query()->where('type', 'chargeback')->where('status', 'succeeded');
        $fees = BillingTransaction::query()->where('status', 'succeeded');

        $this->applyRange($payments, $fromAt, $toAt);
        $this->applyRange($refunds, $fromAt, $toAt);
        $this->applyRange($chargebacks, $fromAt, $toAt);
        $this->applyRange($fees, $fromAt, $toAt);

        $gross = (int) $payments->sum('amount');
        $refundTotal = (int) $refunds->sum('amount');
        $chargebackTotal = (int) $chargebacks->sum('amount');
        $feeTotal = (int) $fees->sum('fee_amount');
        $pendingRevenue = (int) BillingInvoice::query()->whereIn('status', ['open', 'pending_payment', 'partially_paid'])->sum('amount_due');
        $walletLiability = (int) BillingWallet::query()->sum('balance');

        $monthlyRecurring = (int) BillingService::query()
            ->join('billing_prices', 'billing_prices.id', '=', 'billing_services.price_id')
            ->where('billing_services.status', 'active')
            ->where('billing_prices.interval_unit', 'month')
            ->sum('billing_prices.amount');

        return [
            'from' => $fromAt->toDateString(),
            'to' => $toAt->toDateString(),
            'gross_revenue' => $gross,
            'net_revenue' => $gross - $refundTotal - $chargebackTotal - $feeTotal,
            'pending_revenue' => $pendingRevenue,
            'wallet_liabilities' => $walletLiability,
            'mrr' => $monthlyRecurring,
            'arr' => $monthlyRecurring * 12,
            'refunds' => $refundTotal,
            'fees' => $feeTotal,
            'chargebacks' => $chargebackTotal,
        ];
    }

    private function applyRange(Builder $query, CarbonImmutable $fromAt, CarbonImmutable $toAt): void
    {
        $query->whereBetween('created_at', [$fromAt->startOfDay(), $toAt->endOfDay()]);
    }

    /** @return array{0:CarbonImmutable,1:CarbonImmutable} */
    private function range(?string $from, ?string $to): array
    {
        $toAt = $to ? CarbonImmutable::parse($to) : CarbonImmutable::now();
        $fromAt = $from ? CarbonImmutable::parse($from) : $toAt->subDays(30);
        if ($fromAt->gt($toAt)) {
            [$fromAt, $toAt] = [$toAt, $fromAt];
        }

        return [$fromAt, $toAt];
    }
}
