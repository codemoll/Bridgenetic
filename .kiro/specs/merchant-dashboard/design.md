# Design Document: Merchant Dashboard

## Overview

This design covers the complete redesign and build-out of the Bridgenetic merchant dashboard. The existing light-themed, partially-complete dashboard will be transformed into a fully professional, dark fintech-themed dashboard with glassmorphism effects, complete business logic, and all missing pages.

The architecture follows Laravel 11 conventions with Blade templates, Alpine.js for interactivity, Tailwind CSS via CDN, and Chart.js for data visualization. No build step is required — all assets are loaded via CDN.

### Key Design Decisions

1. **Single controller expansion**: The existing `DashboardController` will be expanded with new methods rather than splitting into multiple controllers, keeping the routing simple and consistent with the existing pattern.
2. **Service layer for business logic**: Complex operations (API key generation, withdrawal processing) use dedicated service classes to keep controllers thin.
3. **Alpine.js for client-side interactivity**: Modals, search filtering, tab switching, and chart period selection use Alpine.js components without a build step.
4. **Blade components for reusability**: Shared UI elements (stat cards, tables, modals, empty states) are extracted into Blade components.
5. **Chart.js via CDN**: All charts (bar charts, donut charts) use Chart.js loaded from CDN with the dark theme color palette.

## Architecture

### High-Level Architecture

```mermaid
graph TB
    subgraph "Browser"
        A[Blade Views + Alpine.js]
        B[Tailwind CSS via CDN]
        C[Chart.js via CDN]
    end

    subgraph "Laravel Application"
        D[Routes - web.php]
        E[Merchant/DashboardController]
        F[Merchant/ApiKeyController - new]
        G[Merchant/SettingsController - new]
        H[Form Request Classes]
    end

    subgraph "Service Layer"
        I[ApiKeyService - new]
        J[WalletService - existing]
        K[FeeService - existing]
        L[VirtualAccountService - existing]
        M[WithdrawalService - new]
        N[ReportService - new]
    end

    subgraph "Data Layer"
        O[Eloquent Models]
        P[MySQL Database]
    end

    A --> D
    D --> E
    D --> F
    D --> G
    E --> H
    F --> H
    G --> H
    E --> I
    E --> J
    E --> M
    E --> N
    F --> I
    G --> J
    M --> J
    M --> K
    I --> O
    J --> O
    M --> O
    N --> O
    O --> P
```

### Request Flow

```mermaid
sequenceDiagram
    participant B as Browser
    participant R as Router
    participant M as Middleware (auth:merchant)
    participant C as Controller
    participant S as Service
    participant DB as Database

    B->>R: GET /merchant/dashboard
    R->>M: Apply auth:merchant
    M->>C: DashboardController@index
    C->>DB: Query stats, recent items
    C->>B: Render Blade view with data

    B->>R: POST /merchant/api-keys/generate
    R->>M: Apply auth:merchant
    M->>C: ApiKeyController@generate
    C->>S: ApiKeyService@generate()
    S->>DB: Deactivate old, create new
    S->>C: Return key + plain secret
    C->>B: Redirect with flash (secret shown once)
```

## Components and Interfaces

### Controllers

#### DashboardController (expanded)

| Method | Route | Purpose |
|--------|-------|---------|
| `index()` | GET `/merchant/dashboard` | Dashboard overview with stats, charts, recent activity |
| `transactions(Request)` | GET `/merchant/transactions` | Paginated transactions with filters |
| `transactionDetail(Transaction)` | GET `/merchant/transactions/{transaction}` | Transaction detail JSON for modal |
| `virtualAccounts()` | GET `/merchant/virtual-accounts` | Paginated virtual accounts |
| `virtualAccountDetail(VirtualAccount)` | GET `/merchant/virtual-accounts/{account}` | VA detail JSON for modal |
| `customers()` | GET `/merchant/customers` | Paginated customers with search |
| `storeCustomer(Request)` | POST `/merchant/customers` | Create new customer |
| `updateCustomer(Request, Customer)` | PUT `/merchant/customers/{customer}` | Update customer |
| `customerDetail(Customer)` | GET `/merchant/customers/{customer}` | Customer detail page |
| `withdrawals()` | GET `/merchant/withdrawals` | Paginated withdrawals |
| `storeWithdrawal(Request)` | POST `/merchant/withdrawals` | Create withdrawal request |
| `webhookLogs()` | GET `/merchant/webhook-logs` | Paginated webhook logs |
| `webhookLogDetail(WebhookLog)` | GET `/merchant/webhook-logs/{log}` | Webhook detail JSON |
| `apiLogs()` | GET `/merchant/api-logs` | Paginated API logs |
| `apiLogDetail(ApiLog)` | GET `/merchant/api-logs/{log}` | API log detail JSON |
| `reports(Request)` | GET `/merchant/reports` | Reports and analytics |
| `walletLedger(Request)` | GET `/merchant/wallet-ledger` | Wallet ledger entries |
| `apiDocs()` | GET `/merchant/api-docs` | API documentation page |

