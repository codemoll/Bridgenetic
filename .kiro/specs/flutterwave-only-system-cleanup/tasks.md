# Implementation Plan: Flutterwave-Only System Cleanup

## Overview

This plan implements the complete cleanup of the Bridgenetic payment gateway to operate exclusively with Flutterwave. Work is organized into: provider removal, bank resolution migration, test suite repair, documentation rewrite, and production readiness verification. Each task builds incrementally so the system remains functional throughout.

## Tasks

- [x] 1. Remove Strowallet provider and configuration
  - [x] 1.1 Remove StrowalletProvider class and config file
    - Delete `app/Services/Providers/StrowalletProvider.php`
    - Delete `app/Services/StrowalletService.php` (if exists)
    - Delete `config/strowallet.php`
    - Remove `STROWALLET_*` environment variables from `.env.example`
    - Remove `scrollwallet DOC/` directory if it exists
    - _Requirements: 1.2, 1.3, 1.6, 9.5, 9.9_

  - [x] 1.2 Update ProviderManager to Flutterwave-only
    - Remove `use App\Services\Providers\StrowalletProvider` import from `app/Services/ProviderManager.php`
    - Update `createProviderInstance()` match statement to return `null` for any code other than `flutterwave`
    - Update `registerFromConfig()` to only register `FlutterwaveProvider` (remove Strowallet registration)
    - Ensure `provider()` throws `InvalidArgumentException` for non-flutterwave names
    - _Requirements: 1.1, 1.4, 1.5, 1.7, 1.8_

  - [x] 1.3 Update SeedProvidersFromConfig command
    - Remove Strowallet provider seeding block from `app/Console/Commands/SeedProvidersFromConfig.php`
    - Change `fallback_provider` system setting from `strowallet` to `flutterwave`
    - Remove any references to FossaPay, Paystack, SafeHaven, OnePipe in the seeder
    - _Requirements: 9.7, 9.8_

  - [x] 1.4 Remove Strowallet webhook route
    - Remove `Route::post('/webhooks/strowallet', ...)` from `routes/api.php`
    - Remove `handleStrowallet` method from `App\Http\Controllers\Api\V1\WebhookController` if it exists
    - _Requirements: 2.5, 2.6_

  - [x]* 1.5 Write property test for invalid provider rejection
    - **Property 1: Invalid provider rejection**
    - Test that any string not equal to `'flutterwave'` throws `InvalidArgumentException` when passed to `ProviderManager::provider()`
    - Use at minimum: `strowallet`, `paystack`, `fossapay`, `safehaven`, `onepipe`, and random strings
    - **Validates: Requirements 1.7, 5.3**

  - [x]* 1.6 Write property test for non-flutterwave DB records skipped
    - **Property 2: Non-flutterwave DB records are skipped**
    - Seed active provider records with various non-flutterwave codes and verify none appear in `availableProviders()`
    - **Validates: Requirements 1.8**

