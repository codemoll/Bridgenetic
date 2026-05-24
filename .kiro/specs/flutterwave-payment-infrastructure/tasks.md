# Implementation Plan: Flutterwave Payment Infrastructure

## Overview

This plan replaces all FossaPay integrations with Flutterwave as the primary payment provider in Bridgenetic. Implementation follows an additive approach: extend the existing `PaymentProviderInterface`, introduce `FlutterwaveProvider`, enhance existing services (FeeService, WebhookService, WalletService), add new services (NarrationValidator, ReconciliationService, ProviderHealthService, FraudDetectionService), create required database migrations, and wire queue jobs for asynchronous processing.

## Tasks

- [x] 1. Database migrations and schema extensions
  - [x] 1.1 Create migration to add Flutterwave columns to existing tables
    - Add `provider_fee` (decimal 16,2 default 0), `bridgenetic_fee` (decimal 16,2 default 0), `flutterwave_reference` (varchar 255 nullable unique), `verified_at` (timestamp nullable) to `transactions` table
    - Add `bank_code` (varchar 10 nullable), `flutterwave_reference` (varchar 255 nullable), `failure_reason` (text nullable), `retry_count` (tinyint default 0), `approved_at` (timestamp nullable), `processed_at` (timestamp nullable) to `withdrawals` table
    - Add `health_status` (enum: operational, degraded, down; default operational), `last_health_check_at` (timestamp nullable) to `providers` table
    - Add `delivery_attempts` (tinyint default 0), `last_attempt_at` (timestamp nullable), `completed_at` (timestamp nullable) to `webhook_logs` table
    - Include reversible `down()` method that drops only the newly added columns
    - _Requirements: 18.4, 18.5_

  - [x] 1.2 Create migration for `webhook_deliveries` table
    - Columns: id (bigint PK), webhook_log_id (bigint FK to webhook_logs), attempt_number (tinyint), http_status (smallint nullable), response_time_ms (int nullable), response_body (text nullable), status (enum: pending, success, failed), scheduled_at (timestamp), attempted_at (timestamp nullable), created_at (timestamp)
    - Add index on `webhook_log_id`
    - _Requirements: 9.4, 18.1_

  - [x] 1.3 Create migration for `narration_blacklist` table
    - Columns: id (bigint PK), word (varchar 100), category (enum: blacklist, bank, institution, government, fraud_pattern), is_active (boolean default true), created_at, updated_at
    - Add composite index on `(is_active, category)`
    - _Requirements: 4.1, 4.6, 18.1_

  - [x] 1.4 Create migration for `reconciliation_logs` table
    - Columns: id (bigint PK), type (enum: missing, mismatch, duplicate, recovered), transaction_id (bigint nullable FK to transactions), provider_reference (varchar 255 nullable), details (json), status (enum: pending, resolved, ignored), resolved_at (timestamp nullable), created_at (timestamp)
    - Add indexes on `transaction_id` and `(status, type)`
    - _Requirements: 14.1, 14.2, 18.1_

  - [x] 1.5 Create migration for performance indexes
    - Add `idx_transactions_flutterwave_ref` on `transactions(flutterwave_reference)`
    - Add `idx_transactions_merchant_status_type` on `transactions(merchant_id, status, type)`
    - Add `idx_virtual_accounts_merchant_status` on `virtual_accounts(merchant_id, status)`
    - Add `idx_wallet_ledgers_merchant_type` on `wallet_ledgers(merchant_id, type)`
    - Add `idx_withdrawals_merchant_status` on `withdrawals(merchant_id, status)`
    - Add `idx_webhook_logs_merchant_status` on `webhook_logs(merchant_id, status)`
    - Add `idx_provider_logs_provider_created` on `provider_logs(provider_name, created_at)`
    - Add `idx_narration_blacklist_active` on `narration_blacklist(is_active, category)`
    - _Requirements: 18.5_