#### ApiKeyController (new)

| Method | Route | Purpose |
|--------|-------|---------|
| `index()` | GET `/merchant/api-keys` | List all API keys |
| `generate(Request)` | POST `/merchant/api-keys/generate` | Generate new test or live key |
| `revoke(ApiKey)` | POST `/merchant/api-keys/{key}/revoke` | Revoke an active key |
| `regenerate(ApiKey)` | POST `/merchant/api-keys/{key}/regenerate` | Regenerate a key |

#### SettingsController (new)

| Method | Route | Purpose |
|--------|-------|---------|
| `index()` | GET `/merchant/settings` | Settings page |
| `updateProfile(Request)` | PUT `/merchant/settings/profile` | Update business profile |
| `updatePassword(Request)` | PUT `/merchant/settings/password` | Change password |
| `testWebhook()` | POST `/merchant/settings/test-webhook` | Send test webhook |

### Services

#### ApiKeyService (new)

```php
class ApiKeyService
{
    public function generate(Merchant $merchant, string $type): array;
    // Returns ['key' => ApiKey model, 'plain_secret' => string]
    // Deactivates previous key of same type
    // Validates merchant is active
    // Generates prefix (gw_test_ or gw_live_) + 32 random alphanumeric chars
    // Stores hashed secret, returns plain secret once

    public function revoke(ApiKey $key): void;
    // Sets is_active = false

    public function regenerate(ApiKey $key): array;
    // Deactivates current key, generates new of same type
    // Returns ['key' => ApiKey model, 'plain_secret' => string]
}
```

#### WithdrawalService (new)

```php
class WithdrawalService
{
    public function __construct(
        private WalletService $walletService,
        private FeeService $feeService
    ) {}

    public function create(Merchant $merchant, array $data): Withdrawal;
    // Validates sufficient balance (amount + fee <= available_balance)
    // Creates Withdrawal record with status 'pending'
    // Debits wallet (amount + fee) via WalletService
    // Updates merchant pending_balance += amount
    // Returns Withdrawal model
}
```

#### ReportService (new)

```php
class ReportService
{
    public function getRevenueSummary(Merchant $merchant, int $days): array;
    // Returns [total_deposits, total_fees, net_revenue, total_withdrawals]

    public function getDailyDeposits(Merchant $merchant, int $days): Collection;
    // Returns collection of [date => amount] for chart

    public function getProviderBreakdown(Merchant $merchant, int $days): array;
    // Returns per-provider [count, total_amount]

    public function getTopCustomers(Merchant $merchant, int $days, int $limit = 10): Collection;
    // Returns top customers by deposit amount

    public function getMonthlyComparison(Merchant $merchant, int $days): Collection;
    // Returns monthly [deposits, withdrawals, fees, net]
}
```


### Form Request Classes

| Class | Purpose |
|-------|---------|
| `StoreCustomerRequest` | Validates customer creation (name, email, phone, dob, address, city, country, external_id) |
| `UpdateCustomerRequest` | Validates customer update (same fields, email unique excluding current) |
| `StoreWithdrawalRequest` | Validates withdrawal (bank_name, account_number: 10 digits, account_name, amount: 1000-10000000) |
| `UpdateProfileRequest` | Validates profile update (business_name, phone, webhook_url) |
| `UpdatePasswordRequest` | Validates password change (current_password, new_password with rules, confirmation) |
| `GenerateApiKeyRequest` | Validates key generation (type: test|live) |

### View File Structure

