<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\Billing\Http\Controllers\Webhook\BillingWebhookController;

Route::post('/billing/webhooks/{gateway}', [BillingWebhookController::class, 'handle'])
    ->middleware('throttle:billing.webhooks');
