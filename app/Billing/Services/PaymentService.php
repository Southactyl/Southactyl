<?php

namespace Pterodactyl\Billing\Services;

use RuntimeException;
use Pterodactyl\Billing\Enums\InvoiceStatus;
use Pterodactyl\Billing\Models\BillingInvoice;

class PaymentService
{
    public function __construct(private GatewayManager $gateways, private InvoiceService $invoices)
    {
    }

    public function createCheckout(BillingInvoice $invoice, string $gateway, array $context = []): array
    {
        if ((int) $invoice->amount_due <= 0 || !InvoiceStatus::from((string) $invoice->status)->isPayable()) {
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

        $payment = $invoice->transactions()
            ->where('type', 'payment')
            ->where('status', 'succeeded')
            ->latest('id')
            ->first();
        if ($payment && $payment->gateway) {
            $result = $this->gateways->driver($payment->gateway)->refund($invoice, $amount, $payment->gateway_reference);
            $reason = trim($reason . ' | gateway_ref=' . (string) ($result['reference'] ?? 'n/a'));
        }

        return $this->invoices->applyRefund($invoice, $amount, $reason);
    }
}
