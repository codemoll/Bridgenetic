# Implementation Plan: Merchant Dashboard

## Overview

Complete redesign and build-out of the Bridgenetic merchant dashboard. Implementation follows a wave-based approach: services and form requests first (no view dependencies), then controllers (depend on services), then layout and components, then page views, and finally feature tests. All code is production-ready PHP/Laravel with Blade templates, Alpine.js, Tailwind CSS via CDN, and Chart.js.

## Tasks

- [x] 1. Create new services
  - [x] 1.1 Create ApiKeyService
    - Create `app/Services/ApiKeyService.php`
    - Implement `generate(Merchant $merchant, string $type): array` — deactivates previous key of same type, generates `gw_test_` or `gw_live_` prefix + 32 random alphanumeric chars, stores hashed secret, updates merchant `api_key` column for live keys, returns `['key' => ApiKey, 'plain_secret' => string]`
    - Implement `revoke(ApiKey $key): void` — sets `is_active = false`
    - Implement `regenerate(ApiKey $key): array` — deactivates current key, generates new of same type, returns same structure as generate
    - Enforce max 1 active test key and 1 active live key per merchant
    - Validate merchant status is "active" before generation
    - _Requirements: 3.2, 3.3, 3.4, 3.5, 3.8, 3.9_

  - [x] 1.2 Create WithdrawalService
    - Create `app/Services/WithdrawalService.php`
    - Inject `WalletService` and `FeeService` via constructor
    - Implement `create(Merchant $merchant, array $data): Withdrawal` — validates sufficient balance (amount + fee <= available_balance), creates Withdrawal with status 'pending' and UUID reference, debits wallet via WalletService, updates merchant pending_balance, creates WalletLedger entry
    - Use database transaction for atomicity
    - Throw `InsufficientBalanceException` if funds insufficient
    - _Requirements: 7.3, 7.4_

  - [x] 1.3 Create ReportService
    - Create `app/Services/ReportService.php`
    - Implement `getRevenueSummary(Merchant $merchant, int $days): array` — returns total_deposits, total_fees, net_revenue, total_withdrawals from successful transactions and completed withdrawals
    - Implement `getDailyDeposits(Merchant $merchant, int $days): Collection` — returns daily deposit totals for chart
    - Implement `getProviderBreakdown(Merchant $merchant, int $days): array` — returns per-provider count and total_amount
    - Implement `getTopCustomers(Merchant $merchant, int $days, int $limit = 10): Collection` — returns top customers by deposit amount
    - Implement `getMonthlyComparison(Merchant $merchant, int $days): Collection` — returns monthly deposits, withdrawals, fees, net
    - All queries scoped to merchant_id, only successful transactions and completed withdrawals in monetary totals
    - _Requirements: 11.1, 11.2, 11.3, 11.4, 11.5, 11.6, 11.7_


- [x] 2. Create Form Request classes
  - [x] 2.1 Create StoreCustomerRequest
    - Create `app/Http/Requests/Merchant/StoreCustomerRequest.php`
    - Rules: customer_name required|string|max:255, customer_email required|email|max:255|unique for merchant, customer_phone required|string|max:20, date_of_birth required|date|before:today, address required|string|max:500, city required|string|max:100, country nullable|string|max:100, external_customer_id nullable|string|max:100
    - Custom message for duplicate email: "This email is already in use"
    - _Requirements: 4.3, 4.4, 4.10_

  - [x] 2.2 Create UpdateCustomerRequest
    - Create `app/Http/Requests/Merchant/UpdateCustomerRequest.php`
    - Same rules as StoreCustomerRequest but email unique excludes current customer
    - _Requirements: 4.6, 4.7_

  - [x] 2.3 Create StoreWithdrawalRequest
    - Create `app/Http/Requests/Merchant/StoreWithdrawalRequest.php`
    - Rules: bank_name required|string|max:100, account_number required|string|digits:10, account_name required|string|max:255, amount required|numeric|min:1000|max:10000000
    - Custom messages for min/max amount indicating allowed range
    - _Requirements: 7.2, 7.8_

  - [x] 2.4 Create UpdateProfileRequest
    - Create `app/Http/Requests/Merchant/UpdateProfileRequest.php`
    - Rules: business_name required|string|max:255, phone nullable|string|max:20, webhook_url nullable|url|max:500
    - _Requirements: 10.2, 10.3_

  - [x] 2.5 Create UpdatePasswordRequest
    - Create `app/Http/Requests/Merchant/UpdatePasswordRequest.php`
    - Rules: current_password required, new_password required|min:8|regex for uppercase+lowercase+number|confirmed
    - _Requirements: 10.4, 10.5, 10.6_

  - [x] 2.6 Create GenerateApiKeyRequest
    - Create `app/Http/Requests/Merchant/GenerateApiKeyRequest.php`
    - Rules: type required|in:test,live
    - _Requirements: 3.2, 3.3_

