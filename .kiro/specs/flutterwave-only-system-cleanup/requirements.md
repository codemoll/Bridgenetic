# Requirements Document

## Introduction

This specification covers the complete cleanup of the Bridgenetic payment gateway to operate exclusively with Flutterwave as the sole payment provider. The scope includes: removing all non-Flutterwave provider code (Strowallet, Paystack references, SafeHaven, OnePipe, FossaPay remnants), fixing all 53 pre-existing test failures (email verification middleware redirects and invalid enum values), replacing Paystack-dependent bank verification with Flutterwave's resolve endpoint, rewriting the public API documentation page to reflect the Flutterwave-only architecture, and ensuring the entire system is production-ready with no broken features or incomplete implementations.

## Glossary

- **System**: The Bridgenetic payment gateway application (Laravel 12, PHP 8.3+)
- **Provider_Manager**: The `App\Services\ProviderManager` class responsible for registering and resolving payment providers
- **Flutterwave_Provider**: The `App\Services\Providers\FlutterwaveProvider` class implementing the PaymentProviderInterface for Flutterwave API
- **Strowallet_Provider**: The `App\Services\Providers\StrowalletProvider` class (to be removed)
- **Test_Suite**: The PHPUnit test suite located in `tests/` directory
- **Email_Verification_Middleware**: The `App\Http\Middleware\EnsureEmailIsVerified` middleware that gates access to merchant routes
- **Registration_Flow**: The merchant registration process including email verification redirect
- **Documentation_Page**: The public-facing API documentation page accessible at `/documentation`
- **Bank_Resolution_Service**: The functionality that resolves/verifies bank account numbers and names
- **Webhook_Route**: API endpoint that receives inbound payment notifications from Flutterwave
- **Admin_Settings_Page**: The admin panel settings page at `/admin/settings`
- **Merchant_KYC_Page**: The merchant KYC submission page that includes bank selection
- **Merchant_Withdrawal_Page**: The merchant withdrawal page that includes bank selection

## Requirements

### Requirement 1: Remove Strowallet Provider

**User Story:** As a platform maintainer, I want all Strowallet provider code removed from the system, so that the codebase is clean and only contains the active Flutterwave provider.

#### Acceptance Criteria

1. WHEN the System starts, THE Provider_Manager SHALL register only the Flutterwave_Provider
2. THE System SHALL NOT contain the file `app/Services/Providers/StrowalletProvider.php`
3. THE System SHALL NOT contain the file `config/strowallet.php`
4. THE Provider_Manager SHALL NOT reference or import the Strowallet_Provider class via use statements, class instantiation, or string-based class references
5. WHEN the Provider_Manager falls back to config-based registration, THE Provider_Manager SHALL register only the Flutterwave_Provider
6. THE System SHALL NOT contain any environment variables prefixed with `STROWALLET_` in `.env.example`
7. WHEN a provider code other than `flutterwave` is requested, THE Provider_Manager SHALL throw an InvalidArgumentException with a message indicating the requested provider name is not available
8. WHEN the Provider_Manager resolves a database provider record with a code other than `flutterwave`, THE Provider_Manager SHALL skip that record and not attempt to instantiate a provider class for it
9. THE System SHALL NOT contain Strowallet placeholder text in view templates (including form field placeholder attributes referencing Strowallet)

### Requirement 2: Remove All Non-Flutterwave Provider References

**User Story:** As a platform maintainer, I want all references to Paystack, SafeHaven, OnePipe, and FossaPay removed from application code, so that the system has a single clean provider path.

#### Acceptance Criteria

