<?php

namespace Pterodactyl\Billing\Services;

use RuntimeException;
use Illuminate\Support\Facades\DB;
use Pterodactyl\Models\User;
use Pterodactyl\Billing\Models\BillingInvoice;
use Pterodactyl\Billing\Models\BillingTransaction;

class InvoiceService
{
    public function __construct(
        private InvoiceNumberService $invoiceNumbers,
        private WalletService $wallets,
        private BillingLifecycleService $lifecycle,
    )
    {
    }

    /** @param array<int,array{description:string,quantity:int,unit_price:int,product_id?:int|null}> $items */
    public function create(User $user, array $items, ?\DateTimeInterface $dueAt = null): BillingInvoice
    {
        return DB::transaction(function () use ($user, $items, $dueAt) {
            $subtotal = 0;
            foreach ($items as $item) {
                $subtotal += ((int) $item['quantity']) * ((int) $item['unit_price']);
            }

            $invoice = BillingInvoice::query()->create([
                'invoice_number' => $this->invoiceNumbers->next(),
                'user_id' => $user->id,
                'currency' => config('billing.default_currency'),
                'status' => 'open',
                'subtotal' => $subtotal,
                'total' => $subtotal,
                'amount_paid' => 0,
                'amount_due' => $subtotal,
                'issued_at' => now(),
                'due_at' => $dueAt ?? now()->addDays((int) config('billing.invoice_due_days', 7)),
            ]);

            foreach ($items as $item) {
                $quantity = (int) $item['quantity'];
                $unitPrice = (int) $item['unit_price'];
                $lineTotal = $quantity * $unitPrice;

                $invoice->items()->create([
                    'product_id' => $item['product_id'] ?? null,
                    'description' => $item['description'],
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'subtotal' => $lineTotal,
                    'total' => $lineTotal,
                ]);
            }

            return $invoice->fresh('items');
        });
    }

    public function markPaid(BillingInvoice $invoice, int $amount, string $gateway, ?string $reference = null, array $meta = []): BillingInvoice
    {
        if (!in_array($invoice->status, ['open', 'pending_payment', 'partially_paid'], true)) {
            throw new RuntimeException('Invoice cannot be paid in current status.');
        }

        return DB::transaction(function () use ($invoice, $amount, $gateway, $reference, $meta) {
            $invoice = $invoice->fresh();
            $paid = (int) $invoice->amount_paid + $amount;
            $due = max(0, (int) $invoice->total - $paid);

            $invoice->amount_paid = $paid;
            $invoice->amount_due = $due;
            $invoice->status = $due === 0 ? 'paid' : 'partially_paid';
            if ($due === 0) {
                $invoice->paid_at = now();
            }
            $invoice->save();

            BillingTransaction::query()->create([
                'invoice_id' => $invoice->id,
                'user_id' => $invoice->user_id,
                'type' => 'payment',
                'status' => 'succeeded',
                'gateway' => $gateway,
                'gateway_reference' => $reference,
                'currency' => $invoice->currency,
                'amount' => $amount,
                'meta' => $meta,
            ]);

            $fresh = $invoice->fresh();
            if ($due === 0) {
                $this->lifecycle->activateForPaidInvoice($fresh);
            }

            return $fresh;
        });
    }

    public function payWithWallet(BillingInvoice $invoice): BillingInvoice
    {
        $remaining = (int) $invoice->amount_due;
        if ($remaining <= 0) {
            return $invoice;
        }

        $user = $invoice->user;
        $this->wallets->debit($user, $remaining, 'invoice_payment', 'Invoice payment from wallet', $invoice);

        return $this->markPaid($invoice, $remaining, 'wallet', $invoice->invoice_number, ['source' => 'wallet']);
    }
}
