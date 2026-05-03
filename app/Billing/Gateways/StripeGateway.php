<?php

namespace Pterodactyl\Billing\Gateways;

use RuntimeException;
use Illuminate\Support\Facades\Http;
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
        $cancelUrl = (string) config('billing.stripe.cancel_url', $returnUrl);
        $response = Http::asForm()
            ->withToken($secret)
            ->post('https://api.stripe.com/v1/checkout/sessions', [
                'mode' => 'payment',
                'success_url' => $returnUrl . '?invoice=' . urlencode($invoice->invoice_number),
                'cancel_url' => $cancelUrl . '?invoice=' . urlencode($invoice->invoice_number),
                'client_reference_id' => $invoice->invoice_number,
                'payment_intent_data[metadata][invoice_number]' => $invoice->invoice_number,
                'line_items[0][quantity]' => 1,
                'line_items[0][price_data][currency]' => strtolower($invoice->currency),
                'line_items[0][price_data][unit_amount]' => (int) $invoice->amount_due,
                'line_items[0][price_data][product_data][name]' => 'Invoice ' . $invoice->invoice_number,
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Unable to create Stripe checkout session.');
        }
        $body = $response->json();
        $redirectUrl = (string) ($body['url'] ?? '');
        if ($redirectUrl === '') {
            throw new RuntimeException('Stripe did not return checkout URL.');
        }

        return [
            'checkout_type' => 'redirect',
            'redirect_url' => $redirectUrl,
            'payload' => [
                'provider' => 'stripe',
                'session_id' => $body['id'] ?? null,
                'invoice_number' => $invoice->invoice_number,
                'amount' => $invoice->amount_due,
                'currency' => strtolower($invoice->currency),
                'return_url' => $returnUrl,
            ],
        ];
    }

    public function refund(BillingInvoice $invoice, int $amount, ?string $reference = null): array
    {
        $secret = (string) config('billing.stripe.secret_key');
        if ($secret === '') {
            throw new RuntimeException('Stripe secret key is not configured.');
        }
        if (!$reference) {
            throw new RuntimeException('Stripe refund requires payment reference.');
        }

        $response = Http::asForm()
            ->withToken($secret)
            ->post('https://api.stripe.com/v1/refunds', [
                'payment_intent' => $reference,
                'amount' => $amount,
                'metadata[invoice_number]' => $invoice->invoice_number,
            ]);
        if ($response->failed()) {
            throw new RuntimeException('Stripe refund request failed.');
        }
        $body = $response->json();

        return [
            'reference' => $body['id'] ?? null,
            'meta' => $body,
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
        $invoiceNumber = $object['metadata']['invoice_number'] ?? ($object['client_reference_id'] ?? null);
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