- [x] 2. Extend PaymentProviderInterface and create FlutterwaveProvider
  - [x] 2.1 Extend `PaymentProviderInterface` with new method signatures
    - Add `initiateTransfer(array $data): array` method
    - Add `resolveBankAccount(string $accountNumber, string $bankCode): array` method
    - Add `getBanks(?string $country = 'NG'): array` method
    - Update existing `FossaPayProvider` and `StrowalletProvider` to implement new methods (throw `\BadMethodCallException` for unsupported operations)
    - _Requirements: 2.1, 2.7, 19.4_

  - [x] 2.2 Create `FlutterwaveProvider` implementing `PaymentProviderInterface`
    - Create `app/Services/Providers/FlutterwaveProvider.php`
    - Constructor accepts optional `$baseUrl`, `$secretKey`, `$webhookSecretHash` with config fallbacks from `config/flutterwave.php`
    - Implement `name()` returning `'flutterwave'`
    - Implement `createVirtualAccount()` calling POST `/v3/virtual-account-numbers` with email, narration, is_permanent, bvn, tx_ref mapping
    - Implement `verifyTransaction()` calling GET `/v3/transactions/{id}/verify`
    - Implement `initiateTransfer()` calling POST `/v3/transfers`
    - Implement `resolveBankAccount()` calling POST `/v3/accounts/resolve`
    - Implement `getBanks()` calling GET `/v3/banks/{country}`
    - Implement `verifyWebhook()` using HMAC-SHA512 of raw body with webhook_secret_hash
    - Implement `parseWebhookPayload()` normalizing Flutterwave webhook to internal format
    - Implement `isAvailable()` checking secretKey is configured
    - Log all API calls (endpoint, request payload excluding secrets, response status, response time, response payload) to `provider_logs`
    - Return structured `['success' => bool, 'data' => [...], 'message' => '...']` format on all methods
    - _Requirements: 2.1, 2.2, 2.3, 2.4, 2.5, 2.6, 2.8, 5.1, 17.1, 19.1_

  - [x] 2.3 Create `config/flutterwave.php` configuration file
    - Define keys: `base_url`, `secret_key`, `public_key`, `webhook_secret_hash`, `encryption_key`
    - All values sourced from environment variables: `FLUTTERWAVE_BASE_URL`, `FLUTTERWAVE_SECRET_KEY`, `FLUTTERWAVE_PUBLIC_KEY`, `FLUTTERWAVE_WEBHOOK_SECRET_HASH`, `FLUTTERWAVE_ENCRYPTION_KEY`
    - Default `base_url` to `https://api.flutterwave.com`
    - _Requirements: 2.1, 20.5_

  - [x] 2.4 Write property test for webhook signature verification (Property 6)
    - **Property 6: Webhook Signature Verification**
    - Generate 100+ random request bodies and secret hashes
    - Assert: HMAC-SHA512 of body with correct secret passes `verifyWebhook()`
    - Assert: HMAC-SHA512 with wrong secret or tampered body fails `verifyWebhook()`
    - **Validates: Requirements 5.1, 20.1**

  - [x] 2.5 Write unit tests for FlutterwaveProvider
    - Mock HTTP client for each API endpoint
    - Test successful and error responses for createVirtualAccount, verifyTransaction, initiateTransfer, resolveBankAccount, getBanks
    - Test provider_logs are created on each API call
    - Test isAvailable returns false when secretKey is empty
    - _Requirements: 2.1–2.8_

- [x] 3. Update ProviderManager and remove FossaPay
  - [x] 3.1 Update `ProviderManager` to register FlutterwaveProvider
    - Add `'flutterwave'` case in `createProviderInstance()` match statement instantiating `FlutterwaveProvider` with `$dbProvider->base_url`, `$dbProvider->api_key`, `$dbProvider->secret_key`
    - Update `registerFromConfig()` fallback to register `FlutterwaveProvider` instead of `FossaPayProvider`
    - Update default provider resolution to use `'flutterwave'` as fallback
    - Keep `StrowalletProvider` registration intact
    - _Requirements: 2.1, 2.7, 3.6_

  - [x] 3.2 Remove FossaPay provider code and references
    - Delete `app/Services/Providers/FossaPayProvider.php`
    - Delete `app/Services/FossaPayService.php`
    - Delete `app/Jobs/ProcessFossaPayWebhook.php`
    - Remove `'fossapay'` case from `ProviderManager::createProviderInstance()`
    - Remove FossaPay import statements from `ProviderManager`
    - Update `SystemSetting` seed/config where default_provider or fallback_provider references `'fossapay'` to reference `'flutterwave'`
    - Remove any FossaPay-specific webhook routes, environment variables from `.env.example`
    - Preserve all existing database records where `provider_name = 'fossapay'`
    - _Requirements: 1.1, 1.2, 1.3, 1.4_

  - [x] 3.3 Add graceful error handling for removed FossaPay references
    - In `ProviderManager::provider()`, when an unregistered provider name is requested, throw `\InvalidArgumentException` with message "Provider [{name}] is not available"
    - Ensure API controllers catch this exception and return a structured JSON error (HTTP 400) without crashing
    - _Requirements: 1.5_

  - [x] 3.4 Write property test for provider fallback ordering (Property 13)
    - **Property 13: Provider Fallback Ordering**
    - Generate scenarios with varying provider availability states
    - Assert: system attempts providers in priority order (default first, then fallback)
    - Assert: returns success from first available provider that succeeds
    - Assert: returns error only if all providers fail
    - **Validates: Requirements 3.6**


- [x] 4. Checkpoint - Verify migrations and provider layer
  - Ensure all migrations run successfully, FlutterwaveProvider is registered, FossaPay code is removed, and existing tests pass. Ask the user if questions arise.

