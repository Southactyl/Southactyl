<?php

namespace Pterodactyl\Providers;

use Laravel\Sanctum\Sanctum;
use Pterodactyl\Models\ApiKey;
use Pterodactyl\Models\Server;
use Pterodactyl\Billing\Models\BillingInvoice;
use Pterodactyl\Billing\Models\BillingService;
use Pterodactyl\Billing\Models\BillingWallet;
use Pterodactyl\Policies\BillingInvoicePolicy;
use Pterodactyl\Policies\BillingServicePolicy;
use Pterodactyl\Policies\BillingWalletPolicy;
use Pterodactyl\Policies\ServerPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     */
    protected $policies = [
        Server::class => ServerPolicy::class,
        BillingInvoice::class => BillingInvoicePolicy::class,
        BillingService::class => BillingServicePolicy::class,
        BillingWallet::class => BillingWalletPolicy::class,
    ];

    public function boot(): void
    {
        Sanctum::usePersonalAccessTokenModel(ApiKey::class);
    }
}
