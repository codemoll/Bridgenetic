# Design Document: Flutterwave-Only System Cleanup

## Overview

This design covers the complete cleanup of the Bridgenetic payment gateway to operate exclusively with Flutterwave as the sole payment provider. The work spans five major areas:

1. **Provider removal** — Delete all Strowallet code, config, and references; remove Paystack/SafeHaven/OnePipe remnants
2. **Bank resolution migration** — Replace client-side Paystack bank list/resolution calls with backend Flutterwave endpoints
3. **Test suite repair** — Fix 53 failing tests caused by email verification middleware redirects and invalid MySQL enum values
4. **Documentation rewrite** — Rebuild the public API documentation page for the Flutterwave-only architecture
5. **Production readiness** — Ensure zero test failures, no incomplete implementations, and consistent provider references

The system is a Laravel 12 application (PHP 8.3+) using MySQL, Redis, and Laravel Sanctum for API authentication.

## Architecture

### Current State

```mermaid
graph TD
    PM[ProviderManager] --> FW[FlutterwaveProvider]
    PM --> SW[StrowalletProvider]
    PM --> Config[config/strowallet.php]
    KYC[KYC Page JS] -->|Direct call| Paystack[Paystack API]
    WD[Withdrawal Page JS] -->|Direct call| Paystack
    DC[DashboardController] -->|HTTP call| Paystack
    Routes[api.php] --> SWH[POST /webhooks/strowallet]
    Routes --> FWH[POST /webhooks/flutterwave]
    Seeder[SeedProvidersFromConfig] --> FWRecord[Flutterwave DB Record]
    Seeder --> SWRecord[Strowallet DB Record]
```

### Target State

```mermaid
graph TD
    PM[ProviderManager] --> FW[FlutterwaveProvider]
    BankEndpoint[GET /merchant/banks] --> PM
    KYC[KYC Page JS] -->|Backend call| BankEndpoint
    WD[Withdrawal Page JS] -->|Backend call| BankEndpoint
    DC[DashboardController] --> PM -->|resolveBankAccount| FW
    Routes[api.php] --> FWH[POST /webhooks/flutterwave]
    Seeder[SeedProvidersFromConfig] --> FWRecord[Flutterwave DB Record]
    Cache[(Redis Cache)] --> BankEndpoint
```

### Key Architectural Decisions

1. **Single provider path**: ProviderManager registers only FlutterwaveProvider. The `createProviderInstance` match statement returns `null` for any non-flutterwave code, and `registerFromConfig()` only creates a FlutterwaveProvider instance.

2. **Backend bank list with caching**: A new merchant-accessible route returns the Nigerian bank list from Flutterwave's `/v3/banks/NG` endpoint, cached in Redis for 1–24 hours. This eliminates client-side Paystack dependency.

3. **Bank resolution via ProviderManager**: The `verifyBankAccount` method in DashboardController delegates to `ProviderManager::resolveBankAccount()` which calls Flutterwave's `/v3/accounts/resolve` endpoint.

4. **Documentation as seeded page content**: The documentation page is stored in the `pages` table and rendered via `PageController::showLegalPage`. The content will be rewritten as a comprehensive HTML document with Flutterwave-only API reference.

## Components and Interfaces

### Modified Components

| Component | Change | Rationale |
|-----------|--------|-----------|
| `ProviderManager` | Remove StrowalletProvider import, `registerFromConfig()` registers only Flutterwave, `createProviderInstance()` returns null for non-flutterwave codes | Single provider architecture |
| `DashboardController::verifyBankAccount()` | Replace Paystack HTTP call with `ProviderManager::resolveBankAccount()` | Provider isolation |
| `VirtualAccountController::store()` | Remove `bank` validation rule, change `provider` to `in:flutterwave` only | Remove Strowallet bank options |
| `DashboardController::createVirtualAccount()` | Remove `strowallet` from provider validation | Single provider |
| `Handler::sanitizeProviderDetails()` | Remove `flutterwave` from sanitization list (keep others for historical error messages) | Flutterwave is the platform provider |
| `SeedProvidersFromConfig` | Remove Strowallet seeding, set fallback_provider to `flutterwave` | Single provider |
| `routes/api.php` | Remove `POST /webhooks/strowallet` route | No Strowallet webhooks |
| `admin/settings.blade.php` | Remove Paystack Integration section | No Paystack dependency |
| `merchant/kyc/create.blade.php` | Replace Paystack bank fetch with backend endpoint call | Backend bank list |
| `merchant/withdrawals.blade.php` | Replace Paystack bank fetch with backend endpoint call | Backend bank list |

### New Components

