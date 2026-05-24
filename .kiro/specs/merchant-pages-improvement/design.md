# Design Document

## Introduction

This document describes the technical design for improving all merchant dashboard pages in the Bridgenetic payment gateway. The implementation enhances existing pages with professional features including slug-based customer URLs, advanced filtering, search, export capabilities, statistics cards, and missing management functions. The design preserves the existing dark-theme Blade/Tailwind/Alpine.js architecture.

## Architecture Overview

The improvement follows the existing Laravel MVC pattern:
- **Routes**: Updated in `routes/web.php` to use slug binding for customers and add new export/action endpoints
- **Controllers**: Existing `DashboardController` methods enhanced with filter/search/export logic; new dedicated controllers where complexity warrants separation
- **Models**: Customer model updated with slug generation; query scopes added for filtering
- **Views**: Existing Blade templates enhanced with stats cards, filter panels, search inputs, and export buttons using Alpine.js for interactivity
- **Services**: Existing services extended; new `ExportService` for CSV/PDF generation

## Design Details

### 1. Customer Slug Implementation

**Migration**: Add `slug` column to `customers` table (string, unique per merchant, indexed).

**Model Changes** (`Customer.php`):
- Add `slug` to `$fillable`
- Add `getRouteKeyName()` returning `'slug'`
- Add boot method to auto-generate slug from `customer_name` on create/update
- Slug uniqueness scoped to merchant (composite unique index on `merchant_id` + `slug`)

**Route Changes**: Update `{customer}` route parameter to resolve via slug. Add explicit route model binding scope in controller to ensure merchant ownership.

**Backfill Command**: Artisan command to generate slugs for existing customers without slugs.

### 2. Shared Components Architecture

**Blade Components** (in `resources/views/components/merchant/`):
- `stats-card.blade.php` — Reusable stat card with icon, label, value, optional change indicator
- `page-header.blade.php` — Page title, breadcrumb, action buttons slot
- `filter-panel.blade.php` — Collapsible filter section with Alpine.js toggle
- `data-table.blade.php` — Consistent table wrapper with responsive behavior
- `empty-state.blade.php` — Empty state with icon and message
- `confirm-modal.blade.php` — Confirmation dialog for destructive actions
- `export-button.blade.php` — Export dropdown (CSV/PDF options)

### 3. Transaction Page Design

**Controller** (`DashboardController::transactions`):
- Accept query parameters: `status`, `type`, `date_from`, `date_to`, `provider`, `search`, `page`
- Compute stats: total count, successful amount sum, failed count, fees sum
- Apply filters using Eloquent query builder with conditional `when()` clauses
- Search across `transaction_reference`, `payer_name`, `amount`
- Paginate at 20 per page

**Export Route**: `GET /merchant/transactions/export` — Returns CSV download with current filters applied via query string.

**View Enhancements**:
- 4 stats cards at top (total, successful amount, failed, fees)
- Collapsible filter panel with dropdowns and date pickers
- Search input with debounced Alpine.js submission
- Table with clickable rows linking to detail view
- Export button in page header

### 4. Virtual Account Page Design

**Controller** (`DashboardController::virtualAccounts`):
- Accept query parameters: `status`, `bank`, `customer`, `search`, `page`
- Compute stats: total, active, inactive counts; total deposits sum from related transactions
- Apply filters and search across `account_number`, `account_name`, customer name
- Paginate at 20 per page

**View Enhancements**:
- 4 stats cards (total, active, inactive, total deposits)
- Filter panel with status dropdown, bank dropdown, customer dropdown
- Search input
- Create account modal/form with customer selector
- Table with clickable rows

### 5. Customer Page Design

**Controller** (`DashboardController::customers`):
- Accept query parameters: `search`, `date_from`, `date_to`, `has_accounts`, `has_transactions`, `page`
- Compute stats: total, this month, with accounts, with transactions
- Apply filters and search across `customer_name`, `customer_email`, `customer_phone`
- Paginate at 20 per page

**Export Route**: `GET /merchant/customers/export` — CSV download.

