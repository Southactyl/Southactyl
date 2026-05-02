<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\Billing\Http\Controllers\Admin\BillingAdminController;

Route::prefix('/billing')->group(function () {
    Route::get('/summary', [BillingAdminController::class, 'summary']);

    Route::get('/products', [BillingAdminController::class, 'listProducts']);
    Route::post('/products', [BillingAdminController::class, 'createProduct']);
    Route::patch('/products/{product:id}', [BillingAdminController::class, 'updateProduct']);
    Route::delete('/products/{product:id}', [BillingAdminController::class, 'deleteProduct']);

    Route::get('/invoices', [BillingAdminController::class, 'listInvoices']);
    Route::post('/invoices/{invoice:id}/mark-paid', [BillingAdminController::class, 'markInvoicePaid']);

    Route::post('/wallets/{wallet:id}/credit', [BillingAdminController::class, 'walletCredit']);
    Route::post('/wallets/{wallet:id}/debit', [BillingAdminController::class, 'walletDebit']);

    Route::patch('/settings', [BillingAdminController::class, 'patchSettings']);
});