```
resources/views/
├── layouts/
│   └── merchant.blade.php          # Dark-themed layout (rewritten)
├── merchant/
│   ├── dashboard.blade.php         # Overview page (rewritten)
│   ├── transactions.blade.php      # Transactions page (rewritten)
│   ├── virtual-accounts.blade.php  # Virtual accounts page (rewritten)
│   ├── customers.blade.php         # Customers page (rewritten)
│   ├── customer-detail.blade.php   # Customer detail page (new)
│   ├── withdrawals.blade.php       # Withdrawals page (rewritten)
│   ├── api-keys.blade.php          # API keys page (new)
│   ├── webhook-logs.blade.php      # Webhook logs page (rewritten)
│   ├── api-logs.blade.php          # API logs page (rewritten)
│   ├── reports.blade.php           # Reports page (new)
│   ├── wallet-ledger.blade.php     # Wallet ledger page (new)
│   ├── settings.blade.php          # Settings page (rewritten)
│   └── api-docs.blade.php          # API documentation (rewritten)
├── components/
│   └── merchant/
│       ├── stat-card.blade.php     # Reusable stat card component
│       ├── data-table.blade.php    # Reusable table wrapper
│       ├── empty-state.blade.php   # Empty state component
│       ├── modal.blade.php         # Modal wrapper component
│       └── toast.blade.php         # Toast notification component
```

### Route Definitions (Updated web.php)

```php
Route::middleware('auth:merchant')->prefix('merchant')->name('merchant.')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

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
    Route::get('/customers/{customer}', [DashboardController::class, 'customerDetail'])->name('customers.show');
    Route::put('/customers/{customer}', [DashboardController::class, 'updateCustomer'])->name('customers.update');
    Route::post('/customers/{customer}/create-account', [DashboardController::class, 'createVirtualAccountForCustomer'])->name('customers.create-account');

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

    // API Logs
    Route::get('/api-logs', [DashboardController::class, 'apiLogs'])->name('api-logs');
    Route::get('/api-logs/{apiLog}', [DashboardController::class, 'apiLogDetail'])->name('api-logs.show');

    // Reports
    Route::get('/reports', [DashboardController::class, 'reports'])->name('reports');

    // Wallet Ledger
    Route::get('/wallet-ledger', [DashboardController::class, 'walletLedger'])->name('wallet-ledger');

    // Settings
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings');
    Route::put('/settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile');
    Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password');
    Route::post('/settings/test-webhook', [SettingsController::class, 'testWebhook'])->name('settings.test-webhook');

    // API Docs
    Route::get('/api-docs', [DashboardController::class, 'apiDocs'])->name('api-docs');
});
```

## Data Models

No new database tables or migrations are needed. The design uses existing models:

### Existing Models and Key Fields

| Model | Key Fields Used | Relationships |
|-------|----------------|---------------|
| `Merchant` | available_balance, pending_balance, withdrawn_balance, status, business_name, webhook_url, api_key | hasMany: customers, virtualAccounts, transactions, walletLedgers, withdrawals, apiKeys, webhookLogs, apiLogs |
| `Transaction` | merchant_id, customer_id, virtual_account_id, amount, fee, net_amount, type, status, payer_name, payer_bank, provider_name, processed_at | belongsTo: merchant, customer, virtualAccount |
| `VirtualAccount` | merchant_id, customer_id, account_number, account_name, bank_name, provider_name, status | belongsTo: merchant, customer; hasMany: transactions |
| `Customer` | merchant_id, customer_name, customer_email, customer_phone, date_of_birth, address, city, country, external_customer_id | belongsTo: merchant; hasMany: virtualAccounts, transactions |
| `Withdrawal` | merchant_id, amount, fee, bank_name, account_number, account_name, status, reference | belongsTo: merchant |
| `ApiKey` | merchant_id, key, secret, is_active, last_used_at | belongsTo: merchant |
| `WebhookLog` | merchant_id, event, url, payload, response_code, response_body, attempts, status | belongsTo: merchant |
| `ApiLog` | merchant_id, method, endpoint, request_headers, request_body, response_body, response_code, ip_address, response_time_ms | belongsTo: merchant |
| `WalletLedger` | merchant_id, type, amount, balance_before, balance_after, reference, description | belongsTo: merchant |
| `Fee` | name, type, value, is_active | — |

### Data Flow: API Key Generation

