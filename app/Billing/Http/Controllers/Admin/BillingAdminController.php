<?php

namespace Pterodactyl\Billing\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Pterodactyl\Billing\Models\BillingPrice;
use Pterodactyl\Billing\Models\BillingAuditLog;
use Pterodactyl\Billing\Models\BillingInvoice;
use Pterodactyl\Billing\Models\BillingGateway;
use Pterodactyl\Billing\Models\BillingProduct;
use Pterodactyl\Billing\Models\BillingService;
use Pterodactyl\Billing\Models\BillingWallet;
use Pterodactyl\Billing\Models\BillingWebhookEvent;
use Pterodactyl\Billing\Services\InvoiceService;
use Pterodactyl\Billing\Services\PaymentService;
use Pterodactyl\Billing\Services\WalletService;
use Pterodactyl\Billing\Services\BillingAuditService;
use Pterodactyl\Billing\Services\BillingLifecycleService;
use Pterodactyl\Billing\Services\WebhookEventService;
use Pterodactyl\Billing\Services\BillingSettingsService;
use Pterodactyl\Billing\Models\BillingTransaction;
use Pterodactyl\Billing\Models\BillingProductServerTemplate;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Http\Requests\Api\Application\Billing\ReadBillingRequest;
use Pterodactyl\Http\Requests\Api\Application\Billing\WriteBillingRequest;

