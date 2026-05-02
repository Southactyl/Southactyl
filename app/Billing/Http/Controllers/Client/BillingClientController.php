<?php

namespace Pterodactyl\Billing\Http\Controllers\Client;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Pterodactyl\Billing\Models\BillingPrice;
use Pterodactyl\Billing\Models\BillingWallet;
use Pterodactyl\Billing\Models\BillingInvoice;
use Pterodactyl\Billing\Models\BillingProduct;
use Pterodactyl\Billing\Models\BillingService;
use Pterodactyl\Billing\Services\InvoiceService;
use Pterodactyl\Billing\Models\BillingTransaction;
use Pterodactyl\Billing\Services\WalletService;
use Pterodactyl\Billing\Services\CheckoutService;
use Pterodactyl\Http\Controllers\Controller;

class BillingClientController extends Controller
{
    public function __construct(private CheckoutService $checkout, private InvoiceService $invoices, private WalletService $wallets)
    {
    }

    public function products(): JsonResponse
    {
        $products = BillingProduct::query()->where('is_active', true)->where('is_public', true)->with('prices')->get();

        return new JsonResponse(['data' => $products]);
    }

    public function product(BillingProduct $product): JsonResponse
    {
        abort_unless($product->is_active && $product->is_public, 404);

        return new JsonResponse(['data' => $product->load('prices')]);
    }

    public function checkoutRequest(Request $request): JsonResponse
    {
        $data = $request->validate([
            'price_id' => ['required', 'integer'],
            'gateway' => ['required', 'string', 'max:64'],
        ]);

        $price = BillingPrice::query()->with('product')->findOrFail($data['price_id']);
        $result = $this->checkout->checkout($request->user(), $price, $data['gateway']);

        return new JsonResponse(['data' => $result], 201);
    }

    public function invoices(Request $request): JsonResponse
    {
        return new JsonResponse([
            'data' => BillingInvoice::query()->where('user_id', $request->user()->id)->with('items')->latest('id')->paginate(25),
        ]);
    }

    public function invoice(Request $request, BillingInvoice $invoice): JsonResponse
    {
        $this->authorize('view', $invoice);

        return new JsonResponse(['data' => $invoice->load('items')]);
    }

    public function payInvoice(Request $request, BillingInvoice $invoice): JsonResponse
    {
        $this->authorize('pay', $invoice);

        $paid = $this->invoices->payWithWallet($invoice);

        return new JsonResponse(['data' => $paid]);
    }

    public function wallet(Request $request): JsonResponse
    {
        $wallet = BillingWallet::query()->firstWhere('user_id', $request->user()->id);

        return new JsonResponse(['data' => $wallet]);
    }

    public function topup(Request $request): JsonResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:' . (int) config('billing.wallet.min_topup'), 'max:' . (int) config('billing.wallet.max_topup')],
        ]);

        $wallet = $this->wallets->credit($request->user(), (int) $data['amount'], 'topup_manual', 'Manual wallet top-up');

        return new JsonResponse(['data' => $wallet]);
    }

    public function services(Request $request): JsonResponse
    {
        return new JsonResponse([
            'data' => BillingService::query()->where('user_id', $request->user()->id)->latest('id')->paginate(25),
        ]);
    }

    public function service(Request $request, BillingService $service): JsonResponse
    {
        $this->authorize('view', $service);

        return new JsonResponse(['data' => $service]);
    }

    public function transactions(Request $request): JsonResponse
    {
        return new JsonResponse([
            'data' => BillingTransaction::query()->where('user_id', $request->user()->id)->latest('id')->paginate(25),
        ]);
    }
}