- [x] 5. NarrationValidator service
  - [x] 5.1 Create `NarrationValidator` service
    - Create `app/Services/NarrationValidator.php`
    - Implement `validate(string $narration): ValidationResult` returning pass/fail with matched rule and category
    - Implement `checkLength()`: min 3, max 50 characters
    - Implement `checkCharacterSet()`: only alphanumeric, spaces, hyphens, apostrophes (regex: `/^[a-zA-Z0-9 \-']+$/`)
    - Implement `checkBlacklist()`: case-insensitive partial match against `narration_blacklist` table entries where `is_active = true` and `category = 'blacklist'`
    - Implement `checkInstitutionNames()`: case-insensitive match against entries with categories `bank`, `institution`, `government`
    - Implement `checkFraudPatterns()`: detect personal name + institutional keyword combos, all-numeric narrations
    - Return `ValidationResult` DTO with `passed`, `failedRule`, `category`, `message` properties
    - Log rejected narrations to audit trail with merchant_id, narration, matched rule, timestamp
    - _Requirements: 4.1, 4.2, 4.3, 4.4, 4.5_

  - [x] 5.2 Create `ValidationResult` DTO class
    - Create `app/DTOs/ValidationResult.php`
    - Properties: `bool $passed`, `?string $failedRule`, `?string $category`, `?string $message`
    - Static factory methods: `ValidationResult::pass()`, `ValidationResult::fail(string $rule, string $category, string $message)`
    - _Requirements: 4.1_

  - [x] 5.3 Create narration blacklist database seeder
    - Create `database/seeders/NarrationBlacklistSeeder.php`
    - Seed common bank names (GTBank, Access Bank, First Bank, UBA, Zenith, etc.)
    - Seed financial institution names (CBN, SEC, NDIC, etc.)
    - Seed government agency names (EFCC, FIRS, NPC, etc.)
    - Seed common fraud patterns and prohibited words
    - _Requirements: 4.1, 4.2, 4.6_

  - [x] 5.4 Write property test for narration validation — invalid narrations rejected (Property 1)
    - **Property 1: Narration Validation — Invalid Narrations Rejected**
    - Generate 100+ narrations that violate at least one rule (too short, too long, invalid chars, contains blacklisted word, contains institution name, matches fraud pattern)
    - Assert: NarrationValidator rejects each and returns the matched rule category
    - **Validates: Requirements 4.1, 4.2, 4.3, 4.4**

  - [x] 5.5 Write property test for narration validation — valid narrations accepted (Property 2)
    - **Property 2: Narration Validation — Valid Narrations Accepted**
    - Generate 100+ narrations that are 3-50 chars, alphanumeric/spaces/hyphens/apostrophes only, not in blacklist, not institution names, not fraud patterns
    - Assert: NarrationValidator accepts each
    - **Validates: Requirements 4.4, 4.5**

- [x] 6. Enhanced FeeService with capped fees
  - [x] 6.1 Enhance `FeeService` to support percentage + fixed + capped fee model
    - Update `calculateDepositFee()` to return array: `['total' => x, 'provider_fee' => y, 'platform_fee' => z]`
    - Add fee cap logic: `total_fee = min(cap, (amount × percentage / 100) + fixed_amount)`
    - Read `platform_fee_cap` from SystemSetting (default: no cap / PHP_FLOAT_MAX)
    - Read `provider_fee_percentage` and `provider_fee_fixed` from SystemSetting
    - Ensure `net_amount = amount - total_fee` and `net_amount >= 0`
    - Keep existing `getWithdrawalFee()`, `getMinWithdrawal()`, `getMaxWithdrawal()` methods
    - _Requirements: 6.1, 6.2, 6.3, 6.5_

  - [x] 6.2 Write property test for fee calculation correctness (Property 3)
    - **Property 3: Fee Calculation Correctness**
    - Generate 100+ random positive amounts and valid fee configurations (percentage ≥ 0, fixed ≥ 0, optional cap > 0)
    - Assert: total_fee = min(cap, (amount × percentage / 100) + fixed_amount)
    - Assert: net_amount = amount − total_fee
    - Assert: net_amount ≥ 0
    - **Validates: Requirements 6.1, 6.2**


