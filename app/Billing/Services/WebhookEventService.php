<?php

namespace Pterodactyl\Billing\Services;

use Illuminate\Support\Facades\DB;
use Pterodactyl\Billing\Models\BillingInvoice;
use Pterodactyl\Billing\Models\BillingWebhookEvent;

class WebhookEventService
{
    public function __construct(private GatewayManager $gateways, private InvoiceService $invoices)
    {
    }

    public function process(string $gateway, array $headers, string $rawPayload): BillingWebhookEvent
    {
        $driver = $this->gateways->driver($gateway);
        $payload = json_decode($rawPayload, true);
        if (!is_array($payload)) {
            $payload = [];
        }
        if (!$driver->verifyWebhookSignature($headers, $rawPayload)) {
            $event = BillingWebhookEvent::query()->create([
                'gateway' => $gateway,
                'event_id' => 'invalid-signature:' . sha1($rawPayload),
                'event_type' => $payload['type'] ?? null,
                'status' => 'failed',
                'headers' => $headers,
                'payload' => $rawPayload,
                'error_message' => 'Invalid webhook signature.',
            ]);

            return $event;
        }

        $parsed = $driver->parseWebhook($headers, $payload);

        return DB::transaction(function () use ($gateway, $payload, $headers, $parsed) {
            $event = BillingWebhookEvent::query()->firstOrCreate(
                ['gateway' => $gateway, 'event_id' => $parsed['event_id']],
                [
                    'event_type' => $parsed['event_type'],
                    'status' => 'received',
                    'headers' => $headers,
                    'payload' => $rawPayload,
                ]
            );

            if ($event->processed_at) {
                return $event;
            }

            if (($parsed['status'] ?? null) === 'succeeded' && !empty($parsed['invoice_number'])) {
                $invoice = BillingInvoice::query()->where('invoice_number', $parsed['invoice_number'])->first();
                if ($invoice) {
                    $amount = (int) ($parsed['amount'] ?? $invoice->amount_due);
                    $this->invoices->markPaid(
                        $invoice,
                        $amount,
                        $gateway,
                        $parsed['gateway_reference'] ?? $parsed['event_id'],
                        $parsed['meta'] ?? []
                    );
                }
            }

            $event->status = 'processed';
            $event->processed_at = now();
            $event->error_message = null;
            $event->save();

            return $event->fresh();
        });
    }
}
