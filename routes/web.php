<?php

use App\Http\Controllers\Admin\ApiLogController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\BulkEmailController;
use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DisputeController;
use App\Http\Controllers\Admin\EmailTemplateController;
use App\Http\Controllers\Admin\FeeController;
use App\Http\Controllers\Admin\KycController as AdminKycController;
use App\Http\Controllers\Admin\MerchantController as AdminMerchantController;
use App\Http\Controllers\Admin\NarrationBlacklistController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\ProviderController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SearchController;
use App\Http\Controllers\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\Admin\SystemLogController;
use App\Http\Controllers\Admin\TransactionController as AdminTransactionController;
use App\Http\Controllers\Admin\VirtualAccountController as AdminVirtualAccountController;
use App\Http\Controllers\Admin\WebhookController;
use App\Http\Controllers\Admin\WithdrawalController as AdminWithdrawalController;
use App\Http\Controllers\Merchant\ApiKeyController;
use App\Http\Controllers\Merchant\AuthController;
use App\Http\Controllers\Merchant\BankController;
use App\Http\Controllers\Merchant\DashboardController;
use App\Http\Controllers\Merchant\ExportController;
use App\Http\Controllers\Merchant\KycController;
use App\Http\Controllers\Merchant\SettingsController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

// Landing
Route::get('/', fn() => view('home'));

// Public informational pages
Route::get('/products', [PageController::class, 'products'])->name('pages.products');
Route::get('/developers', [PageController::class, 'developers'])->name('pages.developers');
Route::get('/pricing', [PageController::class, 'pricing'])->name('pages.pricing');
Route::get('/documentation', [PageController::class, 'showLegalPage'])->defaults('slug', 'documentation')->name('pages.documentation');
Route::get('/company', [PageController::class, 'company'])->name('pages.company');

// Legal pages (dynamic from database)
Route::get('/terms-of-service', [PageController::class, 'showLegalPage'])->defaults('slug', 'terms-of-service')->name('pages.terms');
Route::get('/privacy-policy', [PageController::class, 'showLegalPage'])->defaults('slug', 'privacy-policy')->name('pages.privacy');
Route::get('/cookie-policy', [PageController::class, 'showLegalPage'])->defaults('slug', 'cookie-policy')->name('pages.cookie-policy');
Route::get('/aml-policy', [PageController::class, 'showLegalPage'])->defaults('slug', 'aml-policy')->name('pages.aml-policy');
Route::get('/compliance', [PageController::class, 'showLegalPage'])->defaults('slug', 'compliance')->name('pages.compliance');

// Email Verification (accessible without full auth middleware)
Route::get('/email/verify/{token}', [AuthController::class, 'verifyEmail'])->name('merchant.email.verify');

// Merchant Auth
Route::middleware('guest:merchant')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

