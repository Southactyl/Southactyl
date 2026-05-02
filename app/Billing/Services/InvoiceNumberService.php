<?php

namespace Pterodactyl\Billing\Services;

use Pterodactyl\Billing\Models\BillingInvoice;

class InvoiceNumberService
{
    public function next(): string
    {
        $prefix = config('billing.invoice_prefix', 'INV');
        $year = now()->format('Y');

        $last = BillingInvoice::query()
            ->where('invoice_number', 'like', sprintf('%s-%s-%%', $prefix, $year))
            ->orderByDesc('id')
            ->first();

        $seq = 1;
        if ($last) {
            $parts = explode('-', (string) $last->invoice_number);
            $seq = ((int) end($parts)) + 1;
        }

        return sprintf('%s-%s-%06d', $prefix, $year, $seq);
    }
}