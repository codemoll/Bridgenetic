# Implementation Plan

## Overview

This plan implements improvements to all merchant dashboard pages including slug-based customer URLs, shared Blade components, export functionality, enhanced filtering/search, statistics cards, and professional features across all pages.

## Tasks

- [x] 1. Database Migrations and Model Updates
  - [x] 1.1 Create migration to add `slug` column to `customers` table (string, nullable initially, indexed)
  - [x] 1.2 Create migration to add `notification_preferences` JSON column to `merchants` table
  - [x] 1.3 Create migration to add `response_time_ms` integer column to `api_logs` table (if not present)
  - [x] 1.4 Update `Customer` model: add `slug` to fillable, add `getRouteKeyName()` returning 'slug', add boot method for auto-slug generation scoped to merchant
  - [x] 1.5 Update `Merchant` model: add `notification_preferences` to fillable and casts (as array)
  - [x] 1.6 Create `BackfillCustomerSlugs` artisan command to generate slugs for existing customers
  - [x] 1.7 Run migrations and backfill command
- [x] 2. Shared Blade Components
  - [x] 2.1 Create `resources/views/components/merchant/stats-card.blade.php` — accepts icon, label, value, change props
  - [x] 2.2 Create `resources/views/components/merchant/page-header.blade.php` — accepts title, breadcrumbs array, and action buttons slot
  - [x] 2.3 Create `resources/views/components/merchant/filter-panel.blade.php` — collapsible filter section with Alpine.js toggle
  - [x] 2.4 Create `resources/views/components/merchant/empty-state.blade.php` — accepts icon, title, message props
  - [x] 2.5 Create `resources/views/components/merchant/confirm-modal.blade.php` — Alpine.js modal with title, message, confirm/cancel buttons
  - [x] 2.6 Create `resources/views/components/merchant/export-button.blade.php` — dropdown button with CSV/PDF options
- [x] 3. Export Service and Controller
  - [x] 3.1 Create `app/Services/ExportService.php` with methods for CSV generation (streamed response) and PDF generation (using dompdf)
  - [x] 3.2 Install `barryvdh/laravel-dompdf` package via composer
  - [x] 3.3 Create `app/Http/Controllers/Merchant/ExportController.php` with methods: exportTransactions, exportCustomers, exportWithdrawals, exportWalletLedger, downloadReport
  - [x] 3.4 Add export routes to `routes/web.php` under merchant middleware group
- [x] 4. Route Updates and Customer Slug Binding
  - [x] 4.1 Update customer routes in `routes/web.php` to use `{customer:slug}` explicit binding
  - [x] 4.2 Update `DashboardController::customerDetail` to resolve customer by slug with merchant scope
  - [x] 4.3 Update `DashboardController::updateCustomer` to resolve customer by slug
  - [x] 4.4 Update `DashboardController::createVirtualAccountForCustomer` to resolve customer by slug
  - [x] 4.5 Add webhook retry route: `POST /merchant/webhook-logs/{webhookLog}/retry`
  - [x] 4.6 Add settings routes: `PUT /merchant/settings/webhook` and `PUT /merchant/settings/notifications`
- [x] 5. Transaction Page Enhancement
  - [x] 5.1 Update `DashboardController::transactions` to compute stats (total count, successful amount, failed count, fees sum)
  - [x] 5.2 Update `DashboardController::transactions` to accept and apply filter parameters (status, type, date_from, date_to, provider, search)
  - [x] 5.3 Implement `ExportController::exportTransactions` method with current filter support
  - [x] 5.4 Rewrite `resources/views/merchant/transactions.blade.php` with stats cards, filter panel, search, paginated table, and export button
  - [x] 5.5 Update transaction detail view with full information display including provider payload
- [x] 6. Virtual Account Page Enhancement
  - [x] 6.1 Update `DashboardController::virtualAccounts` to compute stats (total, active, inactive, total deposits)
  - [x] 6.2 Update `DashboardController::virtualAccounts` to accept and apply filter parameters (status, bank, customer, search)
  - [x] 6.3 Rewrite `resources/views/merchant/virtual-accounts.blade.php` with stats cards, filter panel, search, create form, paginated table
  - [x] 6.4 Update virtual account detail view with account info and recent transactions