- [x] 2. Remove non-Flutterwave references from application code
  - [x] 2.1 Remove Paystack section from admin settings view
    - Remove the entire "Paystack Integration" section from `resources/views/admin/settings.blade.php` (the `paystack_secret_key` input, label, and surrounding container)
    - _Requirements: 2.1, 2.10_

  - [x] 2.2 Update VirtualAccountController provider validation
    - In `App\Http\Controllers\Api\V1\VirtualAccountController::store()`, change provider validation to `in:flutterwave` only
    - Remove bank-specific parameters (`nombank`, `palmpay`, `paga`, `safehaven`, `amucha`, `fidelity`) from validation rules
    - _Requirements: 2.8, 2.9_

  - [x] 2.3 Update DashboardController createVirtualAccount validation
    - In `app/Http/Controllers/Merchant/DashboardController::createVirtualAccount()`, change provider validation from `in:flutterwave,strowallet` to `in:flutterwave`
    - Also update `createVirtualAccountForCustomer()` method similarly
    - _Requirements: 1.9, 2.8_

  - [x] 2.4 Update exception handler sanitization
    - In `app/Exceptions/Handler.php`, update `sanitizeProviderDetails()` to sanitize `strowallet`, `fossapay`, `paystack`, `safehaven`, `onepipe` but NOT `flutterwave`
    - _Requirements: 2.7_

  - [x] 2.5 Remove Strowallet placeholder text from views
    - Search all blade templates for Strowallet references in placeholder attributes or text content and remove them
    - _Requirements: 1.9_

  - [x] 2.6 Remove direct Paystack/SafeHaven/OnePipe HTTP calls from controllers
    - Ensure no controller or service file contains direct HTTP calls to `api.paystack.co`, SafeHaven, OnePipe, or FossaPay domains (except the DashboardController `verifyBankAccount` which is handled in task 3.2)
    - _Requirements: 2.11_

  - [x]* 2.7 Write property test for error message sanitization
    - **Property 3: Error message sanitization**
    - Generate random error messages containing provider names and verify `sanitizeProviderDetails` replaces `strowallet`, `fossapay`, `paystack`, `safehaven`, `onepipe` but preserves `flutterwave`
    - **Validates: Requirements 2.7**

  - [x]* 2.8 Write property test for Virtual Account provider validation
    - **Property 4: Virtual Account API provider validation**
    - Submit various non-flutterwave strings as the `provider` parameter and verify 422 response
    - **Validates: Requirements 2.8**

- [x] 3. Implement backend bank list endpoint and resolution migration
  - [x] 3.1 Create bank list endpoint in merchant routes
    - Add a new route `GET /merchant/banks` (or similar) with `auth:merchant` middleware
    - Implement controller method that calls Flutterwave's `/v3/banks/NG` endpoint via `FlutterwaveProvider`
    - Cache the response in Redis with key `banks:NG` for 1 hour minimum, stale up to 24 hours
    - Return 503 with JSON error if Flutterwave API fails and no valid cache exists
    - Return cached data if Flutterwave API fails but cache exists within 24 hours
    - _Requirements: 6.1, 6.5, 6.6_

  - [x] 3.2 Migrate DashboardController verifyBankAccount to Flutterwave
    - Replace the Paystack HTTP call in `DashboardController::verifyBankAccount()` with `ProviderManager::resolveBankAccount()`
    - Remove the `paystack_secret_key` system setting lookup
    - Maintain the same response format (success/account_name or error)
    - _Requirements: 2.4, 6.4_

  - [x] 3.3 Update KYC page to use backend bank list
    - In `resources/views/merchant/kyc/create.blade.php`, replace the `fetch('https://api.paystack.co/bank...')` call with a call to the new backend `/merchant/banks` endpoint
    - Adapt the JavaScript to handle the new response format `{ success: true, data: [...] }`
    - _Requirements: 2.2, 6.2_

  - [x] 3.4 Update withdrawals page to use backend bank list
    - In `resources/views/merchant/withdrawals.blade.php`, replace the `fetch('https://api.paystack.co/bank...')` call with a call to the new backend `/merchant/banks` endpoint
    - Adapt the JavaScript to handle the new response format
    - _Requirements: 2.3, 6.3_

  - [x]* 3.5 Write unit tests for bank list endpoint
    - Test successful bank list retrieval and caching
    - Test fallback to cache when Flutterwave API fails
    - Test 503 response when no cache and API fails
    - _Requirements: 6.1, 6.5, 6.6_

- [x] 4. Checkpoint - Verify provider removal and bank migration
  - Ensure all tests pass, ask the user if questions arise.