**Detail View**: Updated to use slug in URL. Shows customer profile card, virtual accounts list, transaction history table.

**View Enhancements**:
- 4 stats cards
- Search and filter panel
- Add customer modal (Alpine.js driven)
- Table with rows linking to `/merchant/customers/{slug}`
- Export button

### 6. Withdrawal Page Design

**Controller** (`DashboardController::withdrawals`):
- Accept query parameters: `status`, `date_from`, `date_to`, `page`
- Compute stats: available balance, total withdrawn, pending amount, total count
- Apply filters
- Paginate at 20 per page

**Export Route**: `GET /merchant/withdrawals/export` — CSV download.

**View Enhancements**:
- 4 stats cards (balance, withdrawn, pending, count)
- Filter panel with status and date range
- Withdrawal request form (inline or modal) with real-time balance validation
- Table showing reference, amount, bank, status, date
- Export button

### 7. API Key Page Design

**Controller** (`ApiKeyController::index`):
- Compute stats: total keys, active, revoked, last API call timestamp (from ApiLog)
- Load keys with formatted display (prefix only for secret)

**View Enhancements**:
- 4 stats cards
- Key list with status badges, type labels, dates
- Generate key form with type selector
- Copy-to-clipboard for newly generated secret (Alpine.js)
- Confirmation modals for revoke/regenerate
- Integration guide section with code examples (curl, PHP, JavaScript)

### 8. Webhook Log Page Design

**Controller** (`DashboardController::webhookLogs`):
- Accept query parameters: `status`, `event`, `date_from`, `date_to`, `search`, `page`
- Compute stats: total sent, successful, failed, average response time (if tracked)
- Apply filters and search
- Paginate at 20 per page

**Retry Route**: `POST /merchant/webhook-logs/{webhookLog}/retry` — Re-sends the webhook payload.

**View Enhancements**:
- 4 stats cards
- Filter panel with status, event type, date range
- Search input
- Table with expandable/clickable rows showing payload detail
- Retry button on failed entries

### 9. API Log Page Design

**Controller** (`DashboardController::apiLogs`):
- Accept query parameters: `method`, `status_code`, `endpoint`, `date_from`, `date_to`, `search`, `page`
- Compute stats: total calls, successful (2xx), failed (4xx/5xx), average response time
- Apply filters and search
- Paginate at 20 per page

**View Enhancements**:
- 4 stats cards
- Filter panel with method, status range, endpoint, date range
- Search input
- Table with method badges, status code coloring, clickable rows
- Detail view showing full request/response

### 10. Reports Page Design

**Controller** (`DashboardController::reports`):
- Accept query parameters: `period` (preset) or `date_from`/`date_to` (custom)
- Compute summary: total revenue, fees, net revenue, success rate
- Prepare chart data: daily volumes (line), provider breakdown (bar), status distribution (pie)
- Compute top customers by volume

**PDF Export Route**: `GET /merchant/reports/download` — Generates PDF using a dedicated report view rendered with DomPDF or similar.

**View Enhancements**:
- 4 stats cards (revenue, fees, net, success rate)
- Date range selector with presets and custom picker
- Chart.js line chart (daily volume)
- Chart.js bar chart (by provider)
- Chart.js pie/doughnut chart (status distribution)
- Top customers table
- Download PDF button

### 11. Wallet Ledger Page Design

**Controller** (`DashboardController::walletLedger`):
- Accept query parameters: `type`, `date_from`, `date_to`, `min_amount`, `search`, `page`
- Compute stats: current balance, total credits, total debits, entry count
- Apply filters and search across `reference`, `description`
- Paginate at 20 per page

**Export Route**: `GET /merchant/wallet-ledger/export` — CSV download.

**View Enhancements**:
- 4 stats cards (balance, credits, debits, entries)
- Filter panel with type, date range, minimum amount
- Search input
- Table with type badges, amounts, balance columns
- Running balance visual indicator
- Export button

### 12. Settings Page Design