| Component | Purpose |
|-----------|---------|
| Bank list route (merchant-accessible) | Returns cached Nigerian bank list from Flutterwave |
| Documentation page content (HTML) | Complete API documentation for Flutterwave-only flow |

### Deleted Components

| Component | Reason |
|-----------|--------|
| `app/Services/Providers/StrowalletProvider.php` | Provider removed |
| `app/Services/StrowalletService.php` | Legacy service, unused |
| `config/strowallet.php` | Provider config removed |

### Interface: Bank List Endpoint

```
GET /merchant/banks (or /merchant/verify-bank-list)
Auth: merchant session (auth:merchant middleware)
Response 200:
{
    "success": true,
    "data": [
        { "bank_name": "Access Bank", "bank_code": "044" },
        { "bank_name": "GTBank", "bank_code": "058" },
        ...
    ]
}
Response 503:
{
    "success": false,
    "message": "Bank list is temporarily unavailable. Please try again later."
}
```

### Interface: Bank Account Resolution (updated)

```
GET /merchant/verify-bank-account
Auth: merchant session
Params: account_number (digits:10), bank_code (string)
Response 200:
{
    "success": true,
    "account_name": "JOHN DOE"
}
Response 422:
{
    "success": false,
    "message": "Could not resolve account. Please verify the details."
}
```

## Data Models

### No Schema Changes Required

The database schema remains unchanged. The cleanup is purely at the application layer:

- `providers` table: Strowallet record will be deactivated/removed by the updated seeder
- `transactions` table: Historical records with `provider_name = 'strowallet'` are preserved (not deleted)
- `virtual_accounts` table: Historical records with `provider_name = 'strowallet'` are preserved
- `system_settings` table: `fallback_provider` value updated from `strowallet` to `flutterwave`

### Cache Keys

| Key | TTL | Content |
|-----|-----|---------|
| `banks:NG` | 1 hour (minimum), stale up to 24 hours | JSON array of Nigerian banks from Flutterwave |

## Correctness Properties

*A property is a characteristic or behavior that should hold true across all valid executions of a system — essentially, a formal statement about what the system should do. Properties serve as the bridge between human-readable specifications and machine-verifiable correctness guarantees.*

### Property 1: Invalid provider rejection

*For any* string that is not `'flutterwave'`, when passed to `ProviderManager::provider()`, the system SHALL throw an `InvalidArgumentException` indicating the provider is not available.

**Validates: Requirements 1.7, 5.3**

### Property 2: Non-flutterwave DB records are skipped

*For any* active provider record in the database with a `code` value other than `'flutterwave'`, the ProviderManager SHALL NOT instantiate a provider class for that record, and the record SHALL NOT appear in `availableProviders()`.

**Validates: Requirements 1.8**

### Property 3: Error message sanitization

*For any* error message string, the exception handler's `sanitizeProviderDetails` method SHALL replace occurrences of `strowallet`, `fossapay`, `paystack`, `safehaven`, and `onepipe` (case-insensitive) with a generic term, while preserving the string `flutterwave` unchanged.

**Validates: Requirements 2.7**

### Property 4: Virtual Account API provider validation

*For any* string value submitted as the `provider` parameter to the Virtual Account creation endpoint that is not `'flutterwave'`, the system SHALL return a 422 validation error response.

**Validates: Requirements 2.8**

### Property 5: Unverified merchant route blocking

*For any* route protected by the `EnsureEmailIsVerified` middleware, when accessed by a merchant whose `email_verified_at` is null, the system SHALL redirect to `merchant.email.verify.notice` with HTTP 302 status.

**Validates: Requirements 3.3**

### Property 6: Verified merchant route access

*For any* route protected by the `EnsureEmailIsVerified` middleware, when accessed by a merchant whose `email_verified_at` is a non-null timestamp AND `kyc_status` is `approved` AND `status` is `active`, the system SHALL allow access without redirect (response status is not 302 to email verification).

**Validates: Requirements 3.5**

### Property 7: Documentation provider isolation

*For any* text content rendered on the Documentation page, the content SHALL NOT contain the strings `strowallet`, `paystack`, `safehaven`, `onepipe`, or `fossapay` (case-insensitive), and SHALL NOT reference provider-specific internal fields (`flutterwave_reference`, `provider_transaction_id`, `provider_name`, `provider_payload`).

**Validates: Requirements 7.5, 7.11**

### Property 8: No 500 errors under normal operation

*For any* defined route in the application, when called with valid authentication credentials and valid parameters under normal operation (database reachable, environment variables set), the system SHALL return an HTTP status code in the 2xx–4xx range (never 500).