- [x] 5. Fix email verification test failures
  - [x] 5.1 Update RegistrationTest redirect assertions
    - In `tests/Feature/Registration/RegistrationTest.php`, change all `assertRedirect` targets from `merchant.dashboard` (or `/merchant/dashboard`) to `merchant.email.verify.notice` route
    - Update methods: `test_individual_merchant_can_register_with_all_fields`, `test_registered_business_merchant_can_register_with_all_fields`, `test_merchant_is_redirected_to_dashboard_after_registration`
    - _Requirements: 3.1, 3.2_

  - [x] 5.2 Update MerchantGatingTest with email_verified_at
    - In `tests/Feature/Gating/MerchantGatingTest.php`, add `'email_verified_at' => now()` to the `createActiveMerchant` helper method
    - Ensure any test exercising routes protected by `EnsureEmailIsVerified` middleware creates merchants with verified email
    - For `createInactiveMerchant` without `email_verified_at`, expect redirect to `merchant.email.verify.notice`
    - _Requirements: 3.3, 3.4, 3.5, 3.6_

  - [x] 5.3 Fix remaining email verification test failures across test suite
    - Audit all Feature tests that create merchants and access protected routes
    - Add `'email_verified_at' => now()` to merchant factories/helpers where the test expects successful route access
    - Check `tests/Feature/Merchant/`, `tests/Feature/Kyc/`, `tests/Feature/Admin/` for affected tests
    - _Requirements: 3.4, 3.5_

  - [x]* 5.4 Write property test for unverified merchant route blocking
    - **Property 5: Unverified merchant route blocking**
    - For multiple protected routes, verify that merchants with `email_verified_at = null` are always redirected to `merchant.email.verify.notice`
    - **Validates: Requirements 3.3**

  - [x]* 5.5 Write property test for verified merchant route access
    - **Property 6: Verified merchant route access**
    - For multiple protected routes, verify that merchants with `email_verified_at` set, `kyc_status = approved`, `status = active` can access routes without redirect
    - **Validates: Requirements 3.5**

- [x] 6. Fix invalid enum value test failures
  - [x] 6.1 Audit and fix merchant enum values in test factories and helpers
    - Search all test files for merchant creation with invalid `status` values (use only: `active`, `inactive`, `suspended`, `frozen`)
    - Search all test files for merchant creation with invalid `kyc_status` values (use only: `pending`, `submitted`, `approved`, `rejected`)
    - Fix the MerchantFactory if it generates invalid values
    - _Requirements: 4.1, 4.2_

  - [x] 6.2 Audit and fix transaction and virtual account enum values in tests
    - Search all test files for transaction creation with invalid `type` values (use only: `deposit`, `withdrawal`)
    - Search all test files for transaction creation with invalid `status` values (use only: `pending`, `successful`, `failed`, `reversed`)
    - Search all test files for virtual account creation with invalid `status` values (use only: `active`, `inactive`, `closed`)
    - _Requirements: 4.3, 4.4, 4.5_

  - [x] 6.3 Audit and fix withdrawal enum values in tests
    - Search all test files for withdrawal creation with invalid `status` values (use only: `pending`, `approved`, `processing`, `completed`, `successful`, `failed`, `rejected`)
    - _Requirements: 4.6_

- [x] 7. Update provider-related tests to Flutterwave-only
  - [x] 7.1 Update ProviderFallbackOrderingPropertyTest
    - In `tests/Unit/ProviderFallbackOrderingPropertyTest.php`, replace all provider name arrays with `['flutterwave']` only
    - Remove references to `strowallet`, `paystack`, `safehaven`, `onepipe` from scenario generators
    - _Requirements: 5.1_

  - [x] 7.2 Update ProviderIsolationPropertyTest
    - In `tests/Unit/ProviderIsolationPropertyTest.php`, update `PROVIDER_IDENTIFIERS` constant to contain only `flutterwave`
    - Remove `fossapay`, `strowallet`, `paystack`, `safehaven`, `onepipe` from all test data factories
    - _Requirements: 5.2_

  - [x] 7.3 Update ProviderManagerErrorHandlingTest
    - In `tests/Unit/ProviderManagerErrorHandlingTest.php`, ensure tests verify that requesting `fossapay`, `strowallet`, `paystack`, `safehaven`, `onepipe`, and arbitrary strings throws `InvalidArgumentException`
    - _Requirements: 5.3_

  - [x] 7.4 Update ProcessProviderWebhookTest
    - In `tests/Unit/ProcessProviderWebhookTest.php`, remove `test_legacy_provider_uses_deposit_service` or any method passing `strowallet` as a provider argument
    - _Requirements: 5.4_

  - [x] 7.5 Update VirtualAccountServiceTest
    - In `tests/Unit/VirtualAccountServiceTest.php`, remove test cases specifying `strowallet` as a provider
    - Update `test_provider_fallback_uses_provider_manager_ordering` to use only `flutterwave`
    - _Requirements: 5.5_

  - [x] 7.6 Update AuditTrailTest
    - In `tests/Unit/AuditTrailTest.php`, use `flutterwave` as both `default_provider` and `fallback_provider` in all system settings test methods
    - _Requirements: 5.6_

  - [x] 7.7 Update FilterCorrectnessPropertyTest
    - In `tests/Feature/Admin/FilterCorrectnessPropertyTest.php`, change `$providerNames` array to `['flutterwave']` only
    - Update all seeded transaction `provider_name` values to `flutterwave`
    - _Requirements: 5.7_