class BillingAdminController extends Controller
{
    public function __construct(
        private BillingSettingsService $settings,
        private WalletService $wallets,
        private InvoiceService $invoices,
        private PaymentService $payments,
        private BillingLifecycleService $lifecycle,
        private WebhookEventService $webhooks,
        private BillingAuditService $audit,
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

    public function revenueMetrics(ReadBillingRequest $request): JsonResponse
    {
        $gross = (int) BillingTransaction::query()->where('type', 'payment')->where('status', 'succeeded')->sum('amount');
        $refunds = (int) BillingTransaction::query()->where('type', 'refund')->where('status', 'succeeded')->sum('amount');
        $fees = (int) BillingTransaction::query()->where('status', 'succeeded')->sum('fee_amount');
        $pendingRevenue = (int) BillingInvoice::query()->whereIn('status', ['open', 'pending_payment', 'partially_paid'])->sum('amount_due');
        $walletLiability = (int) BillingWallet::query()->sum('balance');

        $monthlyRecurring = (int) BillingService::query()
            ->join('billing_prices', 'billing_prices.id', '=', 'billing_services.price_id')
            ->where('billing_services.status', 'active')
            ->where('billing_prices.interval_unit', 'month')
            ->sum('billing_prices.amount');

        return new JsonResponse(['data' => [
            'gross_revenue' => $gross,
            'net_revenue' => $gross - $refunds - $fees,
            'pending_revenue' => $pendingRevenue,
            'wallet_liabilities' => $walletLiability,
            'mrr' => $monthlyRecurring,
            'arr' => $monthlyRecurring * 12,
            'refunds' => $refunds,
            'fees' => $fees,
            'chargebacks' => 0,
        ]]);
    }

    public function listProducts(ReadBillingRequest $request): JsonResponse
    {
        return new JsonResponse(['data' => BillingProduct::query()->with(['prices', 'serverTemplate'])->latest('id')->paginate(50)]);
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
        if (BillingService::query()->where('product_id', $product->id)->exists()) {
            $product->is_active = false;
            $product->save();

            return new JsonResponse(['data' => $product->fresh()]);
        }

        $product->delete();

        return new JsonResponse([], 204);
    }

    public function listPrices(ReadBillingRequest $request): JsonResponse
    {
        return new JsonResponse(['data' => BillingPrice::query()->with('product')->latest('id')->paginate(50)]);
    }

    public function createPrice(WriteBillingRequest $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:billing_products,id'],
            'amount' => ['required', 'integer', 'min:0'],
            'setup_fee' => ['nullable', 'integer', 'min:0'],
            'interval_unit' => ['nullable', 'string', 'in:day,week,month,year'],
            'interval_count' => ['nullable', 'integer', 'min:1'],
            'trial_days' => ['nullable', 'integer', 'min:0'],
            'is_default' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $data['currency'] = config('billing.default_currency');

        $price = DB::transaction(function () use ($data) {
            if (!empty($data['is_default'])) {
                BillingPrice::query()->where('product_id', $data['product_id'])->update(['is_default' => false]);
            }

            return BillingPrice::query()->create($data);
        });

        return new JsonResponse(['data' => $price], 201);
    }

    public function updatePrice(WriteBillingRequest $request, BillingPrice $price): JsonResponse
    {
        $data = $request->validate([
            'amount' => ['sometimes', 'integer', 'min:0'],
            'setup_fee' => ['sometimes', 'integer', 'min:0'],
            'interval_unit' => ['nullable', 'string', 'in:day,week,month,year'],
            'interval_count' => ['nullable', 'integer', 'min:1'],
            'trial_days' => ['nullable', 'integer', 'min:0'],
            'is_default' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($price, $data) {
            if (!empty($data['is_default'])) {
                BillingPrice::query()->where('product_id', $price->product_id)->update(['is_default' => false]);
            }

            $price->fill($data);
            $price->currency = config('billing.default_currency');
            $price->save();
        });

        return new JsonResponse(['data' => $price->fresh()]);
    }

    public function deletePrice(WriteBillingRequest $request, BillingPrice $price): JsonResponse
    {
        $price->is_active = false;
        $price->save();

        return new JsonResponse([], 204);
    }

    public function upsertServerTemplate(WriteBillingRequest $request, BillingProduct $product): JsonResponse
    {
        $data = $request->validate([
            'template' => ['required', 'array'],
        ]);

        $template = BillingProductServerTemplate::query()->updateOrCreate(
            ['product_id' => $product->id],
            ['template' => $data['template']]
        );

        return new JsonResponse(['data' => $template]);
    }

    public function listInvoices(ReadBillingRequest $request): JsonResponse
    {
        return new JsonResponse(['data' => BillingInvoice::query()->with(['items', 'user'])->latest('id')->paginate(50)]);
    }

    public function markInvoicePaid(WriteBillingRequest $request, BillingInvoice $invoice): JsonResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'reference' => ['nullable', 'string', 'max:255'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $paid = $this->invoices->markPaid($invoice, (int) $data['amount'], 'admin_manual', $data['reference'] ?? null, ['manual' => true]);
        $this->audit->log('invoice.mark_paid', $request->user(), $invoice, $data['reason'], ['amount' => (int) $data['amount']], $request);

        return new JsonResponse(['data' => $paid]);
    }

    public function voidInvoice(WriteBillingRequest $request, BillingInvoice $invoice): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $void = $this->invoices->markVoid($invoice);
        $this->audit->log('invoice.void', $request->user(), $invoice, $data['reason'], [], $request);

        return new JsonResponse(['data' => $void]);
    }

    public function walletCredit(WriteBillingRequest $request, BillingWallet $wallet): JsonResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $updated = $this->wallets->credit($wallet->user, (int) $data['amount'], 'admin_credit', $data['reason']);
        $this->audit->log('wallet.credit', $request->user(), $wallet, $data['reason'], ['amount' => (int) $data['amount']], $request);

        return new JsonResponse(['data' => $updated]);
    }

    public function walletDebit(WriteBillingRequest $request, BillingWallet $wallet): JsonResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $updated = $this->wallets->debit($wallet->user, (int) $data['amount'], 'admin_debit', $data['reason']);
        $this->audit->log('wallet.debit', $request->user(), $wallet, $data['reason'], ['amount' => (int) $data['amount']], $request);