- [x] 7. Enhanced WalletService with pending balance and reversals
  - [x] 7.1 Enhance `WalletService` with pending balance and withdrawal lifecycle
    - Add `debitForWithdrawal(Merchant $merchant, float $amount, float $fee, string $reference): WalletLedger` — debits `amount + fee` from `available_balance`, adds `amount` to `pending_balance`
    - Add `completeWithdrawal(Merchant $merchant, float $amount, string $reference): WalletLedger` — debits `amount` from `pending_balance`, adds to `withdrawn_balance`
    - Add `reverseWithdrawal(Merchant $merchant, float $amount, float $fee, string $reference): WalletLedger` — returns `amount` from `pending_balance` to `available_balance`, returns `fee` to `available_balance`
    - All operations use `DB::transaction()` with `lockForUpdate()` for row-level locking
    - Validate `available_balance >= amount + fee` before debit, throw `InsufficientBalanceException` if not
    - Ensure `available_balance` never becomes negative (reject within transaction before commit)
    - _Requirements: 7.1, 7.2, 7.3, 7.4, 7.5, 7.6, 7.7, 7.8_

  - [x] 7.2 Write property test for balance ledger arithmetic (Property 4)
    - **Property 4: Balance Ledger Arithmetic**
    - Generate 100+ random sequences of credits and debits starting from balance 0
    - Assert: available_balance = sum(credits) - sum(successful debits)
    - Assert: available_balance never negative
    - Assert: each ledger entry balance_after = balance_before ± amount
    - **Validates: Requirements 7.1, 7.2, 7.3, 7.8**

  - [x] 7.3 Write property test for withdrawal reversal (Property 5)
    - **Property 5: Withdrawal Reversal Restores Balance**
    - Generate 100+ scenarios: credit merchant, initiate withdrawal, then fail/reverse
    - Assert: available_balance after reversal = available_balance before withdrawal
    - Assert: pending_balance returns to 0 after reversal
    - **Validates: Requirements 7.5, 8.5**

  - [x] 7.4 Write property test for insufficient balance rejection (Property 14)
    - **Property 14: Insufficient Balance Rejection**
    - Generate 100+ scenarios where withdrawal amount + fee > available_balance
    - Assert: request is rejected without modifying any balance
    - Assert: error indicates insufficient funds with available and required amounts
    - **Validates: Requirements 7.7, 8.1**

- [x] 8. Inbound webhook processing (Flutterwave)
  - [x] 8.1 Update `Api/V1/WebhookController` for Flutterwave webhook handling
    - Add `flutterwave(Request $request)` method at route POST `/api/webhooks/flutterwave`
    - Verify HMAC-SHA512 signature from `verif-hash` header against configured webhook secret hash
    - Return HTTP 401 with logged IP + timestamp if signature fails
    - Check idempotency: if `flutterwave_reference` already exists in transactions, return HTTP 200 immediately
    - Store raw payload in `provider_logs` with provider_name = 'flutterwave'
    - Return HTTP 200 immediately (within 5 seconds)
    - Dispatch `ProcessProviderWebhook` job with provider name and raw payload
    - Register route in `routes/api.php`
    - _Requirements: 5.1, 5.2, 5.3, 5.7, 5.8_

  - [x] 8.2 Update `ProcessProviderWebhook` job for Flutterwave verification flow
    - Call `ProviderManager::verifyTransaction('flutterwave', ['id' => $transactionId])` with 30-second timeout
    - Validate amount and currency from verification match webhook payload
    - If mismatch: reject transaction, log mismatch details, do NOT credit balance
    - If verification fails (network/non-success): rely on job retry (3 attempts with backoff)
    - On success: calculate fees via `FeeService`, create transaction record with `provider_fee`, `bridgenetic_fee`, `net_amount`, `flutterwave_reference`, `verified_at`
    - Credit merchant via `WalletService::credit()` with net_amount
    - Dispatch merchant webhook via `WebhookService::dispatch()` with event `deposit.success`
    - Set job `$tries = 3` and `$backoff = [60, 300, 900]` (1, 5, 15 minutes)
    - _Requirements: 5.4, 5.5, 5.6, 5.8, 5.9_

  - [x] 8.3 Write property test for deposit idempotency (Property 7)
    - **Property 7: Deposit Idempotency**
    - Generate 100+ valid webhook payloads, process each twice
    - Assert: second processing does NOT create duplicate transaction
    - Assert: second processing does NOT credit merchant balance again
    - **Validates: Requirements 5.3, 14.3**

  - [x] 8.4 Write property test for amount mismatch rejection (Property 8)
    - **Property 8: Amount Mismatch Rejection**
    - Generate 100+ payloads where verification amount differs from webhook amount
    - Assert: transaction is rejected
    - Assert: merchant balance is NOT credited
    - **Validates: Requirements 5.9**


- [x] 9. Checkpoint - Verify core payment flow
  - Ensure webhook processing, fee calculation, balance crediting, and idempotency work end-to-end. Run all tests. Ask the user if questions arise.