- [x] 3. Update routes (web.php)
  - [x] 3.1 Update merchant route group in web.php
    - Replace existing merchant route group with the full route definitions from the design
    - Add `use App\Http\Controllers\Merchant\ApiKeyController;` and `use App\Http\Controllers\Merchant\SettingsController;` imports
    - Add transaction detail route: GET `/transactions/{transaction}` → `transactionDetail`
    - Add virtual account detail route: GET `/virtual-accounts/{account}` → `virtualAccountDetail`
    - Add virtual account store route: POST `/virtual-accounts` → `createVirtualAccount`
    - Add customer detail route: GET `/customers/{customer}` → `customerDetail`
    - Add customer update route: PUT `/customers/{customer}` → `updateCustomer`
    - Add customer create-account route: POST `/customers/{customer}/create-account` → `createVirtualAccountForCustomer`
    - Add withdrawal store route: POST `/withdrawals` → `storeWithdrawal`
    - Add all API key routes (index, generate, revoke, regenerate)
    - Add webhook log detail route: GET `/webhook-logs/{webhookLog}` → `webhookLogDetail`
    - Add API log detail route: GET `/api-logs/{apiLog}` → `apiLogDetail`
    - Add reports route: GET `/reports` → `reports`
    - Add wallet ledger route: GET `/wallet-ledger` → `walletLedger`
    - Add all settings routes (index, profile update, password update, test webhook)
    - _Requirements: 1.3, 3.1, 4.1, 5.1, 6.1, 7.1, 8.1, 9.1, 10.1, 11.1, 12.1, 13.1_


- [x] 4. Create new controllers
  - [x] 4.1 Create ApiKeyController
    - Create `app/Http/Controllers/Merchant/ApiKeyController.php`
    - Implement `index()` — list all API keys for authenticated merchant sorted by created_at desc, check if merchant is active for button state, pass to `merchant.api-keys` view
    - Implement `generate(GenerateApiKeyRequest $request)` — call ApiKeyService::generate, flash plain_secret to session, redirect back with success
    - Implement `revoke(ApiKey $apiKey)` — verify ownership (merchant_id), call ApiKeyService::revoke, redirect with success
    - Implement `regenerate(ApiKey $apiKey)` — verify ownership, call ApiKeyService::regenerate, flash new plain_secret, redirect with success
    - _Requirements: 3.1, 3.2, 3.3, 3.4, 3.5, 3.7, 3.8, 3.9, 3.10_

  - [x] 4.2 Create SettingsController
    - Create `app/Http/Controllers/Merchant/SettingsController.php`
    - Implement `index()` — pass merchant data to `merchant.settings` view with balance info
    - Implement `updateProfile(UpdateProfileRequest $request)` — update business_name, phone, webhook_url, redirect with success
    - Implement `updatePassword(UpdatePasswordRequest $request)` — verify current password with Hash::check, update password, redirect with success or error
    - Implement `testWebhook()` — send test payload to merchant's webhook_url using Http::timeout(10)->post(), return success/failure indication
    - _Requirements: 10.1, 10.2, 10.3, 10.4, 10.5, 10.6, 10.7, 10.8, 10.9_

  - [x] 4.3 Rewrite DashboardController with complete methods
    - Rewrite `app/Http/Controllers/Merchant/DashboardController.php`
    - Implement `index()` — compute all 6 stat cards, recent 5 deposits, recent 3 withdrawals, VA status counts for donut chart, daily deposits for bar chart (default: this week), system status, quick actions, empty state detection
    - Implement `transactions(Request $request)` — paginated with status/type/date_range/search filters, compute summary cards from filtered results
    - Implement `transactionDetail(Transaction $transaction)` — return JSON with all transaction fields for modal, verify merchant ownership
    - Implement `virtualAccounts()` — paginated with search, summary cards (total, active, by provider)
    - Implement `virtualAccountDetail(VirtualAccount $account)` — return JSON with account info, customer, recent 10 transactions
    - Implement `createVirtualAccount(Request $request)` — validate customer_id and provider, call VirtualAccountService
    - Implement `customers()` — paginated with search, summary stats (total, with VA, without VA)
    - Implement `storeCustomer(StoreCustomerRequest $request)` — create customer, redirect with success
    - Implement `updateCustomer(UpdateCustomerRequest $request, Customer $customer)` — verify ownership, update, redirect
    - Implement `customerDetail(Customer $customer)` — full detail page with VAs and recent 10 transactions
    - Implement `createVirtualAccountForCustomer(Request $request, Customer $customer)` — verify ownership, call VirtualAccountService
    - Implement `withdrawals()` — paginated, summary cards (total withdrawn, pending amount, pending count), check merchant active status
    - Implement `storeWithdrawal(StoreWithdrawalRequest $request)` — check merchant active, call WithdrawalService::create, handle InsufficientBalanceException
    - Implement `webhookLogs()` — paginated with status/event filters, summary cards (total, success rate, failed count)
    - Implement `webhookLogDetail(WebhookLog $webhookLog)` — return JSON with full payload, response, attempts timeline
    - Implement `apiLogs()` — paginated with method/response_code/date filters, summary cards (total calls, avg response time, error rate, today count)
    - Implement `apiLogDetail(ApiLog $apiLog)` — return JSON with headers, request body, response body, response time
    - Implement `reports(Request $request)` — inject ReportService, compute all analytics for selected period (default 30 days)
    - Implement `walletLedger(Request $request)` — paginated with type/date filters, summary cards (credits, debits, net change, entry count), current balance card
    - Implement `apiDocs()` — return view
    - _Requirements: 2.1-2.10, 4.1-4.11, 5.1-5.7, 6.1-6.7, 7.1-7.8, 8.1-8.6, 9.1-9.6, 11.1-11.9, 12.1-12.7, 13.1-13.7_