        return new JsonResponse(['data' => $updated]);
    }

    public function listTransactions(ReadBillingRequest $request): JsonResponse
    {
        return new JsonResponse(['data' => BillingTransaction::query()->with(['invoice'])->latest('id')->paginate(50)]);
    }

    public function refundTransaction(WriteBillingRequest $request, BillingTransaction $transaction): JsonResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $invoice = $transaction->invoice;
        abort_unless($invoice, 422, 'Transaction is not linked to invoice.');

        $updated = $this->payments->recordRefund($invoice, (int) $data['amount'], $data['reason']);
        $this->audit->log('transaction.refund', $request->user(), $transaction, $data['reason'], ['amount' => (int) $data['amount']], $request);

        return new JsonResponse(['data' => $updated]);
    }

    public function listServices(ReadBillingRequest $request): JsonResponse
    {
        return new JsonResponse(['data' => BillingService::query()->with(['product', 'price'])->latest('id')->paginate(50)]);
    }

    public function suspendService(WriteBillingRequest $request, BillingService $service): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $updated = $this->lifecycle->suspend($service);
        $this->audit->log('service.suspend', $request->user(), $service, $data['reason'], [], $request);

        return new JsonResponse(['data' => $updated]);
    }

    public function unsuspendService(WriteBillingRequest $request, BillingService $service): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $updated = $this->lifecycle->unsuspend($service);
        $this->audit->log('service.unsuspend', $request->user(), $service, $data['reason'], [], $request);

        return new JsonResponse(['data' => $updated]);
    }

    public function terminateService(WriteBillingRequest $request, BillingService $service): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $updated = $this->lifecycle->terminate($service);
        $this->audit->log('service.terminate', $request->user(), $service, $data['reason'], [], $request);

        return new JsonResponse(['data' => $updated]);
    }

    public function retryProvisioning(WriteBillingRequest $request, BillingService $service): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        \Pterodactyl\Billing\Jobs\ProvisionBillingServiceJob::dispatch($service->id);
        $this->audit->log('service.retry_provisioning', $request->user(), $service, $data['reason'], [], $request);

        return new JsonResponse(['data' => ['status' => 'queued']]);
    }

    public function attachServer(WriteBillingRequest $request, BillingService $service): JsonResponse
    {
        $data = $request->validate([
            'server_id' => ['required', 'integer', 'exists:servers,id'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $service->server_id = (int) $data['server_id'];
        $service->status = 'active';
        $service->save();

        $this->audit->log('service.attach_server', $request->user(), $service, $data['reason'], ['server_id' => (int) $data['server_id']], $request);

        return new JsonResponse(['data' => $service->fresh()]);
    }

    public function listWebhooks(ReadBillingRequest $request): JsonResponse
    {
        return new JsonResponse(['data' => BillingWebhookEvent::query()->latest('id')->paginate(50)]);
    }

    public function retryWebhook(WriteBillingRequest $request, BillingWebhookEvent $event): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $payload = json_decode($event->payload, true, 512, JSON_THROW_ON_ERROR);
        $processed = $this->webhooks->process($event->gateway, (array) ($event->headers ?? []), $payload);
        $this->audit->log('webhook.retry', $request->user(), $event, $data['reason'], [], $request);

        return new JsonResponse(['data' => $processed]);
    }

    public function auditLogs(ReadBillingRequest $request): JsonResponse
    {
        return new JsonResponse(['data' => BillingAuditLog::query()->latest('id')->paginate(100)]);
    }

    public function listGateways(ReadBillingRequest $request): JsonResponse
    {
        return new JsonResponse(['data' => BillingGateway::query()->latest('id')->get()]);
    }

    public function updateGateway(WriteBillingRequest $request, BillingGateway $gateway): JsonResponse
    {
        $data = $request->validate([
            'is_enabled' => ['sometimes', 'boolean'],
            'is_test_mode' => ['sometimes', 'boolean'],
            'capabilities' => ['sometimes', 'array'],
            'config' => ['sometimes', 'array'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $gateway->fill(Arr::except($data, ['reason']))->save();
        $this->audit->log('gateway.update', $request->user(), $gateway, $data['reason'], ['fields' => array_keys($data)], $request);

        return new JsonResponse(['data' => $gateway->fresh()]);
    }

    public function patchSettings(WriteBillingRequest $request): JsonResponse
    {
        $data = $request->validate([
            'settings' => ['required', 'array'],
        ]);

        if (array_key_exists('currency', $data['settings']) && $this->currencyLocked()) {
            return new JsonResponse(['error' => 'Currency change is locked due to existing financial activity.'], 422);
        }

        $this->settings->patch($data['settings']);

        return new JsonResponse([], 204);
    }

    private function currencyLocked(): bool
    {
        return BillingInvoice::query()->whereIn('status', ['paid', 'partially_paid'])->exists()
            || BillingTransaction::query()->exists()
            || BillingService::query()->whereIn('status', ['active', 'past_due', 'suspended'])->exists()
            || BillingWallet::query()->where('balance', '!=', 0)->exists();
    }
}