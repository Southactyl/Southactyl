<?php

namespace Pterodactyl\Billing\Services;

use RuntimeException;
use Illuminate\Support\Facades\DB;
use Pterodactyl\Models\User;
use Pterodactyl\Billing\Enums\InvoiceStatus;
use Pterodactyl\Billing\Models\BillingInvoice;
use Pterodactyl\Billing\Models\BillingTransaction;

class InvoiceService
{
    public function __construct(
        private InvoiceNumberService $invoiceNumbers,
        private WalletService $wallets,
        private BillingLifecycleService $lifecycle,
        private BillingSettingsService $settings,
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
                'currency' => strtoupper((string) $this->settings->get('currency.code', (string) config('billing.default_currency', 'EUR'))),
                'status' => InvoiceStatus::Open->value,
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
        if (!InvoiceStatus::from((string) $invoice->status)->isPayable()) {
            throw new RuntimeException('Invoice cannot be paid in current status.');
        }
        if ($amount <= 0) {
            throw new RuntimeException('Amount must be greater than zero.');
        }

        return DB::transaction(function () use ($invoice, $amount, $gateway, $reference, $meta) {
            $invoice = BillingInvoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $paid = (int) $invoice->amount_paid + $amount;
            $due = max(0, (int) $invoice->total - $paid);

            $invoice->amount_paid = $paid;
            $invoice->amount_due = $due;
            $invoice->status = $due === 0 ? InvoiceStatus::Paid->value : InvoiceStatus::PartiallyPaid->value;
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

            $meta = (array) ($invoice->meta ?? []);
            if ($due === 0 && (($meta['purpose'] ?? null) === 'wallet_topup') && empty($meta['wallet_credited_at'])) {
                $this->wallets->credit($invoice->user, (int) $invoice->total, 'topup_payment', 'Wallet top-up paid', $invoice);
                $meta['wallet_credited_at'] = now()->toIso8601String();
                $invoice->meta = $meta;
                $invoice->save();
            }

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

    public function markVoid(BillingInvoice $invoice): BillingInvoice
    {
        return DB::transaction(function () use ($invoice) {
            $locked = BillingInvoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            if (in_array($locked->status, [InvoiceStatus::Paid->value, InvoiceStatus::Refunded->value], true)) {
                throw new RuntimeException('Cannot void paid or refunded invoice.');
            }

            $locked->status = InvoiceStatus::Void->value;
            $locked->save();

            return $locked->fresh();
        });
    }

    public function applyRefund(BillingInvoice $invoice, int $amount, string $reason): BillingInvoice
    {
        return DB::transaction(function () use ($invoice, $amount, $reason) {
            $locked = BillingInvoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            if ((int) $locked->amount_paid < $amount) {
                throw new RuntimeException('Refund exceeds paid amount.');
            }

            $locked->amount_paid = max(0, (int) $locked->amount_paid - $amount);
            $locked->amount_due = max(0, (int) $locked->total - (int) $locked->amount_paid);
            $locked->status = ((int) $locked->amount_paid === 0) ? InvoiceStatus::Refunded->value : InvoiceStatus::PartiallyPaid->value;
            $locked->save();

            BillingTransaction::query()->create([
                'invoice_id' => $locked->id,
                'user_id' => $locked->user_id,
                'type' => 'refund',
                'status' => 'succeeded',
                'gateway' => 'admin_manual',
                'gateway_reference' => 'refund:' . $locked->invoice_number,
                'currency' => $locked->currency,
                'amount' => $amount,
                'meta' => ['reason' => $reason],
            ]);

            return $locked->fresh();
        });
    }
}