1. THE Admin_Settings_Page SHALL NOT display Paystack configuration fields (including the `paystack_secret_key` input and its "Paystack Integration" section in the API settings tab)
2. WHEN the Merchant_KYC_Page loads the bank selection dropdown, THE System backend SHALL return the bank list from the Flutterwave API endpoint instead of the frontend fetching directly from the Paystack API (`https://api.paystack.co/bank`)
3. WHEN the Merchant_Withdrawal_Page loads the bank selection dropdown, THE System backend SHALL return the bank list from the Flutterwave API endpoint instead of the frontend fetching directly from the Paystack API (`https://api.paystack.co/bank`)
4. THE Bank_Resolution_Service SHALL resolve bank accounts using the Flutterwave_Provider `resolveBankAccount` method, and THE Merchant_DashboardController `verifyBankAccount` method SHALL NOT call the Paystack Resolve Account API directly
5. THE Webhook_Route configuration SHALL contain only the Flutterwave webhook endpoint at `POST /api/webhooks/flutterwave`, and SHALL NOT contain routes for any other payment provider webhooks
6. THE System SHALL NOT contain a route for `POST /api/webhooks/strowallet`
7. THE System exception handler SHALL sanitize provider names `strowallet`, `fossapay`, `paystack`, `safehaven`, and `onepipe` from error messages by replacing them with a generic term, and SHALL NOT sanitize the name `flutterwave`
8. THE API Virtual Account controller SHALL accept only `flutterwave` as a valid provider parameter value, rejecting any other provider value with a 422 validation error response
9. THE API Virtual Account controller SHALL NOT accept bank-specific parameters (`nombank`, `palmpay`, `paga`, `safehaven`, `amucha`, `fidelity`) in its validation rules, rejecting requests containing these values with a 422 validation error response
10. THE Admin_Settings_Page platform settings SHALL NOT contain a `fallback_provider` field referencing non-Flutterwave providers (such as `strowallet`), and the `default_provider` field SHALL only accept `flutterwave` as a valid value
11. THE System codebase SHALL NOT contain direct HTTP calls to external Paystack, SafeHaven, OnePipe, or FossaPay API domains in any controller, service, or view file

### Requirement 3: Fix Email Verification Test Failures

**User Story:** As a developer, I want all registration and gating tests to pass, so that the test suite validates the correct email verification flow.

#### Acceptance Criteria

1. WHEN a merchant registers via POST to `/register` with valid data, THE Registration_Flow SHALL redirect to the email verification notice page at route `merchant.email.verify.notice` (HTTP 302 status)
2. THE Test_Suite registration tests SHALL assert redirect to `merchant.email.verify.notice` instead of `merchant.dashboard` in all successful registration test methods (`test_individual_merchant_can_register_with_all_fields`, `test_registered_business_merchant_can_register_with_all_fields`, `test_merchant_is_redirected_to_dashboard_after_registration`)
3. WHEN an unverified merchant (where `email_verified_at` is null) attempts to access a route protected by the `EnsureEmailIsVerified` middleware, THE Email_Verification_Middleware SHALL redirect to `merchant.email.verify.notice` (HTTP 302 status)
4. THE Test_Suite gating tests SHALL create merchants with `email_verified_at` set to `now()` in the `createActiveMerchant` helper and in any test that exercises routes protected by the `EnsureEmailIsVerified` middleware
5. WHEN a merchant has `email_verified_at` set to a non-null timestamp AND `kyc_status` set to `approved` AND `status` set to `active`, THE System SHALL allow access to all protected merchant routes without redirect
6. IF the `createInactiveMerchant` helper in gating tests creates a merchant without `email_verified_at`, THEN THE Test_Suite SHALL still expect the email verification redirect to `merchant.email.verify.notice` when that merchant accesses email-verified-gated routes

### Requirement 4: Fix Invalid Enum Value Test Failures

**User Story:** As a developer, I want all tests that create database records to use valid enum values, so that no test fails due to MySQL enum constraint violations.

#### Acceptance Criteria

