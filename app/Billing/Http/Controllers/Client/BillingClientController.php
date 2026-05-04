<?php

namespace Pterodactyl\Billing\Http\Controllers\Client;

use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Pterodactyl\Billing\Models\BillingPrice;
use Pterodactyl\Billing\Models\BillingProfile;
use Pterodactyl\Billing\Models\BillingWallet;
use Pterodactyl\Billing\Models\BillingWalletLedger;
use Pterodactyl\Billing\Models\BillingInvoice;
use Pterodactyl\Billing\Models\BillingProduct;
use Pterodactyl\Billing\Models\BillingService;
use Pterodactyl\Billing\Models\BillingPaymentMethod;
use Pterodactyl\Billing\Models\BillingServiceChange;
use Pterodactyl\Billing\Services\InvoiceService;
use Pterodactyl\Billing\Services\PaymentService;
use Pterodactyl\Billing\Models\BillingTransaction;
use Pterodactyl\Billing\Services\WalletService;
use Pterodactyl\Billing\Services\CheckoutService;
use Pterodactyl\Billing\Services\BillingLifecycleService;
use Pterodactyl\Billing\Services\BillingSettingsService;
use Pterodactyl\Http\Controllers\Controller;

class BillingClientController extends Controller
{
    public function __construct(
        private CheckoutService $checkout,
        private InvoiceService $invoices,
        private PaymentService $payments,
        private BillingLifecycleService $lifecycle,
        private WalletService $wallets,
        private BillingSettingsService $settings,
    ) {
        $this->middleware(function (Request $request, $next) {
            $enabled = $this->settings->get('billing.enabled', (bool) config('billing.enabled', false));
            if (!$enabled) {
                return new JsonResponse(['error' => 'Billing is currently disabled.'], 503);
            }

            return $next($request);
        });
    }

    public function products(): JsonResponse
    {
        $products = BillingProduct::query()->where('is_active', true)->where('is_public', true)->with('prices')->get();

        return new JsonResponse(['data' => $products]);
    }

    public function product(BillingProduct $product): JsonResponse
    {
        abort_unless($product->is_active && $product->is_public, 404);

        return new JsonResponse(['data' => $product->load(['prices', 'serverTemplate'])]);
    }

    public function checkoutRequest(Request $request): JsonResponse
    {
        $data = $request->validate([
            'price_id' => ['required', 'integer'],
            'gateway' => ['required', 'string', 'max:64'],
        ]);

        $price = BillingPrice::query()->with('product')->findOrFail($data['price_id']);
        $result = $this->checkout->checkout($request->user(), $price, $data['gateway']);

        return new JsonResponse(['data' => ['invoice' => $result['invoice'], 'checkout' => $result['checkout']]], 201);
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

        return new JsonResponse(['data' => $invoice->load(['items'])]);
    }

