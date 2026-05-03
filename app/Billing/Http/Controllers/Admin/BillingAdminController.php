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
use Symfony\Component\HttpFoundation\StreamedResponse;
use Pterodactyl\Billing\Services\BillingAuditService;
use Pterodactyl\Billing\Services\BillingLifecycleService;
use Pterodactyl\Billing\Services\BillingRevenueService;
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
        private BillingRevenueService $revenue,
    ) {
    }

    public function summary(ReadBillingRequest $request): JsonResponse
    {
        $metrics = $this->revenue->metrics();

        return new JsonResponse(['data' => [
            'products' => BillingProduct::query()->count(),
            'services' => BillingService::query()->count(),
            'open_invoices' => BillingInvoice::query()->whereIn('status', ['open', 'pending_payment', 'partially_paid'])->count(),
            'wallet_liability' => $metrics['wallet_liabilities'],
            'gross_revenue' => $metrics['gross_revenue'],
            'refund_total' => $metrics['refunds'],
            'net_revenue' => $metrics['net_revenue'],
        ]]);
    }

    public function settings(ReadBillingRequest $request): JsonResponse
    {
        $defaults = $this->settingsDefaults();
        $settings = [];
        foreach ($defaults as $key => $default) {
            $settings[$key] = $this->settings->get($key, $default);
        }

        return new JsonResponse(['data' => [
            'settings' => $settings,
            'currency_locked' => $this->currencyLocked(),
        ]]);
    }

    public function revenueMetrics(ReadBillingRequest $request): JsonResponse
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        return new JsonResponse(['data' => $this->revenue->metrics($data['from'] ?? null, $data['to'] ?? null)]);
    }

    public function exportRevenue(ReadBillingRequest $request): StreamedResponse
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);
        $metrics = $this->revenue->metrics($data['from'] ?? null, $data['to'] ?? null);

        $filename = 'billing-revenue-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($metrics) {
            $out = fopen('php://output', 'wb');
            fputcsv($out, ['metric', 'value']);
            foreach ($metrics as $metric => $value) {
                fputcsv($out, [$metric, (string) $value]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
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

        $data['currency'] = strtoupper((string) $this->settings->get('currency.code', (string) config('billing.default_currency', 'EUR')));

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
            $price->currency = strtoupper((string) $this->settings->get('currency.code', (string) config('billing.default_currency', 'EUR')));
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

        $service = $this->lifecycle->attachServer($service, (int) $data['server_id']);

        $this->audit->log('service.attach_server', $request->user(), $service, $data['reason'], ['server_id' => (int) $data['server_id']], $request);

        return new JsonResponse(['data' => $service]);
    }

    public function listWebhooks(ReadBillingRequest $request): JsonResponse
    {
        return new JsonResponse(['data' => BillingWebhookEvent::query()->latest('id')->paginate(50)]);
    }

    public function retryWebhook(WriteBillingRequest $request, BillingWebhookEvent $event): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $processed = $this->webhooks->process($event->gateway, (array) ($event->headers ?? []), (string) $event->payload);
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
        $allowed = $this->settingsDefaults();
        $normalized = [];
        foreach ($data['settings'] as $key => $value) {
            if (!array_key_exists($key, $allowed)) {
                return new JsonResponse(['error' => "Unknown billing setting key [{$key}]."], 422);
            }
            $default = $allowed[$key];
            $cast = $this->normalizeSettingValue($key, $value, $default);
            if ($cast === null && $value !== null) {
                return new JsonResponse(['error' => "Invalid value type for setting [{$key}]."], 422);
            }
            $normalized[$key] = $cast;
        }

        if ($this->currencyLocked()) {
            $isCurrencyChange = false;
            foreach (array_keys($normalized) as $key) {
                if ($key === 'currency' || str_starts_with((string) $key, 'currency.')) {
                    $isCurrencyChange = true;
                    break;
                }
            }
            if ($isCurrencyChange) {
                return new JsonResponse(['error' => 'Currency change is locked while open invoices or non-zero wallet balances exist. Clear those first.'], 422);
            }
        }

        $this->settings->patch($normalized);

        return new JsonResponse([], 204);
    }

    private function currencyLocked(): bool
    {
        return BillingInvoice::query()->whereIn('status', ['open', 'pending_payment', 'partially_paid'])->exists()
            || BillingWallet::query()->where('balance', '!=', 0)->exists()
            || BillingWallet::query()->where('locked_balance', '!=', 0)->exists();
    }

    /** @return array<string, mixed> */
    private function settingsDefaults(): array
    {
        return [
            'billing.enabled' => (bool) config('billing.enabled', false),
            'billing.maintenance_mode' => false,
            'billing.store_public' => true,
            'billing.invoice_contact_email' => '',
            'currency.code' => (string) config('billing.default_currency', 'EUR'),
            'currency.symbol' => 'EUR',
            'currency.decimals' => 2,
            'currency.symbol_position' => 'prefix',
            'currency.thousands_separator' => ',',
            'currency.decimal_separator' => '.',
            'behavior.credits' => true,
            'behavior.invoices' => true,
            'behavior.one_time' => true,
            'behavior.recurring' => false,
            'wallet.min_topup' => (int) config('billing.wallet.min_topup', 500),
            'wallet.max_topup' => (int) config('billing.wallet.max_topup', 500000),
            'wallet.low_balance_warning' => 1000,
            'wallet.auto_pay' => (bool) config('billing.wallet.auto_pay', true),
            'wallet.allow_negative' => (bool) config('billing.wallet.allow_negative', false),
            'invoices.prefix' => (string) config('billing.invoice_prefix', 'INV'),
            'invoices.due_days' => (int) config('billing.invoice_due_days', 7),
            'invoices.pdf_enabled' => true,
            'services.grace_days' => (int) config('billing.grace_days', 3),
            'services.suspend_after_days' => (int) config('billing.grace_days', 3),
            'services.terminate_after_days' => (int) config('billing.termination_days', 14),
            'security.require_reason_for_dangerous_actions' => true,
        ];
    }

    private function normalizeSettingValue(string $key, mixed $value, mixed $default): mixed
    {
        if (is_bool($default)) {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        }
        if (is_int($default)) {
            return is_numeric($value) ? (int) $value : null;
        }
        if (is_string($default)) {
            if ($value === null) {
                return '';
            }

            return is_scalar($value) ? (string) $value : null;
        }

        return $value;
    }
}