1. THE Test_Suite SHALL use only valid `status` enum values (`active`, `inactive`, `suspended`, `frozen`) when creating merchant records
2. THE Test_Suite SHALL use only valid `kyc_status` enum values (`pending`, `submitted`, `approved`, `rejected`) when creating merchant records
3. THE Test_Suite SHALL use only valid `type` enum values (`deposit`, `withdrawal`) when creating transaction records
4. THE Test_Suite SHALL use only valid `status` enum values (`pending`, `successful`, `failed`, `reversed`) when creating transaction records
5. WHEN a test creates a virtual account record, THE Test_Suite SHALL use only valid `status` enum values (`active`, `inactive`, `closed`)
6. WHEN a test creates a withdrawal record, THE Test_Suite SHALL use only valid `status` enum values (`pending`, `approved`, `processing`, `completed`, `successful`, `failed`, `rejected`)

### Requirement 5: Update Provider Fallback and Isolation Tests

**User Story:** As a developer, I want all provider-related tests updated to reflect the Flutterwave-only architecture, so that tests validate the correct single-provider behavior.

#### Acceptance Criteria

1. THE ProviderFallbackOrderingPropertyTest SHALL test fallback behavior using only `flutterwave` as the single registered provider, removing all references to `strowallet`, `paystack`, `safehaven`, and `onepipe` from provider name arrays and scenario generators
2. THE ProviderIsolationPropertyTest SHALL reference only `flutterwave` as a provider name in the `PROVIDER_IDENTIFIERS` constant and in all test data factories, removing `fossapay`, `strowallet`, `paystack`, `safehaven`, and `onepipe`
3. THE ProviderManagerErrorHandlingTest SHALL test that requesting any non-existent provider throws InvalidArgumentException, using at minimum the removed provider names (`fossapay`, `strowallet`, `paystack`, `safehaven`, `onepipe`) and one arbitrary string as test inputs
4. THE ProcessProviderWebhookTest SHALL NOT contain test cases for Strowallet webhook processing, including removal of the `test_legacy_provider_uses_deposit_service` method or any method that passes `strowallet` as a provider argument
5. THE VirtualAccountServiceTest SHALL NOT contain test cases that specify `strowallet` as a provider, including removal or update of the `test_provider_fallback_uses_provider_manager_ordering` method to use only `flutterwave`
6. THE AuditTrailTest SHALL use `flutterwave` as both default and fallback provider values in all system settings test methods that set `default_provider` or `fallback_provider`
7. THE FilterCorrectnessPropertyTest SHALL use only `flutterwave` in the `$providerNames` array property and in all seeded transaction `provider_name` values
8. IF a test references a removed provider name (`fossapay`, `strowallet`, `paystack`, `safehaven`, `onepipe`) in any context other than verifying that the provider is rejected as non-existent, THEN THE test suite SHALL fail static analysis or code review

### Requirement 6: Provide Backend Bank List Endpoint

**User Story:** As a merchant, I want to select banks from a list provided by the System backend, so that bank selection does not depend on external third-party APIs called from the browser.

#### Acceptance Criteria

1. THE System SHALL expose a JSON endpoint at a merchant-accessible route that returns the list of Nigerian banks sourced from Flutterwave, where each bank entry contains at minimum a bank_name (string) and bank_code (string), and the response is returned within 5 seconds
2. WHEN the Merchant_KYC_Page loads, THE System SHALL fetch the bank list from the backend bank list endpoint via an asynchronous JavaScript request instead of calling Paystack directly from the browser
3. WHEN the Merchant_Withdrawal_Page loads, THE System SHALL fetch the bank list from the backend bank list endpoint via an asynchronous JavaScript request instead of calling Paystack directly from the browser
4. THE Bank_Resolution_Service SHALL call `ProviderManager::resolveBankAccount()` which delegates to the Flutterwave_Provider
5. IF the Flutterwave bank list API is unavailable or returns a non-successful response, THEN THE System SHALL return a previously cached bank list if a cache entry exists that is no older than 24 hours; otherwise THE System SHALL return an HTTP 503 response with a JSON error message indicating the bank list is temporarily unavailable
6. WHEN the bank list is successfully retrieved from Flutterwave, THE System SHALL cache the response for a minimum of 1 hour to reduce redundant external API calls