- [x] 10. Enhanced WebhookService for outbound merchant webhooks
  - [x] 10.1 Enhance `WebhookService` with HMAC-SHA512 signing and delivery tracking
    - Update `signPayload()` to use HMAC-SHA512 (already uses sha512, confirm consistency)
    - Update `dispatch()` to set `X-Bridgenetic-Signature` header (rename from `X-Gateway-Signature`)
    - Create `WebhookDelivery` model for `webhook_deliveries` table
    - _Requirements: 9.1, 9.2_

  - [x] 10.2 Update `SendMerchantWebhook` job with delivery logging and retry schedule
    - Log each delivery attempt to `webhook_deliveries` table: attempt_number, http_status, response_time_ms, response_body (first 1000 chars), status
    - Enforce 10-second connection and response timeout per attempt
    - Retry schedule: delays of 1, 5, 15, 30 minutes (4 retries total)
    - On all retries exhausted: mark delivery as failed, create admin notification via `NotificationService`
    - Skip delivery (no log entry) if merchant has no `webhook_url`
    - Update webhook_logs with `delivery_attempts`, `last_attempt_at`, `completed_at`
    - _Requirements: 9.3, 9.4, 9.5, 9.6, 9.7_

  - [x] 10.3 Write property test for outbound webhook signature correctness (Property 10)
    - **Property 10: Outbound Webhook Signature Correctness**
    - Generate 100+ random payloads and merchant secret keys
    - Assert: X-Bridgenetic-Signature = hex HMAC-SHA512 of JSON payload with merchant secret_key
    - Assert: recipient can verify signature by recomputing same HMAC
    - **Validates: Requirements 9.2**

- [x] 11. Withdrawal and payout system
  - [x] 11.1 Update `WithdrawalService` for Flutterwave payout flow
    - Validate withdrawal amount + fee does not exceed available_balance
    - Resolve merchant bank account via `ProviderManager::resolveBankAccount()`
    - Debit balance via `WalletService::debitForWithdrawal()`
    - Implement configurable approval workflow: auto-approve below threshold (from SystemSetting `auto_approve_withdrawal_threshold`), manual approval above
    - Dispatch `ProcessPayout` job for approved withdrawals
    - Store `bank_code`, `flutterwave_reference`, `failure_reason`, `retry_count`, `approved_at`, `processed_at` on withdrawal record
    - _Requirements: 8.1, 8.2, 8.3, 8.4, 8.7_

  - [x] 11.2 Create `ProcessPayout` queue job
    - Create `app/Jobs/ProcessPayout.php`
    - Call `ProviderManager::initiateTransfer()` with merchant settlement bank details
    - On success: update withdrawal status to 'completed', call `WalletService::completeWithdrawal()`, set `processed_at`, dispatch merchant webhook `withdrawal.completed`
    - On failure: increment `retry_count`, if retries < 3 release job with backoff, else mark withdrawal as 'failed', call `WalletService::reverseWithdrawal()`, set `failure_reason`, dispatch merchant webhook `withdrawal.failed`, notify merchant via email
    - Set `$tries = 3`, `$backoff = [60, 300, 900]`
    - _Requirements: 8.3, 8.5, 8.6_

  - [x] 11.3 Write unit tests for withdrawal flow
    - Test successful withdrawal: balance debit → payout → completion → balance update
    - Test failed payout: reversal restores balance
    - Test insufficient balance rejection
    - Test auto-approve vs manual approval threshold
    - _Requirements: 8.1–8.6_

- [x] 12. Virtual account creation with narration validation
  - [x] 12.1 Update `VirtualAccountService` to integrate NarrationValidator and Flutterwave
    - Inject `NarrationValidator` dependency
    - Before calling provider, validate narration via `NarrationValidator::validate()`
    - If validation fails: return HTTP 422 with descriptive message (category of prohibited name matched)
    - Assemble Flutterwave payload: email, narration (account_name), is_permanent=true, bvn, tx_ref, firstname, lastname, phone
    - Use `ProviderManager::createVirtualAccount()` which handles fallback ordering
    - On success: store account_number, account_name, bank_name, provider_reference, provider_name, provider_payload with status 'active'
    - On failure: return HTTP 422 without exposing provider-specific internal error details
    - Validate customer_id belongs to authenticated merchant (return 404 if not)
    - _Requirements: 3.1, 3.2, 3.3, 3.4, 3.5, 3.6, 3.7, 4.1, 4.5_

  - [x] 12.2 Write unit tests for virtual account creation
    - Test successful creation with valid narration
    - Test narration validation rejection (blacklisted word, institution name, fraud pattern, length, charset)
    - Test customer not found (404)
    - Test provider failure (422 without internal details)
    - Test provider fallback when primary is unavailable
    - _Requirements: 3.1–3.7, 4.1–4.5_


- [x] 13. Provider health monitoring
  - [x] 13.1 Create `ProviderHealthService`
    - Create `app/Services/ProviderHealthService.php`
    - Implement `getMetrics(string $providerName): array` — returns availability %, avg response time, error rate, status, request count, last check timestamp
    - Implement `calculateAvailability(string $providerName, int $windowMinutes = 5): float` — percentage of calls with HTTP < 500 in rolling window
    - Implement `calculateErrorRate(string $providerName, int $windowMinutes = 5): float` — percentage of calls with HTTP >= 500
    - Implement `checkAndAlert(string $providerName): void` — if error rate > threshold (default 10%) AND sample size >= 10, update provider `health_status` to 'degraded', create admin notification
    - If error rate drops below threshold for one full window: update status back to 'operational'
    - Read threshold and window from SystemSettings (configurable)
    - Query `provider_logs` table with time-windowed queries
    - _Requirements: 17.1, 17.2, 17.3, 17.4, 17.5_

  - [x] 13.2 Write property test for provider health state machine (Property 11)
    - **Property 11: Provider Health State Machine**
    - Generate 100+ sequences of API responses (mix of success/5xx) within rolling windows
    - Assert: if error rate > threshold AND sample >= 10, status = 'degraded'
    - Assert: if error rate drops below threshold for full window, status = 'operational'
    - **Validates: Requirements 17.2, 17.3, 17.5**

