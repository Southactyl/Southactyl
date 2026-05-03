<?php

namespace Pterodactyl\Billing\Services;

use RuntimeException;
use Illuminate\Support\Facades\DB;
use Pterodactyl\Models\User;
use Pterodactyl\Billing\Models\BillingWallet;
use Pterodactyl\Billing\Models\BillingInvoice;
use Pterodactyl\Billing\Models\BillingWalletLedger;

class WalletService
{
    public function __construct(private BillingSettingsService $settings)
    {
    }

    public function getOrCreateWallet(User $user): BillingWallet
    {
        $currency = (string) $this->settings->get('currency.code', (string) config('billing.default_currency', 'EUR'));
        $targetCurrency = strtoupper($currency);

        $wallet = BillingWallet::query()->firstOrCreate(
            ['user_id' => $user->id],
            ['currency' => $targetCurrency, 'balance' => 0, 'locked_balance' => 0]
        );

        if (
            strtoupper((string) $wallet->currency) !== $targetCurrency
            && (int) $wallet->balance === 0
            && (int) $wallet->locked_balance === 0
        ) {
            $wallet->currency = $targetCurrency;
            $wallet->save();
        }

        return $wallet;
    }

    public function credit(User $user, int $amount, string $type, ?string $description = null, ?BillingInvoice $invoice = null): BillingWallet
    {
        if ($amount <= 0) {
            throw new RuntimeException('Credit amount must be positive.');
        }

        return DB::transaction(function () use ($user, $amount, $type, $description, $invoice) {
            $wallet = $this->getOrCreateWallet($user);
            $wallet = BillingWallet::query()->whereKey($wallet->id)->lockForUpdate()->firstOrFail();
            $before = (int) $wallet->balance;
            $wallet->balance = $before + $amount;
            $wallet->save();

            BillingWalletLedger::query()->create([
                'wallet_id' => $wallet->id,
                'user_id' => $user->id,
                'invoice_id' => $invoice?->id,
                'type' => $type,
                'amount' => $amount,
                'balance_before' => $before,
                'balance_after' => (int) $wallet->balance,
                'description' => $description,
            ]);

            return $wallet->fresh();
        });
    }

    public function debit(User $user, int $amount, string $type, ?string $description = null, ?BillingInvoice $invoice = null): BillingWallet
    {
        if ($amount <= 0) {
            throw new RuntimeException('Debit amount must be positive.');
        }

        return DB::transaction(function () use ($user, $amount, $type, $description, $invoice) {
            $wallet = $this->getOrCreateWallet($user);
            $wallet = BillingWallet::query()->whereKey($wallet->id)->lockForUpdate()->firstOrFail();
            $before = (int) $wallet->balance;
            $after = $before - $amount;

            if (!config('billing.wallet.allow_negative', false) && $after < 0) {
                throw new RuntimeException('Insufficient wallet balance.');
            }

            $wallet->balance = $after;
            $wallet->save();

            BillingWalletLedger::query()->create([
                'wallet_id' => $wallet->id,
                'user_id' => $user->id,
                'invoice_id' => $invoice?->id,
                'type' => $type,
                'amount' => -$amount,
                'balance_before' => $before,
                'balance_after' => (int) $wallet->balance,
                'description' => $description,
            ]);

            return $wallet->fresh();
        });
    }
}
