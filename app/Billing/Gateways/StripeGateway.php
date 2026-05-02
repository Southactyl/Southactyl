<?php

namespace Pterodactyl\Billing\Gateways;

use RuntimeException;
use Pterodactyl\Billing\Models\BillingInvoice;

class StripeGateway implements PaymentGatewayInterface
{
    public function driver(): string
    {
        return 'stripe';
    }

    public function createCheckout(BillingInvoice $invoice, array $context = []): array
    {
        $secret = (string) config('billing.stripe.secret_key');
        if ($secret === '') {
            throw new RuntimeException('Stripe secret key is not configured.');
        }

        $returnUrl = (string) config('billing.stripe.return_url');

        // Non-SDK baseline: return gateway intent payload so frontend can redirect via backend endpoint later.
        return [
            'checkout_type' => 'redirect',
            'redirect_url' => null,
            'payload' => [
                'provider' => 'stripe',
                'invoice_number' => $invoice->invoice_number,
                'amount' => $invoice->amount_due,
                'currency' => strtolower($invoice->currency),
                'return_url' => $returnUrl,
            ],
        ];
    }

    public function verifyWebhookSignature(array $headers, string $rawPayload): bool
    {
        $secret = (string) config('billing.stripe.webhook_secret');
        if ($secret === '') {
            return false;
        }

        $signature = null;
        foreach (['stripe-signature', 'Stripe-Signature'] as $header) {
            if (!empty($headers[$header][0])) {
                $signature = $headers[$header][0];
                break;
            }
        }

        if (!$signature) {
            return false;
        }

        $parts = [];
        foreach (explode(',', $signature) as $fragment) {
            [$k, $v] = array_pad(explode('=', trim($fragment), 2), 2, null);
            if ($k && $v) {
                $parts[$k] = $v;
            }
        }

        if (empty($parts['t']) || empty($parts['v1'])) {
            return false;
        }

        $signedPayload = $parts['t'] . '.' . $rawPayload;
        $expected = hash_hmac('sha256', $signedPayload, $secret);

        return hash_equals($expected, $parts['v1']);
    }

    public function parseWebhook(array $headers, array $payload): array
    {
        $object = $payload['data']['object'] ?? [];
        $invoiceNumber = $object['metadata']['invoice_number'] ?? null;
        $amount = isset($object['amount_total']) ? (int) $object['amount_total'] : null;
        $currency = isset($object['currency']) ? strtoupper((string) $object['currency']) : null;
        $status = (($payload['type'] ?? '') === 'checkout.session.completed') ? 'succeeded' : 'failed';

        return [
            'event_id' => (string) ($payload['id'] ?? sha1(json_encode($payload))),
            'event_type' => $payload['type'] ?? null,
            'status' => $status,
            'invoice_number' => $invoiceNumber,
            'amount' => $amount,
            'currency' => $currency,
            'gateway_reference' => $object['payment_intent'] ?? ($object['id'] ?? null),
            'meta' => $payload,
        ];
    }
}