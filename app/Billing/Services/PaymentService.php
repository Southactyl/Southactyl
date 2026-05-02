<?php

namespace Pterodactyl\Billing\Services;

use RuntimeException;
use Pterodactyl\Billing\Models\BillingInvoice;

class PaymentService
{
    public function __construct(private GatewayManager $gateways, private InvoiceService $invoices)
    {
    }

    public function createCheckout(BillingInvoice $invoice, string $gateway, array $context = []): array
    {
        if (!$invoice->status || !$invoice->amount_due) {
            throw new RuntimeException('Invoice is not payable.');
        }

        $invoice->status = 'pending_payment';
        $invoice->save();

        return $this->gateways->driver($gateway)->createCheckout($invoice, $context);
    }

    public function recordRefund(BillingInvoice $invoice, int $amount, string $reason): BillingInvoice
    {
        if ($amount <= 0 || $amount > (int) $invoice->amount_paid) {
            throw new RuntimeException('Invalid refund amount.');
        }

        return $this->invoices->applyRefund($invoice, $amount, $reason);
    }
}