### Requirement 7: Rewrite Public API Documentation Page

**User Story:** As a merchant developer, I want the public API documentation to accurately reflect the Flutterwave-only payment flow, so that I can integrate with the API correctly.

#### Acceptance Criteria

1. THE Documentation_Page SHALL describe authentication using Bearer token (Sanctum) and API Key + Signature (HMAC-SHA256 via `X-Api-Key` and `X-Signature` headers) methods, including header names, example request headers, and instructions for obtaining credentials from the merchant dashboard
2. THE Documentation_Page SHALL document the following API endpoint groups with at least one request example and one success response example per endpoint: Authentication (register, login, logout), Customers (create, list, get), Virtual Accounts (create, list, get), Transactions (list, get by reference), and Withdrawals (create, list)
3. THE Documentation_Page SHALL describe the webhook payload format for `deposit.success`, `withdrawal.success`, and `withdrawal.failed` events, including the JSON structure with fields: `event`, `timestamp`, and `data` object containing transaction details
4. THE Documentation_Page SHALL include webhook signature verification instructions using HMAC-SHA512, with code examples in at least two programming languages showing how to compute and compare the `X-Bridgenetic-Signature` header value against the raw request body
5. THE Documentation_Page SHALL NOT reference Strowallet, Paystack, SafeHaven, OnePipe, or FossaPay in any text, code examples, or endpoint descriptions
6. THE Documentation_Page SHALL describe the virtual account creation flow using Flutterwave, including required request fields (customer_name, customer_email, bvn), narration validation rules (3-50 characters, alphanumeric with spaces/hyphens/apostrophes, no blacklisted words), and the expected response structure
7. THE Documentation_Page SHALL describe the withdrawal/payout flow using Flutterwave, including required request fields (amount, bank_code, account_number, account_name, narration), withdrawal status lifecycle (processing → completed or failed → reversed), and fee deduction behavior
8. THE Documentation_Page SHALL be accessible at the `/documentation` route and render as a single-page document with a navigable table of contents, readable typography (minimum 14px body text), and code blocks with syntax distinction from surrounding prose
9. THE Documentation_Page SHALL include error response format documentation listing at minimum the following error codes: INVALID_API_KEY, VALIDATION_ERROR, INSUFFICIENT_BALANCE, DUPLICATE_REFERENCE, INVALID_BANK_ACCOUNT, RATE_LIMIT_EXCEEDED, and RESOURCE_NOT_FOUND, each with a description and the associated HTTP status code
10. THE Documentation_Page SHALL include rate limiting information specifying the default limit (60 requests per minute per merchant), the response headers returned (`X-RateLimit-Limit`, `X-RateLimit-Remaining`, `X-RateLimit-Reset`), and the 429 response format including the `Retry-After` header
11. IF the Documentation_Page content references any provider-specific internal fields (flutterwave_reference, provider_transaction_id, provider_name, provider_payload), THEN THE Documentation_Page SHALL replace them with platform-defined fields (reference, transaction_id, status) to maintain provider isolation

### Requirement 8: Ensure All Tests Pass

**User Story:** As a developer, I want the entire test suite to pass with zero failures, so that the system is verified as production-ready.

#### Acceptance Criteria

1. WHEN the full test suite is executed via PHPUnit (both Unit and Feature test suites as defined in phpunit.xml), THE Test_Suite SHALL produce zero failures and zero errors across all test classes
2. THE Test_Suite SHALL include at least one test that asserts the Provider_Manager resolves Flutterwave as the default provider and that no FossaPay or Paystack provider class is registered or instantiated during provider resolution
3. THE Test_Suite SHALL include at least one test that asserts the EnsureEmailIsVerified middleware redirects or rejects requests from merchants whose email is not verified, and permits requests from merchants whose email is verified
4. THE Test_Suite SHALL include at least one test that asserts bank account resolution calls are routed to the Flutterwave POST /v3/accounts/resolve endpoint and that no Paystack bank resolution endpoint is called
5. WHEN any individual test is executed in isolation, THE Test_Suite SHALL produce the same pass/fail result as when executed as part of the full suite, confirming no inter-test dependencies exist