- [x] 14. Fraud detection service
  - [x] 14.1 Create `FraudDetectionService`
    - Create `app/Services/FraudDetectionService.php`
    - Implement `checkDepositVelocity(VirtualAccount $account): bool` — >5 deposits to same account in configurable window (default 5 min)
    - Implement `checkWithdrawalAmount(Withdrawal $withdrawal): bool` — exceeds max withdrawal threshold
    - Implement `checkWithdrawalFailureRate(Merchant $merchant): bool` — >3 failed withdrawals in 1 hour
    - Implement `flagSuspicious(string $category, Model $entity, array $context): void` — creates admin notification, logs audit with category 'fraud_alert', holds transaction for manual review
    - Integrate into `ProcessProviderWebhook` job (check deposit velocity after crediting)
    - Integrate into `WithdrawalService` (check amount and failure rate before processing)
    - _Requirements: 20.2, 20.7, 12.3_

  - [x] 14.2 Write property test for fraud detection threshold alerting (Property 12)
    - **Property 12: Fraud Detection Threshold Alerting**
    - Generate 100+ sequences of deposits to same virtual account
    - Assert: if >5 deposits in configured window, activity is flagged as suspicious
    - Assert: admin notification is created with category 'fraud_alert'
    - **Validates: Requirements 20.2, 20.7**

- [x] 15. Reconciliation service and scheduled job
  - [x] 15.1 Create `ReconciliationService`
    - Create `app/Services/ReconciliationService.php`
    - Implement `reconcile(): array` — compares internal transactions with Flutterwave records for configurable lookback period
    - Implement `detectDiscrepancies(): Collection` — finds missing (webhook received but no transaction), mismatched (amounts differ), duplicate (same flutterwave_reference)
    - Implement `autoRecover(Transaction $transaction): bool` — for missed webhooks, re-verify with Flutterwave and credit balance if confirmed
    - Log all findings to `reconciliation_logs` table with type, details, status
    - Flag discrepancies for manual review, notify administrators
    - _Requirements: 14.1, 14.2, 14.3, 14.4_

  - [x] 15.2 Create `ReconciliationJob` scheduled job
    - Create `app/Jobs/ReconciliationJob.php`
    - Dispatch `ReconciliationService::reconcile()` on schedule
    - Register in `app/Console/Kernel.php` with configurable frequency (default: every 15 minutes via SystemSetting)
    - Set `$tries = 1`, `$timeout = 90`
    - _Requirements: 14.5, 15.1_

  - [x] 15.3 Write unit tests for reconciliation service
    - Test detection of missing transactions
    - Test detection of amount mismatches
    - Test duplicate detection via flutterwave_reference
    - Test auto-recovery flow
    - _Requirements: 14.1–14.5_

- [x] 16. Checkpoint - Verify services layer
  - Ensure ProviderHealthService, FraudDetectionService, ReconciliationService, and NarrationValidator all function correctly. Run all tests. Ask the user if questions arise.


- [x] 17. API authentication and security enhancements
  - [x] 17.1 Enhance `VerifyApiKey` and `VerifySignature` middleware
    - Ensure `VerifyApiKey` checks `X-Api-Key` header, validates key exists and is active, returns 401 with reason on failure
    - Ensure `VerifySignature` computes HMAC-SHA256 of request body using merchant API secret, compares to `X-Signature` header, returns 401 on mismatch
    - Add IP whitelist check: if merchant has `ip_whitelist` configured (JSON array), reject requests from non-whitelisted IPs with 403
    - Encrypt stored API credentials using Laravel encryption (`Crypt::encryptString` / `Crypt::decryptString`)
    - _Requirements: 11.1, 11.2, 11.6, 11.7, 11.8_

  - [x] 17.2 Enhance rate limiting configuration
    - Configure rate limiting per merchant (configurable 10-1000 req/min, default 60) using Laravel's `RateLimiter`
    - Identify by authenticated merchant ID or IP for unauthenticated requests
    - Return 429 with `Retry-After` header on limit exceeded
    - Store per-merchant rate limit in `merchants` table or `system_settings`
    - _Requirements: 11.4, 11.5_

  - [x] 17.3 Update `ApiKeyService` for key regeneration
    - On key generation: deactivate all previous active keys for merchant
    - Return new API key and secret in response (secret shown only once)
    - Log regeneration event in audit trail with merchant_id, action, timestamp
    - _Requirements: 11.9_

  - [x] 17.4 Add login attempt throttling
    - Track failed login attempts per IP
    - If > 5 failed attempts from single IP: lock out for 60 seconds
    - Create admin notification on lockout
    - _Requirements: 20.4_

  - [x] 17.5 Write unit tests for authentication and security
    - Test valid API key + signature passes
    - Test missing/invalid API key returns 401
    - Test invalid signature returns 401
    - Test IP whitelist enforcement (403)
    - Test rate limiting (429 with Retry-After)
    - _Requirements: 11.1–11.10_

