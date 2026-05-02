<?php

namespace Pterodactyl\Billing\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Pterodactyl\Billing\Models\BillingInvoice;
use Pterodactyl\Billing\Models\BillingProduct;
use Pterodactyl\Billing\Models\BillingWallet;
use Pterodactyl\Billing\Models\BillingService;
use Pterodactyl\Http\Requests\Api\Application\Billing\ReadBillingRequest;
use Pterodactyl\Http\Requests\Api\Application\Billing\WriteBillingRequest;
use Pterodactyl\Billing\Services\InvoiceService;
use Pterodactyl\Billing\Services\WalletService;
use Pterodactyl\Billing\Services\BillingSettingsService;
use Pterodactyl\Billing\Models\BillingTransaction;
use Pterodactyl\Http\Controllers\Controller;

class BillingAdminController extends Controller
{
    public function __construct(
        private BillingSettingsService $settings,
        private WalletService $wallets,
        private InvoiceService $invoices,
    ) {
    }

    public function summary(ReadBillingRequest $request): JsonResponse
    {
        $gross = (int) BillingTransaction::query()->where('type', 'payment')->where('status', 'succeeded')->sum('amount');
        $refunds = (int) BillingTransaction::query()->where('type', 'refund')->where('status', 'succeeded')->sum('amount');

        return new JsonResponse(['data' => [
            'products' => BillingProduct::query()->count(),
            'services' => BillingService::query()->count(),
            'open_invoices' => BillingInvoice::query()->whereIn('status', ['open', 'pending_payment', 'partially_paid'])->count(),
            'wallet_liability' => (int) BillingWallet::query()->sum('balance'),
            'gross_revenue' => $gross,
            'refund_total' => $refunds,
            'net_revenue' => $gross - $refunds,
        ]]);
    }

    public function listProducts(ReadBillingRequest $request): JsonResponse
    {
        return new JsonResponse(['data' => BillingProduct::query()->with('prices')->latest('id')->paginate(50)]);
    }

    public function createProduct(WriteBillingRequest $request): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', 'string', 'max:32'],
            'slug' => ['required', 'string', 'max:191', 'unique:billing_products,slug'],
            'name' => ['required', 'string', 'max:191'],
            'description' => ['nullable', 'string'],
            'is_public' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $product = BillingProduct::query()->create($data);

        return new JsonResponse(['data' => $product], 201);
    }

    public function updateProduct(WriteBillingRequest $request, BillingProduct $product): JsonResponse
    {
        $data = $request->validate([
            'type' => ['sometimes', 'string', 'max:32'],
            'slug' => ['sometimes', 'string', 'max:191', 'unique:billing_products,slug,' . $product->id],
            'name' => ['sometimes', 'string', 'max:191'],
            'description' => ['nullable', 'string'],
            'is_public' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $product->fill($data)->save();

        return new JsonResponse(['data' => $product->fresh()]);
    }

    public function deleteProduct(WriteBillingRequest $request, BillingProduct $product): JsonResponse
    {
        $product->is_active = false;
        $product->save();

        return new JsonResponse([], 204);
    }

    public function listInvoices(ReadBillingRequest $request): JsonResponse
    {
        return new JsonResponse(['data' => BillingInvoice::query()->with('items')->latest('id')->paginate(50)]);
    }

    public function markInvoicePaid(WriteBillingRequest $request, BillingInvoice $invoice): JsonResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'reference' => ['nullable', 'string', 'max:255'],
        ]);

        $paid = $this->invoices->markPaid($invoice, (int) $data['amount'], 'admin_manual', $data['reference'] ?? null, ['manual' => true]);

        return new JsonResponse(['data' => $paid]);
    }

    public function walletCredit(WriteBillingRequest $request, BillingWallet $wallet): JsonResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $updated = $this->wallets->credit($wallet->user, (int) $data['amount'], 'admin_credit', $data['reason']);

        return new JsonResponse(['data' => $updated]);
    }

    public function walletDebit(WriteBillingRequest $request, BillingWallet $wallet): JsonResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $updated = $this->wallets->debit($wallet->user, (int) $data['amount'], 'admin_debit', $data['reason']);

        return new JsonResponse(['data' => $updated]);
    }

    public function patchSettings(WriteBillingRequest $request): JsonResponse
    {
        $data = $request->validate([
            'settings' => ['required', 'array'],
        ]);

        $this->settings->patch($data['settings']);

        return new JsonResponse([], 204);
    }
}
