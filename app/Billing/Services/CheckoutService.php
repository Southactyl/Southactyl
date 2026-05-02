<?php

namespace Pterodactyl\Billing\Services;

use RuntimeException;
use Pterodactyl\Models\User;
use Pterodactyl\Billing\Models\BillingPrice;
use Pterodactyl\Billing\Models\BillingService;
use Pterodactyl\Billing\Enums\ServiceStatus;

class CheckoutService
{
    public function __construct(private InvoiceService $invoices, private GatewayManager $gateways)
    {
    }

    public function checkout(User $user, BillingPrice $price, string $gateway): array
    {
        if (!$price->is_active) {
            throw new RuntimeException('Selected price is inactive.');
        }

        $product = $price->product;
        if (!$product || !$product->is_active) {
            throw new RuntimeException('Selected product is inactive.');
        }
        if (!$product->is_public) {
            throw new RuntimeException('Selected product is not publicly purchasable.');
        }
        if ($product->type === 'server') {
            $template = $product->serverTemplate?->template ?? null;
            if (!$template) {
                throw new RuntimeException('Server product template is not configured.');
            }

            foreach (['name', 'allocation_id', 'egg_id', 'memory', 'disk', 'cpu'] as $required) {
                if (!array_key_exists($required, (array) $template)) {
                    throw new RuntimeException("Server template missing required field [{$required}].");
                }
            }
        }

        $amount = (int) $price->amount + (int) $price->setup_fee;
        $invoice = $this->invoices->create($user, [[
            'description' => $product->name,
            'quantity' => 1,
            'unit_price' => $amount,
            'product_id' => $product->id,
        ]]);

        $checkout = $this->gateways->driver($gateway)->createCheckout($invoice);

        BillingService::query()->create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'price_id' => $price->id,
            'invoice_id' => $invoice->id,
            'status' => ServiceStatus::Pending->value,
            'meta' => ['gateway' => $gateway],
        ]);

        return ['invoice' => $invoice->fresh('items'), 'checkout' => $checkout];
    }
}
