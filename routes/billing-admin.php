<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\Billing\Http\Controllers\Admin\BillingAdminController;

Route::prefix('/billing')->group(function () {
    Route::get('/summary', [BillingAdminController::class, 'summary']);
    Route::get('/revenue/metrics', [BillingAdminController::class, 'revenueMetrics']);
    Route::get('/revenue/export', [BillingAdminController::class, 'exportRevenue']);

    Route::get('/products', [BillingAdminController::class, 'listProducts']);
    Route::post('/products', [BillingAdminController::class, 'createProduct']);
    Route::patch('/products/{product:id}', [BillingAdminController::class, 'updateProduct']);
    Route::delete('/products/{product:id}', [BillingAdminController::class, 'deleteProduct']);
    Route::get('/prices', [BillingAdminController::class, 'listPrices']);
    Route::post('/prices', [BillingAdminController::class, 'createPrice']);
    Route::patch('/prices/{price:id}', [BillingAdminController::class, 'updatePrice']);
    Route::delete('/prices/{price:id}', [BillingAdminController::class, 'deletePrice']);
    Route::post('/products/{product:id}/server-template', [BillingAdminController::class, 'upsertServerTemplate']);

    Route::get('/invoices', [BillingAdminController::class, 'listInvoices']);
    Route::post('/invoices/{invoice:id}/mark-paid', [BillingAdminController::class, 'markInvoicePaid']);
    Route::post('/invoices/{invoice:id}/void', [BillingAdminController::class, 'voidInvoice']);

    Route::post('/wallets/{wallet:id}/credit', [BillingAdminController::class, 'walletCredit']);
    Route::post('/wallets/{wallet:id}/debit', [BillingAdminController::class, 'walletDebit']);

    Route::get('/transactions', [BillingAdminController::class, 'listTransactions']);
    Route::post('/transactions/{transaction:id}/refund', [BillingAdminController::class, 'refundTransaction']);
    Route::get('/services', [BillingAdminController::class, 'listServices']);
    Route::post('/services/{service:id}/suspend', [BillingAdminController::class, 'suspendService']);
    Route::post('/services/{service:id}/unsuspend', [BillingAdminController::class, 'unsuspendService']);
    Route::post('/services/{service:id}/terminate', [BillingAdminController::class, 'terminateService']);
    Route::post('/services/{service:id}/retry-provisioning', [BillingAdminController::class, 'retryProvisioning']);
    Route::post('/services/{service:id}/attach-server', [BillingAdminController::class, 'attachServer']);
    Route::get('/webhooks', [BillingAdminController::class, 'listWebhooks']);
    Route::post('/webhooks/{event:id}/retry', [BillingAdminController::class, 'retryWebhook']);
    Route::get('/audit', [BillingAdminController::class, 'auditLogs']);
    Route::get('/gateways', [BillingAdminController::class, 'listGateways']);
    Route::patch('/gateways/{gateway:id}', [BillingAdminController::class, 'updateGateway']);

    Route::get('/settings', [BillingAdminController::class, 'settings']);
    Route::patch('/settings', [BillingAdminController::class, 'patchSettings']);
});
