<?php

namespace Pterodactyl\Tests\Integration\Billing;

use Pterodactyl\Models\User;
use Pterodactyl\Billing\Models\BillingInvoice;
use Pterodactyl\Billing\Models\BillingProduct;
use Pterodactyl\Billing\Models\BillingWebhookEvent;
use Pterodactyl\Billing\Services\InvoiceService;
use Pterodactyl\Billing\Services\WebhookEventService;
use Pterodactyl\Tests\Integration\IntegrationTestCase;

class WebhookIdempotencyTest extends IntegrationTestCase
{
    public function test_duplicate_webhook_does_not_double_pay_invoice(): void
    {
        $user = User::factory()->create();
        $product = BillingProduct::query()->create([
            'type' => 'service',
            'slug' => 'webhook-idempotency-product',
            'name' => 'Webhook Product',
            'is_public' => true,
            'is_active' => true,
        ]);

        $invoice = app()->make(InvoiceService::class)->create($user, [[
            'description' => 'Test',
            'quantity' => 1,
            'unit_price' => 1000,
            'product_id' => $product->id,
        ]]);

        $payload = [
            'event_id' => 'evt_test_idempotent',
            'status' => 'succeeded',
            'invoice_number' => $invoice->invoice_number,
            'amount' => 1000,
            'currency' => 'EUR',
        ];

        $service = app()->make(WebhookEventService::class);
        $service->process('manual', [], $payload);
        $service->process('manual', [], $payload);

        $fresh = BillingInvoice::query()->findOrFail($invoice->id);
        $this->assertSame('paid', $fresh->status);
        $this->assertSame(1000, (int) $fresh->amount_paid);

        $this->assertDatabaseCount('billing_webhook_events', 1);
        $this->assertDatabaseHas('billing_webhook_events', ['gateway' => 'manual', 'event_id' => 'evt_test_idempotent']);
    }
}