- [x] 7. Customer Page Enhancement
  - [x] 7.1 Update `DashboardController::customers` to compute stats (total, this month, with accounts, with transactions)
  - [x] 7.2 Update `DashboardController::customers` to accept and apply filter parameters (search, date_from, date_to, has_accounts, has_transactions)
  - [x] 7.3 Implement `ExportController::exportCustomers` method
  - [x] 7.4 Rewrite `resources/views/merchant/customers.blade.php` with stats cards, filter panel, search, add customer modal, paginated table, export button
  - [x] 7.5 Update `resources/views/merchant/customer-detail.blade.php` to show profile card, virtual accounts, and transaction history using slug URL
- [x] 8. Withdrawal Page Enhancement
  - [x] 8.1 Update `DashboardController::withdrawals` to compute stats (available balance, total withdrawn, pending, count)
  - [x] 8.2 Update `DashboardController::withdrawals` to accept and apply filter parameters (status, date_from, date_to)
  - [x] 8.3 Implement `ExportController::exportWithdrawals` method
  - [x] 8.4 Rewrite `resources/views/merchant/withdrawals.blade.php` with stats cards, filter panel, withdrawal form with balance validation, paginated table, export button
- [x] 9. API Key Page Enhancement
  - [x] 9.1 Update `ApiKeyController::index` to compute stats (total, active, revoked, last API call)
  - [x] 9.2 Rewrite `resources/views/merchant/api-keys.blade.php` with stats cards, key list with status badges, generate form, copy-to-clipboard, confirmation modals, integration guide
- [x] 10. Webhook Log Page Enhancement
  - [x] 10.1 Update `DashboardController::webhookLogs` to compute stats (total, successful, failed, avg response time)
  - [x] 10.2 Update `DashboardController::webhookLogs` to accept and apply filter parameters (status, event, date_from, date_to, search)
  - [x] 10.3 Add `retryWebhook` method to DashboardController for re-sending failed webhooks
  - [x] 10.4 Rewrite `resources/views/merchant/webhook-logs.blade.php` with stats cards, filter panel, search, paginated table with retry buttons, detail view
- [x] 11. API Log Page Enhancement
  - [x] 11.1 Update `DashboardController::apiLogs` to compute stats (total, successful 2xx, failed 4xx/5xx, avg response time)
  - [x] 11.2 Update `DashboardController::apiLogs` to accept and apply filter parameters (method, status_code, endpoint, date_from, date_to, search)
  - [x] 11.3 Rewrite `resources/views/merchant/api-logs.blade.php` with stats cards, filter panel, search, paginated table with method badges, detail view
- [x] 12. Reports Page Enhancement
  - [x] 12.1 Update `DashboardController::reports` to compute summary stats (revenue, fees, net, success rate) and chart data (daily volumes, provider breakdown, status distribution)
  - [x] 12.2 Update `DashboardController::reports` to accept date range parameters (period preset or custom date_from/date_to)
  - [x] 12.3 Implement `ExportController::downloadReport` method for PDF generation
  - [x] 12.4 Rewrite `resources/views/merchant/reports.blade.php` with stats cards, date range selector, Chart.js charts (line, bar, pie), top customers table, download button
- [x] 13. Wallet Ledger Page Enhancement
  - [x] 13.1 Update `DashboardController::walletLedger` to compute stats (current balance, total credits, total debits, entry count)
  - [x] 13.2 Update `DashboardController::walletLedger` to accept and apply filter parameters (type, date_from, date_to, min_amount, search)
  - [x] 13.3 Implement `ExportController::exportWalletLedger` method
  - [x] 13.4 Rewrite `resources/views/merchant/wallet-ledger.blade.php` with stats cards, filter panel, search, paginated table with type badges, running balance indicator, export button
- [x] 14. Settings Page Enhancement
  - [x] 14.1 Update `SettingsController::index` to load recent webhook logs and notification preferences
  - [x] 14.2 Add `updateWebhook` method to SettingsController for webhook URL updates
  - [x] 14.3 Add `updateNotifications` method to SettingsController for notification preference toggles
  - [x] 14.4 Rewrite `resources/views/merchant/settings.blade.php` with tabbed interface (Profile, Security, Webhooks, Notifications), forms, test webhook with response display, notification toggles

## Task Dependency Graph

```
1 -> 4
2 -> 5, 6, 7, 8, 9, 10, 11, 12, 13, 14
3 -> 5, 7, 8, 12, 13
4 -> 7
```

## Notes

- Tasks 1 (Database), 2 (Components), and 3 (Export Service) are foundational and have no dependencies
- Task 4 (Routes) depends on Task 1 (needs slug column)
- Tasks 5-14 (page enhancements) depend on Task 2 (shared components)
- Tasks 5, 7, 8, 12, 13 additionally depend on Task 3 (export service)
- Task 7 (Customer Page) additionally depends on Task 4 (slug routing)