- [x] 5. Checkpoint - Services, requests, routes, and controllers
  - Ensure all tests pass, ask the user if questions arise.

- [x] 6. Rewrite merchant layout and create Blade components
  - [x] 6.1 Rewrite merchant layout (layouts/merchant.blade.php)
    - Rewrite `resources/views/layouts/merchant.blade.php` with dark fintech theme
    - Background #050816 for body, #0B1020 for sidebar and top nav
    - Glassmorphism card effects: backdrop-blur, semi-transparent borders rgba(255,255,255,0.03)
    - Load Inter + Space Grotesk via Google Fonts CDN with system-ui fallback
    - Load Tailwind CSS, Alpine.js, Chart.js via CDN
    - Sidebar with all 12 navigation links in correct order with SVG icons
    - Active nav item: 3px purple (#7c3aed) left-border, rgba(124,58,237,0.1) background
    - Top nav: merchant business name, notification bell, API Docs quick link
    - Sidebar balance display with show/hide toggle (₦•••••••• when hidden), "Request Withdrawal" CTA
    - Mobile responsive: hide sidebar below 1024px, hamburger menu, full-height overlay with backdrop
    - Toast notification component (Alpine.js) reading from session flash
    - Minimum 44x44px touch targets, 4.5:1 contrast ratio
    - _Requirements: 1.1, 1.2, 1.3, 1.4, 1.5, 1.6, 1.7, 1.8, 1.9, 1.10, 14.1, 14.2_

  - [x] 6.2 Create stat-card Blade component
    - Create `resources/views/components/merchant/stat-card.blade.php`
    - Props: title, value, icon, trend (optional), color (optional)
    - Glassmorphism styling with semi-transparent background and border
    - Format monetary values with ₦ and comma separators
    - _Requirements: 2.1, 14.1, 14.3_

  - [x] 6.3 Create empty-state Blade component
    - Create `resources/views/components/merchant/empty-state.blade.php`
    - Props: icon, title, message, actionUrl (optional), actionLabel (optional)
    - Dark-themed with subtle icon, heading, description, and CTA button
    - _Requirements: 2.9, 5.7, 6.6, 8.6, 9.6, 12.7_

  - [x] 6.4 Create modal Blade component
    - Create `resources/views/components/merchant/modal.blade.php`
    - Alpine.js powered open/close with backdrop
    - Props: name, title, maxWidth (optional)
    - Dark-themed with glassmorphism panel
    - _Requirements: 4.5, 5.3, 8.2, 9.2_

  - [x] 6.5 Create toast Blade component
    - Create `resources/views/components/merchant/toast.blade.php`
    - Alpine.js auto-dismiss after 5 seconds, manually dismissible
    - Success (green) and error (red) variants
    - Reads from session('success') and session('error')
    - _Requirements: 3.4, 4.3, 4.6, 7.3_


- [x] 7. Create page views - Core pages
  - [x] 7.1 Create dashboard overview page (merchant/dashboard.blade.php)
    - Rewrite `resources/views/merchant/dashboard.blade.php`
    - 6 stat cards: Total Balance, Total Deposits, Total Withdrawn, Pending Withdrawals, Virtual Accounts Count, Customers Count
    - Deposits bar chart with period selector (This Week, This Month, Last 30 Days) using Chart.js and Alpine.js
    - Virtual accounts donut chart (active/pending/inactive) using Chart.js
    - Recent 5 deposits table with payer name, VA number, amount, status
    - Recent 3 withdrawals table with bank, account number, amount, status
    - System status section (Collections, Webhooks, API, Withdrawals)
    - Quick actions grid: Create VA, Request Withdrawal, Generate API Key, View API Docs
    - Empty state when no transactions/VAs exist
    - Error indication per section on load failure
    - _Requirements: 2.1, 2.2, 2.3, 2.4, 2.5, 2.6, 2.7, 2.8, 2.9, 2.10_

  - [x] 7.2 Create transactions page (merchant/transactions.blade.php)
    - Rewrite `resources/views/merchant/transactions.blade.php`
    - Summary cards: total count, successful amount, pending amount, failed count (computed from filtered results)
    - Filter controls: status dropdown, type dropdown, date range inputs
    - Text search input filtering by reference, payer name, or amount
    - Paginated table (20/page): reference, type, amount, fee, net amount, payer name, status, date
    - Click row → detail modal (Alpine.js fetch from transactionDetail endpoint) showing all fields
    - Empty state when no results match filters
    - All Dark_Theme styling
    - _Requirements: 5.1, 5.2, 5.3, 5.4, 5.5, 5.6, 5.7_

  - [x] 7.3 Create virtual accounts page (merchant/virtual-accounts.blade.php)
    - Rewrite `resources/views/merchant/virtual-accounts.blade.php`
    - Summary cards: total accounts, active accounts, by provider (FossaPay, StroWallet)
    - Search input filtering by account number, name, or customer name
    - Paginated table (20/page): account number, account name, bank, customer, provider, status, date
    - Click row → detail modal (fetch from virtualAccountDetail) showing account info, customer, recent 10 transactions
    - "Create New Account" button → modal with customer selection and provider choice
    - Error display on creation failure
    - _Requirements: 6.1, 6.2, 6.3, 6.4, 6.5, 6.6, 6.7_

  - [x] 7.4 Create customers page (merchant/customers.blade.php)
    - Rewrite `resources/views/merchant/customers.blade.php`
    - Summary stats: total customers, with VA, without VA
    - Alpine.js client-side search filtering by name, email, phone (updates on keystroke)
    - Paginated table (20/page): name, email, phone, external ID, VA count, date
    - "Add Customer" modal with full form (name, email, phone, dob, address, city, country, external_id)
    - "Edit" button → modal pre-filled with current data
    - Field-level validation error display, old input preservation
    - Link to customer detail page
    - _Requirements: 4.1, 4.2, 4.3, 4.4, 4.5, 4.6, 4.7, 4.10, 4.11_

  - [x] 7.5 Create customer detail page (merchant/customer-detail.blade.php)
    - Create `resources/views/merchant/customer-detail.blade.php`
    - All customer fields displayed
    - Associated virtual accounts with account numbers and bank names
    - Recent 10 transactions for this customer
    - "Create Virtual Account" button if customer has zero VAs → provider selection modal
    - _Requirements: 4.8, 4.9_


- [x] 8. Create page views - Financial and monitoring pages
  - [x] 8.1 Create withdrawals page (merchant/withdrawals.blade.php)
    - Rewrite `resources/views/merchant/withdrawals.blade.php`
    - Summary cards: total withdrawn (lifetime), pending amount, pending request count
    - "Request Withdrawal" button → modal form (bank_name, account_number 10 digits, account_name, amount min 1000 max 10000000)
    - Disabled form with message if merchant not active
    - Paginated table (20/page): reference, amount, fee, bank, account number, account name, status, date
    - Validation error display, insufficient funds error display
    - _Requirements: 7.1, 7.2, 7.3, 7.4, 7.5, 7.6, 7.7, 7.8_

  - [x] 8.2 Create API keys page (merchant/api-keys.blade.php)
    - Create `resources/views/merchant/api-keys.blade.php`
    - Warning banner: "Secret keys are shown only once and cannot be retrieved after dismissal"
    - Generate Test Key / Generate Live Key buttons (disabled if merchant not active with error message)
    - Key list: key prefix, created date, last used date, active/revoked status
    - Revoke button with confirmation dialog (only shown for active keys)
    - Regenerate button with confirmation dialog (only shown for active keys)
    - Dismissible panel showing plain secret with copy-to-clipboard button (shown via session flash)
    - _Requirements: 3.1, 3.2, 3.3, 3.4, 3.5, 3.6, 3.7, 3.8, 3.9, 3.10_

  - [x] 8.3 Create webhook logs page (merchant/webhook-logs.blade.php)
    - Rewrite `resources/views/merchant/webhook-logs.blade.php`
    - Summary cards: total sent, success rate %, failed count
    - Filter controls: status (all, sent, pending, failed), event type
    - Paginated table (20/page): event type, URL, response code, attempts, status, date
    - Click row → detail modal showing full JSON payload (color-coded), response body, delivery timeline with attempt timestamps
    - Empty state when no logs match filters
    - _Requirements: 8.1, 8.2, 8.3, 8.4, 8.5, 8.6_

  - [x] 8.4 Create API logs page (merchant/api-logs.blade.php)
    - Rewrite `resources/views/merchant/api-logs.blade.php`
    - Summary cards: total calls, avg response time (ms), error rate %, calls today
    - Filter controls: HTTP method, response code range (2xx, 4xx, 5xx), date range
    - Paginated table (20/page): method, endpoint, response code, response time ms, IP, date
    - Click row → detail modal showing request headers, request body, response body (syntax-highlighted JSON)
    - Empty state when no logs match filters
    - _Requirements: 9.1, 9.2, 9.3, 9.4, 9.5, 9.6_

  - [x] 8.5 Create reports page (merchant/reports.blade.php)
    - Create `resources/views/merchant/reports.blade.php`
    - Time period selector: 7 days, 30 days, 90 days, all time (default 30 days)
    - Revenue summary cards: total deposits, total fees, net revenue, total withdrawals
    - Daily deposits bar chart (Chart.js) for selected period
    - Provider breakdown: FossaPay vs StroWallet count and total amount
    - Top 10 customers table: name, total deposit amount, transaction count
    - Monthly comparison table: month, deposits, withdrawals, fees, net
    - Empty state when no data for selected period
    - Purple/blue gradient chart colors
    - _Requirements: 11.1, 11.2, 11.3, 11.4, 11.5, 11.6, 11.7, 11.8, 11.9_

  - [x] 8.6 Create wallet ledger page (merchant/wallet-ledger.blade.php)
    - Create `resources/views/merchant/wallet-ledger.blade.php`
    - Current balance card (independent of filters)
    - Summary cards: total credits, total debits, net change, entry count (from filtered results)
    - Filter controls: type (all, credit, debit), date range
    - Paginated table (20/page): type, amount, balance before, balance after, reference, description, date
    - Color-coded: green for credits, red for debits
    - Empty state when no entries match filters
    - _Requirements: 12.1, 12.2, 12.3, 12.4, 12.5, 12.6, 12.7_


- [x] 9. Create page views - Settings and documentation
  - [x] 9.1 Create settings page (merchant/settings.blade.php)
    - Rewrite `resources/views/merchant/settings.blade.php`
    - Business profile section: editable fields (business_name, phone, webhook_url), read-only fields (email, status, KYC status, member since)
    - Password change form: current password, new password, confirm password
    - Webhook URL config with "Test Webhook" button showing delivery result inline
    - Account balance summary card (available, pending, withdrawn) read-only
    - Field-level validation errors, success notifications
    - _Requirements: 10.1, 10.2, 10.3, 10.4, 10.5, 10.6, 10.7, 10.8, 10.9, 10.10_

  - [x] 9.2 Create API documentation page (merchant/api-docs.blade.php)
    - Rewrite `resources/views/merchant/api-docs.blade.php`
    - Sidebar navigation with anchor links to each section
    - Sections: Authentication, Customers, Virtual Accounts, Transactions, Withdrawals, Webhooks, API Keys
    - Each endpoint: HTTP method, URL path, description, auth requirements
    - Code examples in PHP/Laravel, Node.js, Python with tabbed language switcher (Alpine.js)
    - Request/response schemas with field descriptions, types, required indicators
    - Webhook event documentation: deposit.successful, deposit.failed, withdrawal.successful, withdrawal.failed with payload structures and signature verification examples
    - Copy-to-clipboard button on each code block with 2-second confirmation
    - Syntax-highlighted code blocks with dark theme
    - _Requirements: 13.1, 13.2, 13.3, 13.4, 13.5, 13.6, 13.7_

- [x] 10. Checkpoint - All views and UI complete
  - Ensure all tests pass, ask the user if questions arise.

- [x] 11. Feature tests
  - [x] 11.1 Create route and authentication feature tests
    - Create `tests/Feature/Merchant/DashboardRoutesTest.php`
    - Test all merchant routes return 200 for authenticated merchant
    - Test unauthenticated access redirects to login for all routes
    - Test cross-merchant data isolation (merchant A cannot access merchant B's resources)
    - Test route model binding with ownership checks returns 403
    - _Requirements: 1.3, 2.1, 3.1, 4.1, 5.1, 6.1, 7.1, 8.1, 9.1, 10.1, 11.1, 12.1, 13.1_

  - [x] 11.2 Create API key management feature tests
    - Create `tests/Feature/Merchant/ApiKeyTest.php`
    - Test generate test key creates key with `gw_test_` prefix + 32 chars
    - Test generate live key creates key with `gw_live_` prefix + 32 chars, updates merchant api_key column
    - Test generating new key deactivates previous key of same type
    - Test max 1 active test + 1 active live key enforced
    - Test revoke sets is_active to false
    - Test regenerate deactivates old and creates new of same type
    - Test inactive merchant cannot generate keys
    - Test revoke/regenerate not available for already-revoked keys
    - _Requirements: 3.2, 3.3, 3.4, 3.5, 3.7, 3.8, 3.9, 3.10_

  - [x] 11.3 Create customer management feature tests
    - Create `tests/Feature/Merchant/CustomerTest.php`
    - Test create customer with valid data succeeds
    - Test create customer with invalid data returns validation errors
    - Test duplicate email for same merchant rejected
    - Test update customer with valid data succeeds
    - Test customer detail shows VAs and transactions
    - Test create virtual account for customer calls service
    - _Requirements: 4.3, 4.4, 4.6, 4.7, 4.8, 4.9, 4.10_

  - [x] 11.4 Create withdrawal feature tests
    - Create `tests/Feature/Merchant/WithdrawalTest.php`
    - Test valid withdrawal creates record, debits balance, creates ledger entry
    - Test insufficient funds returns error without creating withdrawal
    - Test inactive merchant cannot submit withdrawal
    - Test validation: account_number must be 10 digits, amount min 1000 max 10000000
    - _Requirements: 7.2, 7.3, 7.4, 7.5, 7.8_

  - [x] 11.5 Create settings feature tests
    - Create `tests/Feature/Merchant/SettingsTest.php`
    - Test update profile with valid data succeeds
    - Test update profile with invalid data returns errors
    - Test password change with correct current password succeeds
    - Test password change with wrong current password fails
    - Test password complexity requirements enforced
    - _Requirements: 10.2, 10.3, 10.5, 10.6_

- [x] 12. Final checkpoint - All tests pass
  - Ensure all tests pass, ask the user if questions arise.

## Notes

- All code must be production-ready with REAL business logic — no TODOs, no placeholders, no dummy functions
- Each task references specific requirements for traceability
- Checkpoints ensure incremental validation
- Services handle complex business logic; controllers stay thin
- All views use Dark_Theme with glassmorphism, Inter/Space Grotesk fonts, purple/blue gradients
- Alpine.js handles client-side interactivity (modals, search, tabs, charts)
- Chart.js via CDN for all data visualizations
- No build step required — all assets loaded via CDN
- Currency formatting: ₦ symbol, comma-separated thousands, 2 decimal places

## Task Dependency Graph

```json
{
  "waves": [
    { "id": 0, "tasks": ["1.1", "1.2", "1.3", "2.1", "2.2", "2.3", "2.4", "2.5", "2.6", "3.1"] },
    { "id": 1, "tasks": ["4.1", "4.2", "4.3"] },
    { "id": 2, "tasks": ["6.1", "6.2", "6.3", "6.4", "6.5"] },
    { "id": 3, "tasks": ["7.1", "7.2", "7.3", "7.4", "7.5"] },
    { "id": 4, "tasks": ["8.1", "8.2", "8.3", "8.4", "8.5", "8.6"] },
    { "id": 5, "tasks": ["9.1", "9.2"] },
    { "id": 6, "tasks": ["11.1", "11.2", "11.3", "11.4", "11.5"] }
  ]
}
```