- [x] 8. Checkpoint - Verify all test fixes
  - Ensure all tests pass, ask the user if questions arise.

- [x] 9. Rewrite public API documentation page
  - [x] 9.1 Create comprehensive documentation HTML content
    - Write complete API documentation as HTML content for the `pages` table (rendered via `PageController::showLegalPage`)
    - Include: navigable table of contents, authentication methods (Bearer token + API Key/Signature), all endpoint groups (Auth, Customers, Virtual Accounts, Transactions, Withdrawals)
    - Include: webhook payload format for `deposit.success`, `withdrawal.success`, `withdrawal.failed` events
    - Include: webhook signature verification with HMAC-SHA512 code examples in PHP and JavaScript
    - Include: virtual account creation flow with narration validation rules
    - Include: withdrawal/payout flow with status lifecycle
    - Include: error response format with error codes (INVALID_API_KEY, VALIDATION_ERROR, INSUFFICIENT_BALANCE, DUPLICATE_REFERENCE, INVALID_BANK_ACCOUNT, RATE_LIMIT_EXCEEDED, RESOURCE_NOT_FOUND)
    - Include: rate limiting information (60 req/min, headers, 429 response)
    - Ensure minimum 14px body text, syntax-highlighted code blocks, single-page layout
    - _Requirements: 7.1, 7.2, 7.3, 7.4, 7.5, 7.6, 7.7, 7.8, 7.9, 7.10, 7.11_

  - [x] 9.2 Create or update documentation database seeder
    - Create/update the seeder that inserts the documentation content into the `pages` table
    - Ensure the page is accessible at the `/documentation` route
    - Verify no references to Strowallet, Paystack, SafeHaven, OnePipe, FossaPay exist in the content
    - Replace any provider-specific internal fields with platform-defined fields
    - _Requirements: 7.5, 7.8, 7.11_

  - [x]* 9.3 Write property test for documentation provider isolation
    - **Property 7: Documentation provider isolation**
    - Fetch the documentation page content and verify it does not contain `strowallet`, `paystack`, `safehaven`, `onepipe`, `fossapay`, `flutterwave_reference`, `provider_transaction_id`, `provider_name`, or `provider_payload` (case-insensitive)
    - **Validates: Requirements 7.5, 7.11**

- [x] 10. Production readiness verification
  - [x] 10.1 Verify config/platform.php provider settings
    - Confirm `default_provider` is `flutterwave` and `fallback_provider` is `flutterwave` in `config/platform.php`
    - Verify no other config files reference non-Flutterwave providers as active/default
    - _Requirements: 9.3, 9.4, 9.8_

  - [x] 10.2 Verify .env.example contains only Flutterwave variables
    - Confirm all `STROWALLET_*` variables are removed from `.env.example`
    - Confirm no Paystack, SafeHaven, or OnePipe environment variables exist
    - _Requirements: 1.6, 9.6_

  - [x] 10.3 Scan for incomplete controller methods
    - Audit all files in `app/Http/Controllers/` for `TODO` comments, empty method bodies, or hardcoded stub data
    - Fix any incomplete implementations found
    - _Requirements: 9.1_

  - [x]* 10.4 Write property test for no 500 errors under normal operation
    - **Property 8: No 500 errors under normal operation**
    - For a representative set of defined routes with valid auth and params, verify responses are in 2xx-4xx range
    - **Validates: Requirements 9.2**

