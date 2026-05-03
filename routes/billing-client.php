<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\Billing\Http\Controllers\Client\BillingClientController;

Route::prefix('/billing')->group(function () {
    Route::get('/products', [BillingClientController::class, 'products']);
    Route::get('/products/{product:id}', [BillingClientController::class, 'product']);
    Route::post('/checkout', [BillingClientController::class, 'checkoutRequest'])->middleware('throttle:billing.checkout');

    Route::get('/services', [BillingClientController::class, 'services']);
    Route::get('/services/{service:id}', [BillingClientController::class, 'service']);
    Route::post('/services/{service:id}/cancel', [BillingClientController::class, 'cancelService']);
    Route::post('/services/{service:id}/renew', [BillingClientController::class, 'renewService']);
    Route::post('/services/{service:id}/upgrade', [BillingClientController::class, 'upgradeService']);

    Route::get('/invoices', [BillingClientController::class, 'invoices']);
    Route::get('/invoices/{invoice:id}', [BillingClientController::class, 'invoice']);
    Route::post('/invoices/{invoice:id}/pay', [BillingClientController::class, 'payInvoice'])->middleware('throttle:billing.invoice-pay');
    Route::get('/invoices/{invoice:id}/pdf', [BillingClientController::class, 'invoicePdf']);

    Route::get('/wallet', [BillingClientController::class, 'wallet']);
    Route::post('/wallet/topup', [BillingClientController::class, 'topup'])->middleware('throttle:billing.wallet-topup');

    Route::get('/transactions', [BillingClientController::class, 'transactions']);
    Route::get('/payment-methods', [BillingClientController::class, 'paymentMethods']);
    Route::post('/payment-methods', [BillingClientController::class, 'storePaymentMethod']);
    Route::delete('/payment-methods/{method:id}', [BillingClientController::class, 'deletePaymentMethod']);
    Route::get('/profile', [BillingClientController::class, 'profile']);
    Route::patch('/profile', [BillingClientController::class, 'updateProfile']);
    Route::get('/profile/address-suggestions', [BillingClientController::class, 'addressSuggestions'])->middleware('throttle:billing.profile-address');
});
