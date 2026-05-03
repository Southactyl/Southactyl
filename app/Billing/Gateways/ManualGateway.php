<?php

namespace Pterodactyl\Billing\Gateways;

use Pterodactyl\Billing\Models\BillingInvoice;

class ManualGateway implements PaymentGatewayInterface
{
    public function driver(): string
    {
        return 'manual';
    }

    public function createCheckout(BillingInvoice $invoice, array $context = []): array
    {
        return [
            'checkout_type' => 'manual',
            'redirect_url' => null,
            'payload' => [
                'invoice_number' => $invoice->invoice_number,
                'message' => 'Manual payment selected. Awaiting admin confirmation.',
            ],
        ];
    }

    public function refund(BillingInvoice $invoice, int $amount, ?string $reference = null): array
    {
        return [
            'reference' => $reference ?? ('manual-refund:' . $invoice->invoice_number),
            'meta' => ['mode' => 'manual'],
        ];
    }

    public function verifyWebhookSignature(array $headers, string $rawPayload): bool
    {
        return true;
    }

    public function parseWebhook(array $headers, array $payload): array
    {
        return [
            'event_id' => (string) ($payload['event_id'] ?? sha1(json_encode($payload))),
            'event_type' => $payload['event_type'] ?? null,
            'status' => (string) ($payload['status'] ?? 'succeeded'),
            'invoice_number' => $payload['invoice_number'] ?? null,
            'amount' => isset($payload['amount']) ? (int) $payload['amount'] : null,
            'currency' => $payload['currency'] ?? null,
            'gateway_reference' => $payload['reference'] ?? null,
            'meta' => $payload,
        ];
    }
}
