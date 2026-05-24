<?php

use App\Http\Controllers\Api\V1\ApiKeyController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CustomerController;
use App\Http\Controllers\Api\V1\MerchantController;
use App\Http\Controllers\Api\V1\TransactionController;
use App\Http\Controllers\Api\V1\VirtualAccountController;
use App\Http\Controllers\Api\V1\WebhookController;
use App\Http\Controllers\Api\V1\WithdrawalController;
use Illuminate\Support\Facades\Route;

// Provider Webhook endpoints (multiple paths for Flutterwave compatibility)
Route::post('/webhooks/flutterwave', [WebhookController::class, 'flutterwave']);
Route::post('/hooks/flw-notify', [WebhookController::class, 'flutterwave']);

// API v1 routes
Route::prefix('v1')->group(function () {

    // Public auth routes
    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('/reset-password', [AuthController::class, 'resetPassword']);
    });

    // Authenticated routes (Sanctum only - logout)
    Route::middleware(['auth:sanctum', 'log.api'])->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
    });

    // Merchant management routes (Sanctum only - sensitive operations)
    Route::middleware(['auth:sanctum', 'verify.merchant', 'log.api'])->group(function () {

        // Merchant profile
        Route::get('/merchant/profile', [MerchantController::class, 'profile']);
        Route::put('/merchant/profile', [MerchantController::class, 'updateProfile']);
        Route::post('/merchant/webhook', [MerchantController::class, 'updateWebhook']);

        // Merchant analytics and monitoring
        Route::get('/merchant/balance', [MerchantController::class, 'balanceOverview']);
        Route::get('/merchant/transactions', [MerchantController::class, 'transactionHistory']);
        Route::get('/merchant/virtual-accounts', [MerchantController::class, 'virtualAccountList']);
        Route::get('/merchant/withdrawals', [MerchantController::class, 'withdrawalList']);
        Route::get('/merchant/settlements', [MerchantController::class, 'settlementLogs']);
        Route::get('/merchant/webhook-deliveries', [MerchantController::class, 'webhookDeliveryLogs']);
        Route::get('/merchant/api-usage', [MerchantController::class, 'apiUsage']);
        Route::get('/merchant/fee-breakdown', [MerchantController::class, 'feeBreakdown']);
        Route::get('/merchant/analytics', [MerchantController::class, 'paymentAnalytics']);

        // API Keys
        Route::post('/api-keys/generate', [ApiKeyController::class, 'generate']);
        Route::post('/api-keys/regenerate', [ApiKeyController::class, 'regenerate']);
    });

    // Core API routes (accepts BOTH Sanctum Bearer token OR API Key + Signature)
    Route::middleware(['auth.api', 'verify.merchant', 'log.api'])->group(function () {

        // Customers
        Route::post('/customers/create', [CustomerController::class, 'store']);
        Route::get('/customers', [CustomerController::class, 'index']);
        Route::get('/customers/{id}', [CustomerController::class, 'show']);

        // Virtual Accounts
        Route::post('/virtual-accounts/create', [VirtualAccountController::class, 'store']);
        Route::get('/virtual-accounts', [VirtualAccountController::class, 'index']);
        Route::get('/virtual-accounts/{id}', [VirtualAccountController::class, 'show']);

        // Transactions
        Route::get('/transactions', [TransactionController::class, 'index']);
        Route::get('/transactions/{reference}', [TransactionController::class, 'show']);

        // Withdrawals
        Route::post('/withdrawals/create', [WithdrawalController::class, 'store']);
        Route::get('/withdrawals', [WithdrawalController::class, 'index']);
    });
});
