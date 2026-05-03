<?php

namespace Pterodactyl\Billing\Gateways;

use Pterodactyl\Billing\Models\BillingInvoice;

interface PaymentGatewayInterface
{
    public function driver(): string;

    /** @return array{checkout_type:string,redirect_url:?string,payload:array} */
    public function createCheckout(BillingInvoice $invoice, array $context = []): array;

    /** @return array{reference:?string,meta:array} */
    public function refund(BillingInvoice $invoice, int $amount, ?string $reference = null): array;

    public function verifyWebhookSignature(array $headers, string $rawPayload): bool;

    /** @return array{event_id:string,event_type:?string,status:string,invoice_number:?string,amount:?int,currency:?string,gateway_reference:?string,meta:array} */
    public function parseWebhook(array $headers, array $payload): array;
}