- [x] 18. Provider isolation in merchant responses
  - [x] 18.1 Create response transformation layer
    - Create `app/Http/Resources/TransactionResource.php` (or update existing) to exclude provider-specific fields (`flutterwave_reference`, `provider_transaction_id`, `provider_name`, `provider_payload`)
    - Ensure all merchant-facing API responses use only platform-defined fields: `transaction_reference`, `amount`, `currency`, `status`, `type`, `fee`, timestamps
    - Ensure error responses use platform-defined categories: `payment_failed`, `account_creation_failed`, `verification_failed` — never expose provider name or provider error codes
    - Apply to all merchant API controllers: TransactionController, VirtualAccountController, WithdrawalController, WebhookController
    - _Requirements: 19.1, 19.2, 19.5, 19.6_

  - [x] 18.2 Write property test for provider isolation (Property 9)
    - **Property 9: Provider Isolation in Merchant Responses**
    - Generate 100+ transaction/API response scenarios
    - Assert: no response contains provider-specific identifiers (flutterwave_reference, provider_transaction_id, provider error codes, provider name)
    - Assert: all responses use internal transaction_reference formatted as "TXN_{date}_{alphanumeric}"
    - **Validates: Requirements 19.1, 19.2, 19.5, 19.6**

- [x] 19. Admin dashboard backend APIs
  - [x] 19.1 Add provider health and queue monitoring admin endpoints
    - Add `Admin/ProviderController::health()` — returns provider health metrics from `ProviderHealthService`
    - Add `Admin/DashboardController::queueHealth()` — returns pending job count, failed job count (24h), avg processing time (1h), status (normal/degraded if failed > 5)
    - Add `Admin/WebhookController::deliveries()` — list webhook delivery attempts with filtering
    - Add `Admin/TransactionController::reconciliation()` — list reconciliation logs with filtering
    - _Requirements: 12.1, 12.4, 15.4, 15.5_

  - [x] 19.2 Add revenue analytics and fraud monitoring admin endpoints
    - Add `Admin/ReportController::revenue()` — total platform fees, fee breakdown by period, transaction volume trends
    - Add `Admin/ReportController::fraudAlerts()` — suspicious activity alerts, flagged transactions
    - Integrate `FraudDetectionService` alerts into admin notification panel
    - _Requirements: 12.2, 12.3, 12.5_

  - [x] 19.3 Add narration blacklist admin CRUD
    - Add `Admin/NarrationBlacklistController` with index, store, update, destroy, search methods
    - Support add, edit, delete, search operations on blacklist entries
    - Changes take effect immediately (no restart required — queries DB on each validation)
    - _Requirements: 4.6_


- [x] 20. Merchant dashboard backend APIs
  - [x] 20.1 Add merchant analytics and monitoring endpoints
    - Add `Merchant/DashboardController::analytics()` — daily/weekly/monthly transaction volumes, success rates, average amounts
    - Add `Merchant/DashboardController::feeBreakdown()` — total fees paid, fee per transaction, fee trends
    - Add `Merchant/DashboardController::apiUsage()` — request counts, error rates, rate limit status
    - Add webhook delivery logs endpoint for merchant to view their delivery history
    - _Requirements: 13.1, 13.2, 13.3, 13.4_

  - [x] 20.2 Write unit tests for merchant dashboard APIs
    - Test analytics returns correct aggregations
    - Test fee breakdown calculations
    - Test API usage metrics
    - Test webhook delivery log filtering
    - _Requirements: 13.1–13.4_

- [x] 21. Email notification integration
  - [x] 21.1 Create email notification events and handlers
    - Ensure email notifications dispatch for: KYC approval, KYC rejection, payment received, withdrawal completed, withdrawal failed, webhook delivery failures, security alerts
    - Use existing `EmailService` and email template system
    - All emails dispatched via Laravel queues (existing pattern)
    - Retry: 3 attempts with exponential backoff (30s, 120s, 480s)
    - Skip sending if template `is_active = false` (log warning)
    - Log permanent failures (recipient, template slug, reason, timestamp)
    - _Requirements: 16.1, 16.2, 16.3, 16.4, 16.5, 16.6_

  - [x] 21.2 Write unit tests for email notifications
    - Test each event triggers correct email template
    - Test inactive template skips sending with warning log
    - Test retry behavior on delivery failure
    - _Requirements: 16.1–16.6_