### Requirement 10: Virtual Account Creation Flow (Simplified)

**User Story:** As a merchant, I want to create virtual accounts by sending only customer_name, email, phone, and narration, so that I don't need to collect BVN from my customers or pre-create customer records.

#### Acceptance Criteria

1. THE Virtual Account API endpoint SHALL accept the following request body: `customer_name` (required, string), `email` (required, email), `phone` (required, string), `narration` (required, string, 3-50 chars)
2. THE Virtual Account API endpoint SHALL NOT require `customer_id` as a mandatory field — it SHALL be optional for backward compatibility
3. THE Virtual Account API endpoint SHALL NOT require or accept `bvn` from the merchant request
4. WHEN a virtual account creation request is received, THE System SHALL internally fetch the authenticated merchant's BVN from the merchant's KYC record in the database
5. THE System SHALL construct the Flutterwave API request by combining: merchant's stored BVN, customer email, customer phone, narration (as account name), `is_permanent: true`, a generated `tx_ref`, and parsed first/last name from `customer_name`
6. THE System SHALL store the created virtual account linked to the merchant with: `merchant_id`, `customer_name`, `account_number`, `bank_name`, `account_name` (narration), `flutterwave_reference`, `tx_ref`, `provider_name`, `status`
7. THE System SHALL return to the merchant only: `account_number`, `bank_name`, `account_name` — never exposing BVN, Flutterwave secret keys, internal references, or provider architecture
8. WHEN a Flutterwave webhook is received for a deposit on a virtual account, THE System SHALL identify the owning merchant by matching the `account_number` in the stored virtual accounts table
9. WHEN a deposit is confirmed, THE System SHALL forward the webhook to the merchant's configured webhook URL in real-time with zero intentional delay
10. THE narration field SHALL become the `account_name` on the created virtual account (this is what appears on the bank account)
11. IF the merchant does not have a BVN stored in their KYC record, THEN THE System SHALL return HTTP 422 with message "KYC verification required. Please complete your BVN verification."
12. THE Documentation_Page SHALL document this simplified flow showing merchants only need to send: customer_name, email, phone, narration — and SHALL NOT mention BVN collection from end users

### Requirement 9: Production Readiness

**User Story:** As a platform operator, I want the system to be fully functional with no incomplete implementations, so that it can be deployed to production confidently.

#### Acceptance Criteria

1. THE System SHALL have no incomplete controller methods (no `TODO` comments, no methods returning only hardcoded stub data without business logic, and no empty method bodies) across all files in `app/Http/Controllers/`
2. WHEN any defined route is called with valid authentication and valid parameters, THE System SHALL return a response with an HTTP status code in the 2xx–4xx range (no 500 errors) under normal operation where the database is reachable and required environment variables are set
3. THE System default provider setting in `config/platform.php` SHALL be `flutterwave`
4. THE System fallback provider setting in `config/platform.php` SHALL be `flutterwave`
5. WHEN the `scrollwallet DOC/` directory exists, THE System cleanup SHALL remove it as it contains obsolete Strowallet documentation
6. THE System `.env.example` SHALL contain only Flutterwave provider environment variables (no Strowallet, Paystack, SafeHaven, or OnePipe variables)
7. THE System `SeedProvidersFromConfig` command SHALL seed only the Flutterwave provider record and SHALL NOT seed any Strowallet, Paystack, SafeHaven, or OnePipe provider records
8. THE System SHALL have consistent provider references throughout all configuration files, seeders, and application code, meaning: the only payment provider name referenced as active or default in `config/`, `database/seeders/`, and `app/` directories SHALL be `flutterwave`
9. IF the file `config/strowallet.php` exists, THEN THE System SHALL remove it to ensure no obsolete provider configuration remains