- [x] 11. Simplify Virtual Account Creation Flow
  - [x] 11.1 Update VirtualAccountController to accept simplified request
    - Change validation: require `customer_name` (string), `email` (email), `phone` (string), `narration` (string, 3-50 chars)
    - Make `customer_id` optional (for backward compatibility)
    - Remove `bvn` from accepted request fields
    - Remove `provider` from accepted request fields (always use flutterwave)
    - _Requirements: 10.1, 10.2, 10.3_

  - [x] 11.2 Update VirtualAccountService to inject merchant BVN internally
    - Fetch merchant's BVN from their KYC record in the database
    - If merchant has no BVN stored, return 422 with "KYC verification required. Please complete your BVN verification."
    - Parse `customer_name` into first_name and last_name
    - Generate unique `tx_ref` (e.g., `BGN-{merchant_id}-{timestamp}-{random}`)
    - Construct Flutterwave payload: email, phone, narration, is_permanent=true, bvn (merchant's), tx_ref, firstname, lastname
    - _Requirements: 10.4, 10.5, 10.11_

  - [x] 11.3 Ensure virtual account is stored linked to merchant
    - Store: merchant_id, customer_name, account_number, bank_name, account_name (narration), flutterwave_reference, tx_ref, provider_name='flutterwave', status='active'
    - If customer_id not provided, auto-create customer record from customer_name, email, phone
    - Ensure the virtual account is queryable by account_number for webhook routing
    - _Requirements: 10.6, 10.8_

  - [x] 11.4 Ensure merchant response contains only safe fields
    - Return only: account_number, bank_name, account_name
    - Never expose: BVN, flutterwave_reference, tx_ref, provider internals, secret keys
    - _Requirements: 10.7_

  - [x] 11.5 Verify webhook routing identifies merchant by account_number
    - When Flutterwave webhook arrives for a deposit, match account_number to stored virtual accounts
    - Credit the correct merchant's wallet
    - Forward webhook to merchant's webhook_url immediately (no intentional delay)
    - _Requirements: 10.8, 10.9_

  - [x] 11.6 Update documentation for simplified virtual account flow
    - Update the documentation page to show the simplified request: customer_name, email, phone, narration
    - Show example request and response
    - Do NOT mention BVN collection from end users
    - Do NOT expose internal flow or provider details
    - _Requirements: 10.12_

  - [x] 11.7 Write unit tests for simplified virtual account flow
    - Test successful creation with customer_name, email, phone, narration
    - Test merchant without BVN returns 422
    - Test narration becomes account_name
    - Test response contains only safe fields
    - Test virtual account is linked to correct merchant
    - _Requirements: 10.1-10.12_

- [x] 12. Final checkpoint - Run full test suite
  - Ensure all tests pass, ask the user if questions arise.

## Notes

- Tasks marked with `*` are optional and can be skipped for faster MVP
- Each task references specific requirements for traceability
- Checkpoints ensure incremental validation after major phases
- Property tests validate universal correctness properties from the design document
- Unit tests validate specific examples and edge cases
- The documentation rewrite (task 9) is the largest single task and can proceed in parallel with test fixes
- Historical database records with `provider_name = 'strowallet'` are preserved (not deleted)
- All enum values in tests must match MySQL column definitions exactly

## Task Dependency Graph

```json
{
  "waves": [
    { "id": 0, "tasks": ["1.1", "2.1", "6.1", "6.2", "6.3"] },
    { "id": 1, "tasks": ["1.2", "1.3", "1.4", "2.2", "2.3", "2.4", "2.5", "2.6"] },
    { "id": 2, "tasks": ["1.5", "1.6", "2.7", "2.8", "3.1", "5.1", "5.2"] },
    { "id": 3, "tasks": ["3.2", "3.3", "3.4", "5.3", "7.1", "7.2", "7.3", "7.4", "7.5", "7.6", "7.7"] },
    { "id": 4, "tasks": ["3.5", "5.4", "5.5", "9.1", "11.1", "11.2"] },
    { "id": 5, "tasks": ["9.2", "10.1", "10.2", "10.3", "11.3", "11.4", "11.5"] },
    { "id": 6, "tasks": ["9.3", "10.4", "11.6", "11.7"] }
  ]
}
```