- [x] 22. Queue job configuration and monitoring
  - [x] 22.1 Configure queue jobs with proper retry and timeout settings
    - Ensure `ProcessProviderWebhook`: tries=3, backoff=[60,300,900], timeout=90
    - Ensure `SendMerchantWebhook`: tries=5, backoff=[60,300,900,1800], timeout=15
    - Ensure `ProcessPayout`: tries=3, backoff=[60,300,900], timeout=90
    - Ensure `ReconciliationJob`: tries=1, timeout=90
    - All jobs: on permanent failure move to `failed_jobs` with reason, exception, payload preserved
    - On final failure: log details and create admin notification within 60 seconds
    - Maximum job execution timeout: 90 seconds (release back to queue on exceed)
    - _Requirements: 15.1, 15.2, 15.3, 15.6, 15.7_

  - [x] 22.2 Write unit tests for queue job behavior
    - Test retry with exponential backoff
    - Test permanent failure moves to failed_jobs
    - Test admin notification on final failure
    - Test timeout handling
    - _Requirements: 15.1–15.7_

- [x] 23. Audit trail and security controls
  - [x] 23.1 Ensure comprehensive audit logging
    - Verify `Auditable` trait logs: action, admin user_id, affected entity type/ID, old values, new values, IP address, timestamp
    - Cover: KYC approvals/rejections, withdrawal approvals, settings changes, merchant status changes, API key regeneration
    - Store sensitive credentials encrypted (Flutterwave keys, webhook secrets) — never expose in logs or responses
    - Add 2FA readiness: TOTP secret storage field on admin/merchant accounts, verification method stub, configurable system setting to enable/disable
    - _Requirements: 20.3, 20.5, 20.6_

  - [x] 23.2 Write unit tests for audit trail
    - Test KYC approval creates audit log with correct fields
    - Test settings change records old/new values
    - Test sensitive fields are never logged in plaintext
    - _Requirements: 20.3, 20.5_

- [x] 24. Update SeedProvidersFromConfig command
  - [x] 24.1 Update provider seeder for Flutterwave
    - Update `app/Console/Commands/SeedProvidersFromConfig.php` to seed Flutterwave provider record in `providers` table
    - Set Flutterwave as default provider with `is_active = true`
    - Update system_settings: `default_provider = 'flutterwave'`, `fallback_provider = 'strowallet'`
    - Remove FossaPay from seeder
    - _Requirements: 1.4, 2.1_

- [x] 25. Final checkpoint - Full integration verification
  - Ensure all tests pass, all migrations run cleanly, provider is registered, webhooks process correctly, balance operations are atomic, and merchant APIs return no provider-specific data. Ask the user if questions arise.

## Notes

- Tasks marked with `*` are optional and can be skipped for faster MVP
- Each task references specific requirements for traceability
- Checkpoints ensure incremental validation
- Property tests validate universal correctness properties using PHPUnit data providers with 100+ random iterations
- Unit tests validate specific examples and edge cases
- All existing FossaPay database records are preserved (additive migrations only)
- The existing frontend UI is not modified — all changes are backend-only
- Existing services (WalletService, FeeService, WebhookService) are enhanced in-place rather than replaced

## Task Dependency Graph

```json
{
  "waves": [
    { "id": 0, "tasks": ["1.1", "1.2", "1.3", "1.4", "1.5", "2.3"] },
    { "id": 1, "tasks": ["2.1", "5.2", "5.3"] },
    { "id": 2, "tasks": ["2.2", "3.1", "5.1", "6.1"] },
    { "id": 3, "tasks": ["2.4", "2.5", "3.2", "3.3", "5.4", "5.5", "6.2"] },
    { "id": 4, "tasks": ["3.4", "7.1", "8.1"] },
    { "id": 5, "tasks": ["7.2", "7.3", "7.4", "8.2"] },
    { "id": 6, "tasks": ["8.3", "8.4", "10.1", "11.1"] },
    { "id": 7, "tasks": ["10.2", "10.3", "11.2", "11.3"] },
    { "id": 8, "tasks": ["12.1", "13.1", "14.1"] },
    { "id": 9, "tasks": ["12.2", "13.2", "14.2", "15.1"] },
    { "id": 10, "tasks": ["15.2", "15.3", "17.1", "17.2"] },
    { "id": 11, "tasks": ["17.3", "17.4", "17.5", "18.1"] },
    { "id": 12, "tasks": ["18.2", "19.1", "19.2", "19.3"] },
    { "id": 13, "tasks": ["20.1", "20.2", "21.1"] },
    { "id": 14, "tasks": ["21.2", "22.1", "23.1", "24.1"] },
    { "id": 15, "tasks": ["22.2", "23.2"] }
  ]
}
```