```mermaid
sequenceDiagram
    participant M as Merchant Browser
    participant C as ApiKeyController
    participant S as ApiKeyService
    participant DB as Database

    M->>C: POST /api-keys/generate {type: "live"}
    C->>C: Validate merchant is active
    C->>S: generate(merchant, "live")
    S->>DB: Deactivate existing active live key (UPDATE is_active=false)
    S->>S: Generate: "gw_live_" + 32 random alphanumeric
    S->>S: Hash secret with bcrypt
    S->>DB: INSERT api_keys (key=prefix+random, secret=hashed)
    S->>DB: UPDATE merchants SET api_key = new_key_value
    S-->>C: {key: ApiKey, plain_secret: "gw_live_abc123..."}
    C->>M: Redirect with session flash containing plain_secret
    M->>M: Display secret once in dismissible panel
```

### Data Flow: Withdrawal Request

```mermaid
sequenceDiagram
    participant M as Merchant Browser
    participant C as DashboardController
    participant WS as WithdrawalService
    participant FS as FeeService
    participant WalS as WalletService
    participant DB as Database

    M->>C: POST /withdrawals {amount, bank_name, account_number, account_name}
    C->>C: Validate form data (StoreWithdrawalRequest)
    C->>WS: create(merchant, validated_data)
    WS->>FS: getWithdrawalFee() → 50.00
    WS->>WS: Check: amount + fee <= available_balance
    WS->>DB: BEGIN TRANSACTION
    WS->>DB: INSERT withdrawals (amount, fee, status='pending', reference=UUID)
    WS->>WalS: debit(merchant, amount + fee, description)
    WalS->>DB: Lock merchant row
    WalS->>DB: UPDATE merchants SET available_balance -= (amount + fee)
    WalS->>DB: INSERT wallet_ledgers (type='debit', amount, balance_before, balance_after)
    WS->>DB: UPDATE merchants SET pending_balance += amount
    WS->>DB: COMMIT
    WS-->>C: Withdrawal model
    C->>M: Redirect with success message
```


## Correctness Properties

*A property is a characteristic or behavior that should hold true across all valid executions of a system — essentially, a formal statement about what the system should do. Properties serve as the bridge between human-readable specifications and machine-verifiable correctness guarantees.*

### Property 1: Dashboard Metrics Computation

*For any* merchant with any set of transactions, the Total Deposits stat SHALL equal the sum of the `amount` field of all transactions where `type = 'deposit'` AND `status = 'successful'` belonging to that merchant.

**Validates: Requirements 2.1, 2.2**

### Property 2: Time-Period Deposit Aggregation

*For any* merchant and any selected time period (7, 30, or 90 days), the daily deposit chart data SHALL contain one entry per day within the period, where each day's value equals the sum of `amount` from successful deposit transactions created on that calendar date.

**Validates: Requirements 2.3, 11.3**

### Property 3: Recent Items Ordering

*For any* merchant with N deposit transactions (N ≥ 0), the dashboard recent deposits list SHALL contain exactly min(5, N) items ordered by `created_at` descending; similarly, the recent withdrawals list SHALL contain exactly min(3, W) items where W is the total withdrawal count, ordered by `created_at` descending.

**Validates: Requirements 2.4, 2.7**

### Property 4: Status Grouping Counts

*For any* merchant with a set of virtual accounts, the status donut chart counts SHALL satisfy: `active_count + pending_count + inactive_count = total_count`, and each count SHALL equal the number of virtual accounts with that respective status value.

**Validates: Requirements 2.8, 6.2**

### Property 5: API Key Format Invariant

*For any* generated API key of type T (test or live), the key string SHALL match the pattern `gw_{T}_[a-zA-Z0-9]{32}` — specifically, prefix `gw_test_` for test keys and `gw_live_` for live keys, followed by exactly 32 alphanumeric characters.

**Validates: Requirements 3.2, 3.3**

### Property 6: API Key Lifecycle Invariant

*For any* merchant at any point in time, there SHALL be at most 1 active API key of type "test" and at most 1 active API key of type "live". After generating a new key of type T, all previously active keys of type T SHALL have `is_active = false`, and the merchant's `api_key` column SHALL equal the newly generated live key value (for live keys).

**Validates: Requirements 3.4, 3.5, 3.8, 3.9**

### Property 7: Inactive Account Restrictions

*For any* merchant whose `status` is not "active", attempts to generate API keys SHALL be rejected, and attempts to submit withdrawal requests SHALL be rejected, without modifying any database records.