**Controller** (`SettingsController`):
- `index()` enhanced to load webhook logs (last 5) and notification preferences
- Add `updateNotifications()` method for notification preference updates
- Add `updateWebhook()` method for webhook URL updates

**Model Changes**: Add `notification_preferences` JSON column to merchants table (or use a settings table).

**View Enhancements**:
- Tabbed interface using Alpine.js (Profile, Security, Webhooks, Notifications)
- Profile tab: form with all business fields, inline validation
- Security tab: password change form with strength indicator
- Webhooks tab: URL field, test button with live response display, recent delivery log
- Notifications tab: toggle switches for deposit, withdrawal, failed webhook notifications
- AJAX form submissions where possible (Alpine.js fetch)

## Database Changes

| Table | Change | Description |
|-------|--------|-------------|
| `customers` | Add `slug` column | VARCHAR, indexed, unique per merchant |
| `merchants` | Add `notification_preferences` column | JSON, nullable, stores notification toggle states |
| `api_logs` | Add `response_time_ms` column (if missing) | INT, nullable, for response time tracking |

## New Routes Summary

| Method | Path | Purpose |
|--------|------|---------|
| GET | `/merchant/transactions/export` | Export transactions CSV |
| GET | `/merchant/customers/export` | Export customers CSV |
| GET | `/merchant/withdrawals/export` | Export withdrawals CSV |
| GET | `/merchant/wallet-ledger/export` | Export ledger CSV |
| GET | `/merchant/reports/download` | Download reports PDF |
| POST | `/merchant/webhook-logs/{webhookLog}/retry` | Retry failed webhook |
| PUT | `/merchant/settings/webhook` | Update webhook URL |
| PUT | `/merchant/settings/notifications` | Update notification preferences |

## File Structure (New/Modified)

```
app/
├── Http/Controllers/Merchant/
│   ├── DashboardController.php          (modified - enhanced methods)
│   ├── ApiKeyController.php             (modified - stats)
│   ├── SettingsController.php           (modified - new methods)
│   └── ExportController.php             (new - handles CSV/PDF exports)
├── Models/
│   ├── Customer.php                     (modified - slug support)
│   └── Merchant.php                     (modified - notification prefs)
├── Services/
│   └── ExportService.php                (new - CSV/PDF generation)
├── Console/Commands/
│   └── BackfillCustomerSlugs.php        (new - migration helper)
database/migrations/
├── xxxx_add_slug_to_customers_table.php
├── xxxx_add_notification_preferences_to_merchants_table.php
resources/views/
├── components/merchant/
│   ├── stats-card.blade.php             (new)
│   ├── page-header.blade.php            (new)
│   ├── filter-panel.blade.php           (new)
│   ├── empty-state.blade.php            (new)
│   ├── confirm-modal.blade.php          (new)
│   └── export-button.blade.php          (new)
├── merchant/
│   ├── transactions.blade.php           (modified)
│   ├── virtual-accounts.blade.php       (modified)
│   ├── customers.blade.php              (modified)
│   ├── customer-detail.blade.php        (modified)
│   ├── withdrawals.blade.php            (modified)
│   ├── api-keys.blade.php              (modified)
│   ├── webhook-logs.blade.php           (modified)
│   ├── api-logs.blade.php              (modified)
│   ├── reports.blade.php               (modified)
│   ├── wallet-ledger.blade.php          (modified)
│   └── settings.blade.php              (modified)
routes/
└── web.php                              (modified - new routes)
```

## Technology Decisions

- **CSV Export**: Pure PHP using `fputcsv()` with streamed response (no additional package needed)
- **PDF Export**: Use `barryvdh/laravel-dompdf` package for report PDF generation
- **Charts**: Continue using Chart.js (already in project) with data passed from controller
- **Interactivity**: Alpine.js for tabs, modals, filters, copy-to-clipboard, and form submissions
- **Styling**: Tailwind CSS via CDN (existing setup), dark theme classes consistent with current design
- **Pagination**: Laravel built-in pagination with Tailwind styling
- **Slug Generation**: `Illuminate\Support\Str::slug()` with uniqueness check scoped to merchant