    public function invoicePdf(Request $request, BillingInvoice $invoice): Response
    {
        $this->authorize('view', $invoice);

        $textLines = [
            'Invoice ' . $invoice->invoice_number,
            'Status: ' . $invoice->status,
            'Issued: ' . optional($invoice->issued_at)?->toDateTimeString(),
            'Due: ' . optional($invoice->due_at)?->toDateTimeString(),
            'Total: ' . $invoice->total . ' ' . $invoice->currency,
            'Amount Paid: ' . $invoice->amount_paid . ' ' . $invoice->currency,
            'Amount Due: ' . $invoice->amount_due . ' ' . $invoice->currency,
        ];
        $pdf = $this->buildSimplePdf($textLines);

        return new Response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="invoice-' . $invoice->invoice_number . '.pdf"',
        ]);
    }

    public function payInvoice(Request $request, BillingInvoice $invoice): JsonResponse
    {
        $this->authorize('pay', $invoice);
        $data = $request->validate([
            'method' => ['nullable', 'string', 'in:wallet,manual,stripe'],
        ]);
        $method = (string) ($data['method'] ?? 'wallet');

        if ($method === 'wallet') {
            $paid = $this->invoices->payWithWallet($invoice);

            return new JsonResponse(['data' => $paid]);
        }

        $checkout = $this->payments->createCheckout($invoice, $method);

        return new JsonResponse(['data' => ['invoice' => $invoice->fresh('items'), 'checkout' => $checkout]]);
    }

    public function wallet(Request $request): JsonResponse
    {
        $wallet = $this->wallets->getOrCreateWallet($request->user());
        $ledger = BillingWalletLedger::query()
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->limit(50)
            ->get();
        $minTopup = (int) $this->settings->get('wallet.min_topup', (int) config('billing.wallet.min_topup', 500));
        $maxTopup = (int) $this->settings->get('wallet.max_topup', (int) config('billing.wallet.max_topup', 500000));

        return new JsonResponse(['data' => [
            'wallet' => $wallet,
            'ledger' => $ledger,
            'topup' => [
                'min' => max(1, $minTopup),
                'max' => max(1, $maxTopup),
            ],
        ]]);
    }

    public function topup(Request $request): JsonResponse
    {
        $minTopup = (int) $this->settings->get('wallet.min_topup', (int) config('billing.wallet.min_topup', 500));
        $maxTopup = (int) $this->settings->get('wallet.max_topup', (int) config('billing.wallet.max_topup', 500000));
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:' . max(1, $minTopup), 'max:' . max(1, $maxTopup)],
            'gateway' => ['required', 'string', 'max:64'],
        ]);

        $invoice = $this->invoices->create($request->user(), [[
            'description' => 'Wallet top-up',
            'quantity' => 1,
            'unit_price' => (int) $data['amount'],
        ]]);
        $invoice->meta = array_merge((array) ($invoice->meta ?? []), ['purpose' => 'wallet_topup']);
        $invoice->save();

        $checkout = $this->payments->createCheckout($invoice, $data['gateway']);

        return new JsonResponse(['data' => ['invoice' => $invoice->fresh('items'), 'checkout' => $checkout]], 201);
    }

    public function services(Request $request): JsonResponse
    {
        $data = $request->validate([
            'server_id' => ['nullable', 'integer'],
        ]);
        $query = BillingService::query()->where('user_id', $request->user()->id)->with(['product', 'price'])->latest('id');
        if (!empty($data['server_id'])) {
            $query->where('server_id', (int) $data['server_id']);
        }

        return new JsonResponse([
            'data' => $query->paginate(25),
        ]);
    }

    public function service(Request $request, BillingService $service): JsonResponse
    {
        $this->authorize('view', $service);

        return new JsonResponse(['data' => $service->load(['product', 'price'])]);
    }

    public function cancelService(Request $request, BillingService $service): JsonResponse
    {
        $this->authorize('view', $service);
        $service = $this->lifecycle->cancel($service);

        return new JsonResponse(['data' => $service]);
    }

    public function renewService(Request $request, BillingService $service): JsonResponse
    {
        $this->authorize('view', $service);

        $invoice = $this->invoices->create($request->user(), [[
            'description' => 'Manual renewal for service #' . $service->id,
            'quantity' => 1,
            'unit_price' => (int) ($service->price?->amount ?? 0),
            'product_id' => $service->product_id,
        ]]);

        $service->invoice_id = $invoice->id;
        $service->save();

        return new JsonResponse(['data' => ['service' => $service->fresh(), 'invoice' => $invoice]]);
    }

    public function upgradeService(Request $request, BillingService $service): JsonResponse
    {
        $this->authorize('view', $service);
        $data = $request->validate([
            'to_price_id' => ['required', 'integer', 'exists:billing_prices,id'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $change = BillingServiceChange::query()->create([
            'service_id' => $service->id,
            'type' => 'upgrade',
            'status' => 'pending',
            'from_snapshot' => ['price_id' => $service->price_id],
            'to_snapshot' => ['price_id' => (int) $data['to_price_id']],
            'reason' => $data['reason'] ?? null,
        ]);

        return new JsonResponse(['data' => $change], 201);
    }

    public function transactions(Request $request): JsonResponse
    {
        return new JsonResponse([
            'data' => BillingTransaction::query()->where('user_id', $request->user()->id)->latest('id')->paginate(25),
        ]);
    }

    public function paymentMethods(Request $request): JsonResponse
    {
        return new JsonResponse([
            'data' => BillingPaymentMethod::query()->where('user_id', $request->user()->id)->latest('id')->get(),
        ]);
    }

    public function storePaymentMethod(Request $request): JsonResponse
    {
        $data = $request->validate([
            'gateway' => ['required', 'string', 'max:64'],
            'gateway_method_id' => ['required', 'string', 'max:191'],
            'brand' => ['nullable', 'string', 'max:64'],
            'last4' => ['nullable', 'digits:4'],
            'expiry_month' => ['nullable', 'digits_between:1,2'],
            'expiry_year' => ['nullable', 'digits:4'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        $data['gateway'] = strtolower((string) $data['gateway']);
        if (!empty($data['is_default'])) {
            BillingPaymentMethod::query()->where('user_id', $request->user()->id)->update(['is_default' => false]);
        }

        $method = BillingPaymentMethod::query()->create(array_merge($data, ['user_id' => $request->user()->id]));

        return new JsonResponse(['data' => $method], 201);
    }

    public function deletePaymentMethod(Request $request, BillingPaymentMethod $method): JsonResponse
    {
        abort_unless((int) $method->user_id === (int) $request->user()->id, 404);
        $wasDefault = (bool) $method->is_default;
        $method->delete();
        if ($wasDefault) {
            $replacement = BillingPaymentMethod::query()
                ->where('user_id', $request->user()->id)
                ->latest('id')
                ->first();
            if ($replacement && !$replacement->is_default) {
                $replacement->is_default = true;
                $replacement->save();
            }
        }

        return new JsonResponse([], 204);
    }

    public function profile(Request $request): JsonResponse
    {
        $profile = BillingProfile::query()->firstWhere('user_id', $request->user()->id);
        if ($profile) {
            $meta = (array) ($profile->meta ?? []);
            $profile->setAttribute('contact_first_name', $meta['contact_first_name'] ?? null);
            $profile->setAttribute('contact_last_name', $meta['contact_last_name'] ?? null);
            $profile->setAttribute('phone', $meta['phone'] ?? null);
        }

        return new JsonResponse(['data' => $profile]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $data = $request->validate([
            'company_name' => ['nullable', 'string', 'max:191'],
            'tax_id' => ['nullable', 'string', 'max:191'],
            'billing_email' => ['nullable', 'email', 'max:191'],
            'address_line1' => ['nullable', 'string', 'max:191'],
            'address_line2' => ['nullable', 'string', 'max:191'],
            'city' => ['nullable', 'string', 'max:191'],
            'state' => ['nullable', 'string', 'max:191'],
            'postcode' => ['nullable', 'string', 'max:191'],
            'country' => ['nullable', 'string', 'size:2'],
            'contact_first_name' => ['nullable', 'string', 'max:191'],
            'contact_last_name' => ['nullable', 'string', 'max:191'],
            'phone' => ['nullable', 'string', 'max:32'],
        ]);

        $country = isset($data['country']) && is_string($data['country']) ? strtoupper($data['country']) : null;
        $meta = [
            'contact_first_name' => $data['contact_first_name'] ?? null,
            'contact_last_name' => $data['contact_last_name'] ?? null,
            'phone' => $data['phone'] ?? null,
        ];
        unset($data['contact_first_name'], $data['contact_last_name'], $data['phone']);
        $data['country'] = $country;
        $data['meta'] = $meta;

        $profile = BillingProfile::query()->updateOrCreate(
            ['user_id' => $request->user()->id],
            $data
        );
        $metaOut = (array) ($profile->meta ?? []);
        $profile->setAttribute('contact_first_name', $metaOut['contact_first_name'] ?? null);
        $profile->setAttribute('contact_last_name', $metaOut['contact_last_name'] ?? null);
        $profile->setAttribute('phone', $metaOut['phone'] ?? null);

        return new JsonResponse(['data' => $profile]);
    }

    public function addressSuggestions(Request $request): JsonResponse
    {
        $data = $request->validate([
            'query' => ['required', 'string', 'min:5', 'max:191'],
        ]);
        $query = trim((string) $data['query']);
        $cacheKey = 'billing.address_suggestions.' . sha1($query);

        $mapped = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($query) {
            $response = Http::timeout(8)
                ->acceptJson()
                ->withHeaders([
                    'User-Agent' => (string) config('app.url', 'panel') . ' billing-address-lookup',
                ])
                ->get('https://nominatim.openstreetmap.org/search', [
                    'format' => 'jsonv2',
                    'addressdetails' => 1,
                    'limit' => 8,
                    'q' => $query,
                ]);

            if (!$response->ok()) {
                return [];
            }

            return collect($response->json())
                ->map(function (array $item): array {
                    $address = (array) ($item['address'] ?? []);
                    $line1 = trim(implode(' ', array_filter([
                        $address['house_number'] ?? null,
                        $address['road'] ?? ($address['pedestrian'] ?? ($address['cycleway'] ?? null)),
                    ])));

                    return [
                        'label' => (string) ($item['display_name'] ?? $line1),
                        'line1' => $line1 ?: (string) ($item['name'] ?? ''),
                        'city' => (string) ($address['city'] ?? ($address['town'] ?? ($address['village'] ?? ($address['municipality'] ?? '')))),
                        'state' => (string) ($address['state'] ?? ($address['county'] ?? '')),
                        'postcode' => (string) ($address['postcode'] ?? ''),
                        'country' => strtoupper((string) ($address['country_code'] ?? '')),
                    ];
                })
                ->filter(fn (array $row) => $row['label'] !== '')
                ->values()
                ->all();
        });

        return new JsonResponse(['data' => $mapped]);
    }

    /** @param string[] $lines */
    private function buildSimplePdf(array $lines): string
    {
        $escaped = array_map(static fn ($line) => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line), $lines);
        $contentStream = "BT\n/F1 12 Tf\n50 780 Td\n";
        foreach ($escaped as $line) {
            $contentStream .= '(' . $line . ") Tj\n0 -18 Td\n";
        }
        $contentStream .= "ET\n";

        $objects = [];
        $objects[] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
        $objects[] = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
        $objects[] = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>\nendobj\n";
        $objects[] = "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";
        $objects[] = "5 0 obj\n<< /Length " . strlen($contentStream) . " >>\nstream\n" . $contentStream . "endstream\nendobj\n";

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $object) {
            $offsets[] = strlen($pdf);
            $pdf .= $object;
        }

        $xrefPosition = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= str_pad((string) $offsets[$i], 10, '0', STR_PAD_LEFT) . " 00000 n \n";
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n" . $xrefPosition . "\n%%EOF";

        return $pdf;
    }
}