**Validates: Requirements 3.7, 7.5**

### Property 8: Customer Search Filtering

*For any* customer list and any non-empty search string S, all customers in the filtered result SHALL have S as a case-insensitive substring of at least one of: `customer_name`, `customer_email`, or `customer_phone`.

**Validates: Requirements 4.2**

### Property 9: Customer Validation Rules

*For any* customer creation or update request, if `customer_email` is not a valid email format, or `customer_name` is empty, or `customer_phone` is empty, or `date_of_birth` is not before today, or `address` is empty, the request SHALL be rejected with field-level validation errors and no database record SHALL be created or modified.

**Validates: Requirements 4.3, 4.4, 4.6, 4.7**

### Property 10: Duplicate Email Rejection

*For any* merchant M and any email E that already belongs to an existing customer of M, attempting to create a new customer with email E for merchant M SHALL be rejected with a validation error.

**Validates: Requirements 4.10**

### Property 11: Transaction Filtering Correctness

*For any* combination of status filter, type filter, date range, and search text applied to a merchant's transactions, every transaction in the result set SHALL match ALL applied filters simultaneously, and the summary card totals SHALL equal the aggregation of the filtered result set (not the unfiltered set).

**Validates: Requirements 5.2, 5.4, 5.6**

### Property 12: Withdrawal Validation

*For any* withdrawal request, if the `account_number` is not exactly 10 digits, or the `amount` is less than 1,000 or greater than 10,000,000, the request SHALL be rejected with a validation error and no Withdrawal record SHALL be created.

**Validates: Requirements 7.2, 7.8**

### Property 13: Withdrawal Balance Integrity

*For any* valid withdrawal request with amount A and fee F where A + F ≤ merchant's `available_balance`, after processing: the merchant's `available_balance` SHALL decrease by exactly (A + F), the merchant's `pending_balance` SHALL increase by exactly A, a WalletLedger entry SHALL exist with type "debit" and amount (A + F), and the Withdrawal record SHALL have status "pending". Conversely, if A + F > `available_balance`, the withdrawal SHALL be rejected with no balance changes.

**Validates: Requirements 7.3, 7.4**

### Property 14: Webhook and API Log Summary Computation

*For any* set of webhook logs belonging to a merchant, the success rate SHALL equal `(count where status = 'sent') / total_count * 100`. For API logs, the error rate SHALL equal `(count where response_code >= 400) / total_count * 100`, and average response time SHALL equal `sum(response_time_ms) / total_count`.

**Validates: Requirements 8.4, 9.4**

### Property 15: Password Change Security

*For any* password change request, if the provided `current_password` does not match the merchant's stored password hash, the request SHALL be rejected without modifying the password. If the current password matches and the new password meets complexity requirements (min 8 chars, mixed case, number), the stored hash SHALL be updated to match the new password.

**Validates: Requirements 10.5, 10.6**

### Property 16: Reports Data Isolation

*For any* merchant M and any time period, all analytics computations (revenue summary, daily deposits, provider breakdown, top customers, monthly comparison) SHALL include ONLY Transaction, Withdrawal, and WalletLedger records where `merchant_id = M.id`, and monetary totals SHALL include only successful Transactions and completed Withdrawals.

**Validates: Requirements 11.1, 11.2, 11.7**

### Property 17: Top Customers Ranking

*For any* merchant and time period, the top 10 customers list SHALL be ordered by total successful deposit amount descending, limited to 10 entries, and each entry's total SHALL equal the sum of `amount` from successful deposit transactions for that customer within the period.

**Validates: Requirements 11.5**

### Property 18: Wallet Ledger Filtering and Summaries

*For any* type filter (credit, debit, or all) and date range applied to a merchant's wallet ledger, the summary cards SHALL show: total credits = sum of amounts where type='credit' in filtered set, total debits = sum of amounts where type='debit' in filtered set, and net change = total credits - total debits.

**Validates: Requirements 12.2, 12.3**

### Property 19: Currency Formatting

*For any* numeric value V in the range [0, 999,999,999.99], the formatted currency string SHALL match the pattern `₦[0-9,]+\.[0-9]{2}` with correct comma placement at every third digit from the right of the decimal point.

**Validates: Requirements 14.3**

## Error Handling

### Strategy