// Merchant Dashboard
Route::middleware('auth:merchant')->prefix('merchant')->name('merchant.')->group(function () {
    // === Routes accessible WITHOUT email verification ===
    // (Email verification flow + logout only)
    Route::get('/email/verify', [AuthController::class, 'showVerificationNotice'])->name('email.verify.notice');
    Route::post('/email/verify/resend', [AuthController::class, 'resendVerification'])->name('email.verify.resend');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // === Routes requiring VERIFIED EMAIL ===
    Route::middleware('verified.email')->group(function () {
        // KYC (accessible without KYC approval - this is where they submit KYC)
        Route::get('/kyc', [KycController::class, 'create'])->name('kyc.create');
        Route::post('/kyc', [KycController::class, 'store'])->name('kyc.store');

        // Dashboard (accessible without KYC - shows status/pending message)
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Notifications (accessible without KYC - they need to see notifications)
        Route::get('/notifications/recent', [\App\Http\Controllers\Merchant\NotificationController::class, 'recent'])->name('notifications.recent');
        Route::post('/notifications/{id}/read', [\App\Http\Controllers\Merchant\NotificationController::class, 'markAsRead'])->name('notifications.read');
        Route::post('/notifications/read-all', [\App\Http\Controllers\Merchant\NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

        // Settings (accessible without KYC - they may need to update profile)
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings');
        Route::put('/settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile');
        Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password');

        // Bank account verification (accessible without KYC - needed during KYC submission)
        Route::get('/verify-bank-account', [DashboardController::class, 'verifyBankAccount'])->name('verify-bank-account');

        // Bank list endpoint (accessible without KYC - needed during KYC submission and withdrawals)
        Route::get('/banks', [BankController::class, 'index'])->name('banks');

        // === Routes requiring VERIFIED EMAIL + APPROVED KYC ===
        Route::middleware('verified.kyc')->group(function () {

            // Transactions
            Route::get('/transactions', [DashboardController::class, 'transactions'])->name('transactions');
            Route::get('/transactions/{transaction}', [DashboardController::class, 'transactionDetail'])->name('transactions.show');

            // Virtual Accounts
            Route::get('/virtual-accounts', [DashboardController::class, 'virtualAccounts'])->name('virtual-accounts');
            Route::get('/virtual-accounts/{account}', [DashboardController::class, 'virtualAccountDetail'])->name('virtual-accounts.show');
            Route::post('/virtual-accounts', [DashboardController::class, 'createVirtualAccount'])->name('virtual-accounts.store');

            // Customers
            Route::get('/customers', [DashboardController::class, 'customers'])->name('customers');
            Route::post('/customers', [DashboardController::class, 'storeCustomer'])->name('customers.store');
            Route::get('/customers/{customer:slug}', [DashboardController::class, 'customerDetail'])->name('customers.show');
            Route::put('/customers/{customer:slug}', [DashboardController::class, 'updateCustomer'])->name('customers.update');
            Route::post('/customers/{customer:slug}/create-account', [DashboardController::class, 'createVirtualAccountForCustomer'])->name('customers.create-account');

            // Withdrawals
            Route::get('/withdrawals', [DashboardController::class, 'withdrawals'])->name('withdrawals');
            Route::post('/withdrawals', [DashboardController::class, 'storeWithdrawal'])->name('withdrawals.store');

            // API Keys
            Route::get('/api-keys', [ApiKeyController::class, 'index'])->name('api-keys');
            Route::post('/api-keys/generate', [ApiKeyController::class, 'generate'])->name('api-keys.generate');
            Route::post('/api-keys/{apiKey}/revoke', [ApiKeyController::class, 'revoke'])->name('api-keys.revoke');
            Route::post('/api-keys/{apiKey}/regenerate', [ApiKeyController::class, 'regenerate'])->name('api-keys.regenerate');

            // Webhook Logs
            Route::get('/webhook-logs', [DashboardController::class, 'webhookLogs'])->name('webhook-logs');
            Route::get('/webhook-logs/{webhookLog}', [DashboardController::class, 'webhookLogDetail'])->name('webhook-logs.show');
            Route::post('/webhook-logs/{webhookLog}/retry', [DashboardController::class, 'retryWebhook'])->name('webhook-logs.retry');

            // API Logs
            Route::get('/api-logs', [DashboardController::class, 'apiLogs'])->name('api-logs');
            Route::get('/api-logs/{apiLog}', [DashboardController::class, 'apiLogDetail'])->name('api-logs.show');

            // Reports
            Route::get('/reports', [DashboardController::class, 'reports'])->name('reports');

            // Analytics and Monitoring (JSON endpoints)
            Route::get('/analytics', [DashboardController::class, 'analytics'])->name('analytics');
            Route::get('/fee-breakdown', [DashboardController::class, 'feeBreakdown'])->name('fee-breakdown');
            Route::get('/api-usage', [DashboardController::class, 'apiUsage'])->name('api-usage');
            Route::get('/webhook-deliveries', [DashboardController::class, 'webhookDeliveryLogs'])->name('webhook-deliveries');

            // Wallet Ledger
            Route::get('/wallet-ledger', [DashboardController::class, 'walletLedger'])->name('wallet-ledger');

            // Settings (webhook & notifications require KYC)
            Route::put('/settings/webhook', [SettingsController::class, 'updateWebhook'])->name('settings.webhook');
            Route::put('/settings/notifications', [SettingsController::class, 'updateNotifications'])->name('settings.notifications');
            Route::post('/settings/test-webhook', [SettingsController::class, 'testWebhook'])->name('settings.test-webhook');

            // Exports
            Route::get('/transactions/export', [ExportController::class, 'exportTransactions'])->name('transactions.export');
            Route::get('/customers/export', [ExportController::class, 'exportCustomers'])->name('customers.export');
            Route::get('/withdrawals/export', [ExportController::class, 'exportWithdrawals'])->name('withdrawals.export');
            Route::get('/wallet-ledger/export', [ExportController::class, 'exportWalletLedger'])->name('wallet-ledger.export');
            Route::get('/reports/download', [ExportController::class, 'downloadReport'])->name('reports.download');

            // API Docs
            Route::get('/api-docs', [DashboardController::class, 'apiDocs'])->name('api-docs');
        });
    });
});

// Admin Routes (URL prefix: /brid, route names kept as admin.*)
Route::prefix('brid')->name('admin.')->group(function () {
    // PIN gate routes (no auth required)
    Route::get('/login', [AdminAuthController::class, 'showPin'])->name('login');
    Route::post('/verify-pin', [AdminAuthController::class, 'verifyPin'])->name('verify-pin');
    Route::get('/login-form', [AdminAuthController::class, 'showLogin'])->name('login-form');

    Route::middleware('guest:admin')->group(function () {
        Route::post('/login', [AdminAuthController::class, 'login']);
    });

    Route::middleware('admin')->group(function () {
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

        // Dashboard
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/queue-health', [AdminDashboardController::class, 'queueHealth'])->name('dashboard.queue-health');

        // Merchants
        Route::get('/merchants', [AdminMerchantController::class, 'index'])->name('merchants.index');
        Route::get('/merchants/{merchant}', [AdminMerchantController::class, 'show'])->name('merchants.show');
        Route::put('/merchants/{merchant}/status', [AdminMerchantController::class, 'updateStatus'])->name('merchants.status');
        Route::put('/merchants/{merchant}/kyc-status', [AdminMerchantController::class, 'updateKycStatus'])->name('merchants.kyc-status');

        // KYC Verification
        Route::get('/kyc', [AdminKycController::class, 'index'])->name('kyc.index');
        Route::get('/kyc/{merchant}', [AdminKycController::class, 'show'])->name('kyc.show');
        Route::post('/kyc/{merchant}/approve', [AdminKycController::class, 'approve'])->name('kyc.approve');
        Route::post('/kyc/{merchant}/reject', [AdminKycController::class, 'reject'])->name('kyc.reject');

        // Customers
        Route::get('/customers', [AdminCustomerController::class, 'index'])->name('customers.index');
        Route::get('/customers/{customer}', [AdminCustomerController::class, 'show'])->name('customers.show');

        // Virtual Accounts
        Route::get('/virtual-accounts', [AdminVirtualAccountController::class, 'index'])->name('virtual-accounts.index');
        Route::get('/virtual-accounts/{virtualAccount}', [AdminVirtualAccountController::class, 'show'])->name('virtual-accounts.show');

        // Transactions
        Route::get('/transactions', [AdminTransactionController::class, 'index'])->name('transactions.index');
        Route::get('/transactions/reconciliation', [AdminTransactionController::class, 'reconciliation'])->name('transactions.reconciliation');
        Route::get('/transactions/{transaction}', [AdminTransactionController::class, 'show'])->name('transactions.show');
        Route::get('/transactions/{transaction}/receipt', [AdminTransactionController::class, 'receipt'])->name('transactions.receipt');

        // Withdrawals
        Route::get('/withdrawals', [AdminWithdrawalController::class, 'index'])->name('withdrawals.index');
        Route::post('/withdrawals/{withdrawal}/approve', [AdminWithdrawalController::class, 'approve'])->name('withdrawals.approve');
        Route::post('/withdrawals/{withdrawal}/reject', [AdminWithdrawalController::class, 'reject'])->name('withdrawals.reject');

        // Providers (resource routes)
        Route::get('/providers', [ProviderController::class, 'index'])->name('providers.index');
        Route::get('/providers/health', [ProviderController::class, 'health'])->name('providers.health');
        Route::get('/providers/create', [ProviderController::class, 'create'])->name('providers.create');
        Route::post('/providers', [ProviderController::class, 'store'])->name('providers.store');
        Route::get('/providers/{provider}/edit', [ProviderController::class, 'edit'])->name('providers.edit');
        Route::put('/providers/{provider}', [ProviderController::class, 'update'])->name('providers.update');
        Route::delete('/providers/{provider}', [ProviderController::class, 'destroy'])->name('providers.destroy');

        // Webhooks
        Route::get('/webhooks', [WebhookController::class, 'index'])->name('webhooks.index');
        Route::get('/webhooks/deliveries', [WebhookController::class, 'deliveries'])->name('webhooks.deliveries');
        Route::get('/webhooks/{webhookLog}', [WebhookController::class, 'show'])->name('webhooks.show');
        Route::post('/webhooks/{webhookLog}/retry', [WebhookController::class, 'retry'])->name('webhooks.retry');

        // Disputes & Chargebacks
        Route::get('/disputes', [DisputeController::class, 'index'])->name('disputes.index');
        Route::get('/disputes/create', [DisputeController::class, 'create'])->name('disputes.create');
        Route::post('/disputes', [DisputeController::class, 'store'])->name('disputes.store');
        Route::get('/disputes/{dispute}', [DisputeController::class, 'show'])->name('disputes.show');
        Route::put('/disputes/{dispute}', [DisputeController::class, 'update'])->name('disputes.update');

        // Fees & Charges — redirect to Settings > Platform tab (fees are managed there)
        Route::get('/fees', function () {
            return redirect()->route('admin.settings', ['tab' => 'platform'])->with('info', 'Fee configuration has been moved to Settings → Platform & Fees tab.');
        })->name('fees.index');
        Route::post('/fees', [FeeController::class, 'store'])->name('fees.store');
        Route::put('/fees/{fee}', [FeeController::class, 'update'])->name('fees.update');
        Route::delete('/fees/{fee}', [FeeController::class, 'destroy'])->name('fees.destroy');

        // Narration Blacklist
        Route::get('/narration-blacklist', [NarrationBlacklistController::class, 'index'])->name('narration-blacklist.index');
        Route::get('/narration-blacklist/search', [NarrationBlacklistController::class, 'search'])->name('narration-blacklist.search');
        Route::post('/narration-blacklist', [NarrationBlacklistController::class, 'store'])->name('narration-blacklist.store');
        Route::put('/narration-blacklist/{narrationBlacklist}', [NarrationBlacklistController::class, 'update'])->name('narration-blacklist.update');
        Route::delete('/narration-blacklist/{narrationBlacklist}', [NarrationBlacklistController::class, 'destroy'])->name('narration-blacklist.destroy');

        // Settings
        Route::get('/settings', [AdminSettingsController::class, 'index'])->name('settings');
        Route::put('/settings', [AdminSettingsController::class, 'update'])->name('settings.update');

        // Page Management
        Route::get('/pages', [\App\Http\Controllers\Admin\PageController::class, 'index'])->name('pages.index');
        Route::get('/pages/{page:slug}/edit', [\App\Http\Controllers\Admin\PageController::class, 'edit'])->name('pages.edit');
        Route::put('/pages/{page:slug}', [\App\Http\Controllers\Admin\PageController::class, 'update'])->name('pages.update');

        // API Logs
        Route::get('/api-logs', [ApiLogController::class, 'index'])->name('api-logs.index');
        Route::get('/api-logs/{apiLog}', [ApiLogController::class, 'show'])->name('api-logs.show');

        // Audit Logs
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        Route::get('/audit-logs/{auditLog}', [AuditLogController::class, 'show'])->name('audit-logs.show');

        // System Logs
        Route::get('/system-logs', [SystemLogController::class, 'index'])->name('system-logs.index');
        Route::get('/system-logs/{systemLog}', [SystemLogController::class, 'show'])->name('system-logs.show');

        // Reports
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
        Route::get('/reports/revenue', [ReportController::class, 'revenue'])->name('reports.revenue');
        Route::get('/reports/fraud-alerts', [ReportController::class, 'fraudAlerts'])->name('reports.fraud-alerts');

        // Notifications
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::get('/notifications/recent', [NotificationController::class, 'recent'])->name('notifications.recent');
        Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

        // Search
        Route::get('/search', [SearchController::class, 'search'])->name('search');

        // Legacy KYC routes (kept as aliases for backward compatibility)
        Route::get('/kyc-review', [AdminDashboardController::class, 'kycReview'])->name('kyc-review');
        Route::get('/kyc-review/{merchant}', [AdminDashboardController::class, 'kycReviewDetail'])->name('kyc-review.show');
        Route::get('/kyc-document/{merchant}/{field}', [AdminDashboardController::class, 'serveKycDocument'])->name('kyc-document');

        // Email Templates
        Route::get('/email-templates', [EmailTemplateController::class, 'index'])->name('email-templates.index');
        Route::get('/email-templates/{emailTemplate}/edit', [EmailTemplateController::class, 'edit'])->name('email-templates.edit');
        Route::put('/email-templates/{emailTemplate}', [EmailTemplateController::class, 'update'])->name('email-templates.update');

        // Bulk Email
        Route::get('/email/compose', [BulkEmailController::class, 'compose'])->name('email.compose');
        Route::post('/email/send', [BulkEmailController::class, 'send'])->name('email.send');

        // Test Email
        Route::post('/settings/test-email', [AdminSettingsController::class, 'sendTestEmail'])->name('settings.test-email');
    });
});

// Redirect old /admin/* URLs to 404 (security: don't reveal the new path)
Route::any('/admin/{any?}', function () {
    abort(404);
})->where('any', '.*');
