<?php

namespace Pterodactyl\Http\Controllers\Admin\Billing;

use Illuminate\View\View;
use Pterodactyl\Billing\Models\BillingInvoice;
use Pterodactyl\Billing\Models\BillingProduct;
use Pterodactyl\Billing\Models\BillingWallet;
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
}