| Layer | Approach |
|-------|----------|
| **Form Validation** | Laravel Form Request classes return 422 with field-level errors. Blade views display errors inline using `@error` directive. Old input is preserved via `old()` helper. |
| **Business Logic Errors** | Services throw domain exceptions (e.g., `InsufficientBalanceException`). Controllers catch these and redirect back with `session('error')` flash messages. |
| **Authorization** | Route model binding with ownership checks (`$model->merchant_id !== $merchant->id` → 403). Inactive account checks in controllers before calling services. |
| **External Service Failures** | VirtualAccountService catches provider exceptions and re-throws with user-friendly messages. Webhook test catches HTTP exceptions and returns failure indication. |
| **Data Loading Failures** | Dashboard stat cards use try/catch per section. If a query fails, that card shows an error indicator while others render normally. |
| **CSRF Protection** | All POST/PUT/DELETE forms include `@csrf`. Laravel's built-in CSRF middleware rejects invalid tokens with 419. |

### Error Display Patterns

- **Flash messages**: Toast notifications (success: green, error: red) displayed via Alpine.js component in the layout. Auto-dismiss after 5 seconds, manually dismissible.
- **Validation errors**: Inline below form fields with red text. Form preserves old input.
- **Empty states**: Contextual messages with icon, heading, and CTA button guiding the user to take action.
- **Modal errors**: Displayed within the modal without closing it, allowing the user to correct and retry.

### Specific Error Scenarios

| Scenario | Response |
|----------|----------|
| Withdrawal with insufficient funds | Flash error: "Insufficient funds. Available: ₦X, Required: ₦Y (amount + ₦50 fee)" |
| API key generation on inactive account | Buttons disabled, banner: "API keys require an active account" |
| Duplicate customer email | Validation error on email field: "This email is already in use" |
| Virtual account creation failure | Flash error with provider message |
| Webhook test failure | Inline result: "Failed: Connection timeout" or "Failed: HTTP 500" |
| Invalid password change | Field error: "Current password is incorrect" |

## Testing Strategy

### Unit Tests (PHPUnit)

Unit tests cover specific examples and edge cases:

- **Controller tests**: Verify correct views are returned, proper data is passed, authorization is enforced
- **Form Request tests**: Verify validation rules accept valid data and reject invalid data with correct error messages
- **Edge cases**: Empty states, boundary values (exactly 1000 NGN withdrawal, exactly 10 digits account number)
- **Authorization**: Inactive merchants blocked from key generation and withdrawals, cross-merchant data access prevented

### Property-Based Tests (PHPUnit with custom generators)

Property-based tests verify universal properties across randomized inputs. The project will use a custom property testing helper that generates random inputs and runs assertions 100+ times.

**Library**: Custom PHP property test helper using PHPUnit with randomized data generators (leveraging Laravel's factory system for model generation).

**Configuration**: Each property test runs minimum 100 iterations with randomized inputs.

**Tag format**: Each test is tagged with a comment: `// Feature: merchant-dashboard, Property {N}: {title}`

Properties to implement as PBT:
1. Dashboard metrics computation (Property 1)
2. Time-period deposit aggregation (Property 2)
3. Recent items ordering (Property 3)
4. Status grouping counts (Property 4)
5. API key format invariant (Property 5)
6. API key lifecycle invariant (Property 6)
7. Inactive account restrictions (Property 7)
8. Customer search filtering (Property 8)
9. Customer validation rules (Property 9)
10. Duplicate email rejection (Property 10)
11. Transaction filtering correctness (Property 11)
12. Withdrawal validation (Property 12)
13. Withdrawal balance integrity (Property 13)
14. Webhook/API log summary computation (Property 14)
15. Password change security (Property 15)
16. Reports data isolation (Property 16)
17. Top customers ranking (Property 17)
18. Wallet ledger filtering and summaries (Property 18)
19. Currency formatting (Property 19)

### Integration Tests

- Virtual account creation flow (mocked provider)
- Webhook test delivery (mocked HTTP client)
- Full withdrawal flow (balance deduction + ledger entry + pending update)

### Browser/Feature Tests (Laravel HTTP Tests)

- Full page load tests for each route (verify 200 status, correct view)
- Form submission flows (customer creation, withdrawal request, settings update)
- Authentication enforcement (unauthenticated access redirects to login)
- Cross-merchant data isolation (merchant A cannot access merchant B's data)
