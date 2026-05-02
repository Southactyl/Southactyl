<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\Billing\Http\Controllers\Client\BillingClientController;

Route::prefix('/billing')->group(function () {
    Route::get('/products', [BillingClientController::class, 'products']);
    Route::get('/products/{product:id}', [BillingClientController::class, 'product']);
    Route::post('/checkout', [BillingClientController::class, 'checkoutRequest']);

    Route::get('/services', [BillingClientController::class, 'services']);
    Route::get('/services/{service:id}', [BillingClientController::class, 'service']);

    Route::get('/invoices', [BillingClientController::class, 'invoices']);
    Route::get('/invoices/{invoice:id}', [BillingClientController::class, 'invoice']);
    Route::post('/invoices/{invoice:id}/pay', [BillingClientController::class, 'payInvoice']);

    Route::get('/wallet', [BillingClientController::class, 'wallet']);
    Route::post('/wallet/topup', [BillingClientController::class, 'topup']);

    Route::get('/transactions', [BillingClientController::class, 'transactions']);
});