**Validates: Requirements 9.2**

## Error Handling

### Bank List Endpoint Failures

| Scenario | Behavior |
|----------|----------|
| Flutterwave API timeout/error, cache exists (≤24h old) | Return cached bank list with 200 |
| Flutterwave API timeout/error, no cache or cache expired | Return 503 with JSON error message |
| Flutterwave API returns empty list | Return 503 (treat as error) |

### Bank Resolution Failures

| Scenario | Behavior |
|----------|----------|
| Flutterwave API returns account not found | Return 422 with user-friendly message |
| Flutterwave API timeout | Return 500 with "service temporarily unavailable" message |
| Invalid account_number format | Return 422 via Laravel validation (before API call) |

### Provider Resolution Failures

| Scenario | Behavior |
|----------|----------|
| Non-flutterwave provider requested | Throw `InvalidArgumentException` |
| No providers registered (DB empty, config fallback fails) | Log warning, register Flutterwave from config |
| Flutterwave provider unavailable (empty secret key) | `isAvailable()` returns false, `createVirtualAccount` returns failure |

### Test Enum Violations

All test factories and helpers must use only valid MySQL enum values:
- Merchant `status`: `active`, `inactive`, `suspended`, `frozen`
- Merchant `kyc_status`: `pending`, `submitted`, `approved`, `rejected`
- Transaction `type`: `deposit`, `withdrawal`
- Transaction `status`: `pending`, `successful`, `failed`, `reversed`
- Virtual Account `status`: `active`, `inactive`, `closed`
- Withdrawal `status`: `pending`, `approved`, `processing`, `completed`, `successful`, `failed`, `rejected`

## Testing Strategy

### Dual Testing Approach

**Unit tests** verify specific examples, edge cases, and error conditions:
- Registration redirects to email verification notice
- Bank list endpoint returns correct structure
- Strowallet route no longer exists
- Enum values are valid in all test factories
- Documentation page renders without provider references

**Property-based tests** verify universal properties across generated inputs:
- Invalid provider names always throw exceptions
- Error sanitization always replaces non-flutterwave names
- Unverified merchants are always blocked from protected routes
- Documentation content never contains provider-specific terms

### Property-Based Testing Configuration

- **Library**: PHPUnit with manual iteration loops (consistent with existing test patterns in the codebase)
- **Minimum iterations**: 100 per property test
- **Tag format**: `Feature: flutterwave-only-system-cleanup, Property {number}: {property_text}`

### Test Fix Strategy

The 53 failing tests fall into two categories:

**Category 1: Email verification redirects (≈30 tests)**
- Root cause: Registration now redirects to `merchant.email.verify.notice` instead of `merchant.dashboard`
- Fix: Update `assertRedirect` targets in registration tests; add `email_verified_at => now()` to `createActiveMerchant` helper

**Category 2: Invalid enum values (≈23 tests)**
- Root cause: Tests use enum values not present in MySQL column definitions (e.g., `'enabled'` instead of `'active'`)
- Fix: Audit all test files creating DB records, replace invalid values with valid enum members

### Existing Tests to Update

| Test File | Change Required |
|-----------|----------------|
| `RegistrationTest` | Change redirect assertion from `merchant.dashboard` to `merchant.email.verify.notice` |
| `MerchantGatingTest` | Add `email_verified_at => now()` to `createActiveMerchant` |
| `ProviderFallbackOrderingPropertyTest` | Replace provider arrays with `['flutterwave']` only |
| `ProviderIsolationPropertyTest` | Remove `fossapay`, `strowallet` from `PROVIDER_IDENTIFIERS` |
| `FilterCorrectnessPropertyTest` | Change `$providerNames` to `['flutterwave']` |
| `ProcessProviderWebhookTest` | Remove `test_legacy_provider_uses_deposit_service` method |
| `VirtualAccountServiceTest` | Remove strowallet provider test cases |
| `AuditTrailTest` | Use `flutterwave` for both default and fallback provider |

### New Tests to Add

| Test | Type | Validates |
|------|------|-----------|
| ProviderManager only registers Flutterwave | Unit | Req 1.1, 1.5 |
| Invalid provider throws exception (property) | Property | Req 1.7, 5.3 |
| Bank list endpoint returns valid structure | Feature | Req 6.1 |
| Bank list caching behavior | Unit | Req 6.5, 6.6 |
| Bank resolution uses Flutterwave | Feature | Req 2.4, 6.4 |
| Documentation page has no provider references (property) | Property | Req 7.5, 7.11 |
| Email verification middleware blocks unverified (property) | Property | Req 3.3 |
