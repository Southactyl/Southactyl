<?php

namespace Pterodactyl\Http\Controllers\Admin\Billing;

use Illuminate\View\View;
use Pterodactyl\Billing\Models\BillingInvoice;
use Pterodactyl\Billing\Models\BillingProduct;
use Pterodactyl\Billing\Models\BillingWallet;
use Pterodactyl\Billing\Models\BillingService;
use Pterodactyl\Billing\Models\BillingTransaction;
use Pterodactyl\Billing\Models\BillingGateway;
use Pterodactyl\Billing\Models\BillingWebhookEvent;
use Pterodactyl\Billing\Models\BillingAuditLog;
use Pterodactyl\Http\Controllers\Controller;

class BillingController extends Controller
{
    public function index(): View
    {
        return view('admin.billing.index', [
            'productsCount' => BillingProduct::query()->count(),
            'openInvoices' => BillingInvoice::query()->whereIn('status', ['open', 'pending_payment', 'partially_paid'])->count(),
            'walletLiability' => (int) BillingWallet::query()->sum('balance'),
        ]);
    }

    public function products(): View
    {
        return view('admin.billing.products', [
            'products' => BillingProduct::query()->with('prices')->latest('id')->paginate(25),
        ]);
    }

    public function invoices(): View
    {
        return view('admin.billing.invoices', [
            'invoices' => BillingInvoice::query()->with('user')->latest('id')->paginate(25),
        ]);
    }

    public function wallets(): View
    {
        return view('admin.billing.wallets', [
            'wallets' => BillingWallet::query()->with('user')->latest('id')->paginate(25),
        ]);
    }

    public function settings(): View
    {
        return view('admin.billing.settings');
    }

    public function services(): View
    {
        return view('admin.billing.services', [
            'services' => BillingService::query()->with(['product', 'user'])->latest('id')->paginate(25),
        ]);
    }

    public function service(BillingService $service): View
    {
        return view('admin.billing.service', [
            'service' => $service->load(['product', 'price', 'user']),
        ]);
    }

    public function transactions(): View
    {
        return view('admin.billing.transactions', [
            'transactions' => BillingTransaction::query()->with(['invoice'])->latest('id')->paginate(25),
        ]);
    }

    public function gateways(): View
    {
        return view('admin.billing.gateways', [
            'gateways' => BillingGateway::query()->latest('id')->paginate(25),
        ]);
    }

    public function webhooks(): View
    {
        return view('admin.billing.webhooks', [
            'events' => BillingWebhookEvent::query()->latest('id')->paginate(25),
        ]);
    }

    public function webhook(BillingWebhookEvent $event): View
    {
        return view('admin.billing.webhook', [
            'event' => $event,
            'prettyPayload' => json_encode(json_decode((string) $event->payload, true), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: $event->payload,
        ]);
    }

    public function audit(): View
    {
        return view('admin.billing.audit', [
            'logs' => BillingAuditLog::query()->latest('id')->paginate(25),
        ]);
    }

    public function revenue(): View
    {
        $gross = (int) BillingTransaction::query()->where('type', 'payment')->where('status', 'succeeded')->sum('amount');
        $refunds = (int) BillingTransaction::query()->where('type', 'refund')->where('status', 'succeeded')->sum('amount');
        $fees = (int) BillingTransaction::query()->where('status', 'succeeded')->sum('fee_amount');
        $walletLiability = (int) BillingWallet::query()->sum('balance');

        return view('admin.billing.revenue', [
            'gross' => $gross,
            'net' => $gross - $refunds - $fees,
            'refunds' => $refunds,
            'fees' => $fees,
            'walletLiability' => $walletLiability,
        ]);
    }
}
