# Design Document: Flutterwave Payment Infrastructure

## Overview

This design replaces all FossaPay integrations in Bridgenetic with Flutterwave as the primary payment provider. The architecture maintains the existing provider abstraction layer (`PaymentProviderInterface` + `ProviderManager`) while introducing a new `FlutterwaveProvider` implementation, enhanced webhook processing with HMAC-SHA512 verification, a narration validation system, fee engine improvements, and a reconciliation engine.

The core architectural principle remains: merchants never communicate directly with Flutterwave. All provider-specific details are encapsulated within the provider layer, and merchant-facing APIs expose only platform-defined identifiers and error categories.

### Key Design Decisions

1. **Extend existing `PaymentProviderInterface`** with `initiateTransfer()` and `resolveBankAccount()` methods rather than creating a separate interface — keeps the abstraction unified.
2. **Queue-first webhook processing** — acknowledge Flutterwave webhooks immediately (HTTP 200), then verify and process asynchronously via Laravel jobs.
3. **Narration validation as a dedicated service** — decoupled from virtual account creation for reusability and testability.
4. **Rolling-window health monitoring** — uses database-backed provider_logs with time-windowed queries rather than in-memory counters, ensuring accuracy across multiple workers.
5. **Additive migrations only** — existing FossaPay transaction records are preserved; no columns are removed or renamed.

## Architecture

```mermaid
graph TB
    subgraph "Merchant Layer"
        MA[Merchant API Clients]
        MD[Merchant Dashboard]
    end

    subgraph "API Gateway"
        AUTH[VerifyApiKey + VerifySignature Middleware]
        KYC[EnsureKycIsApproved Middleware]
        RATE[RateLimiter Middleware]
        IP[IpWhitelist Middleware]
    end

    subgraph "Service Layer"
        PM[ProviderManager]
        VAS[VirtualAccountService]
        DS[DepositService]
        WS[WithdrawalService]
        FS[FeeService]
        WLS[WalletService]
        NV[NarrationValidator]
        WHS[WebhookService]
        RS[ReconciliationService]
        PHS[ProviderHealthService]
        FDS[FraudDetectionService]
    end

    subgraph "Provider Layer"
        FW[FlutterwaveProvider]
        PI[PaymentProviderInterface]
    end

    subgraph "Queue Layer"
        PWJ[ProcessProviderWebhook Job]
        SMW[SendMerchantWebhook Job]
        PPJ[ProcessPayout Job]
        RJ[ReconciliationJob]
        EJ[SendEmail Job]
    end

    subgraph "External"
        FWAPI[Flutterwave API v3]
    end

    MA --> AUTH --> KYC --> RATE --> IP
    IP --> VAS
    IP --> WS
    IP --> DS

    VAS --> NV
    VAS --> PM
    DS --> FS
    DS --> WLS
    DS --> WHS
    WS --> WLS
    WS --> PM

    PM --> FW
    FW --> FWAPI

    PWJ --> DS
    SMW --> WHS
    PPJ --> WS
    RJ --> RS
    RS --> PHS
```

### Request Flow: Inbound Webhook (Deposit)

```mermaid
sequenceDiagram
    participant FW as Flutterwave
    participant WC as WebhookController
    participant Q as Queue
    participant PWJ as ProcessProviderWebhook
    participant DS as DepositService
    participant PM as ProviderManager
    participant WLS as WalletService
    participant WHS as WebhookService

    FW->>WC: POST /api/webhooks/flutterwave (signed payload)
    WC->>WC: Verify HMAC-SHA512 signature
    WC->>WC: Store raw payload in provider_logs
    WC->>WC: Check idempotency (flutterwave_reference)
    WC-->>FW: HTTP 200 (acknowledged)
    WC->>Q: Dispatch ProcessProviderWebhook job
    Q->>PWJ: Execute job
    PWJ->>PM: verifyTransaction(flutterwave, {id})
    PM-->>PWJ: Verification result
    PWJ->>PWJ: Validate amount/currency match
    PWJ->>DS: processDeposit(normalizedPayload)
    DS->>DS: Calculate fees
    DS->>DS: Create transaction record
    DS->>WLS: credit(merchant, netAmount)
    DS->>WHS: dispatch(merchant, 'deposit.success', payload)
    WHS->>Q: Dispatch SendMerchantWebhook job
```

## Components and Interfaces

### Extended PaymentProviderInterface

```php
<?php

namespace App\Contracts;

interface PaymentProviderInterface
{
    public function name(): string;
    public function createVirtualAccount(array $data): array;
    public function verifyTransaction(array $data): array;
    public function verifyWebhook(array $payload, ?string $signature = null): bool;
    public function parseWebhookPayload(array $raw): array;
    public function isAvailable(): bool;

    // New methods for Flutterwave integration
    public function initiateTransfer(array $data): array;
    public function resolveBankAccount(string $accountNumber, string $bankCode): array;
    public function getBanks(?string $country = 'NG'): array;
}
```

### FlutterwaveProvider

```php
<?php

namespace App\Services\Providers;

use App\Contracts\PaymentProviderInterface;

class FlutterwaveProvider implements PaymentProviderInterface
{
    private string $baseUrl;
    private string $secretKey;
    private string $webhookSecretHash;

    public function __construct(
        ?string $baseUrl = null,
        ?string $secretKey = null,
        ?string $webhookSecretHash = null
    ) {
        $this->baseUrl = $baseUrl ?: config('flutterwave.base_url', 'https://api.flutterwave.com');
        $this->secretKey = $secretKey ?: config('flutterwave.secret_key', '');
        $this->webhookSecretHash = $webhookSecretHash ?: config('flutterwave.webhook_secret_hash', '');
    }

    public function name(): string { return 'flutterwave'; }

    public function createVirtualAccount(array $data): array;
    // POST /v3/virtual-account-numbers
    // Maps: email, narration (account_name), is_permanent=true, bvn, tx_ref, etc.

    public function verifyTransaction(array $data): array;
    // GET /v3/transactions/{id}/verify

    public function initiateTransfer(array $data): array;
    // POST /v3/transfers

    public function resolveBankAccount(string $accountNumber, string $bankCode): array;
    // POST /v3/accounts/resolve

    public function getBanks(?string $country = 'NG'): array;
    // GET /v3/banks/{country}

    public function verifyWebhook(array $payload, ?string $signature = null): bool;
    // HMAC-SHA512 of raw body using webhook_secret_hash

    public function parseWebhookPayload(array $raw): array;
    // Normalizes Flutterwave webhook to internal format

    public function isAvailable(): bool;
    // Checks secretKey is configured
}
```

### NarrationValidator

```php
<?php

namespace App\Services;

class NarrationValidator
{
    public function validate(string $narration): ValidationResult;
    // Returns ValidationResult with pass/fail, matched rule, category

    private function checkLength(string $narration): ?string;
    // Min 3, max 50 characters

    private function checkCharacterSet(string $narration): ?string;
    // Only alphanumeric, spaces, hyphens, apostrophes

    private function checkBlacklist(string $narration): ?string;
    // Case-insensitive check against configurable blacklist

    private function checkInstitutionNames(string $narration): ?string;
    // Banks, financial institutions, government agencies

    private function checkFraudPatterns(string $narration): ?string;
    // Personal name + institutional keyword, all-numeric, etc.
}
```

### ReconciliationService

```php
<?php

namespace App\Services;

class ReconciliationService
{
    public function reconcile(): ReconciliationReport;
    // Compares internal transactions with Flutterwave records

    public function detectDiscrepancies(): Collection;
    // Finds missing/mismatched transactions

    public function autoRecover(Transaction $transaction): bool;
    // Attempts to credit balance for missed webhooks
}
```

### ProviderHealthService

```php
<?php

namespace App\Services;

class ProviderHealthService
{
    public function getMetrics(string $providerName): HealthMetrics;
    // Returns availability %, avg response time, error rate, status

    public function checkAndAlert(string $providerName): void;
    // Evaluates thresholds and triggers alerts/status changes

    public function calculateAvailability(string $providerName, int $windowMinutes = 5): float;
    // Percentage of calls with HTTP < 500

    public function calculateErrorRate(string $providerName, int $windowMinutes = 5): float;
    // Percentage of calls with HTTP >= 500
}
```

### FraudDetectionService

```php
<?php

namespace App\Services;

class FraudDetectionService
{
    public function checkDepositVelocity(VirtualAccount $account): bool;
    // >5 deposits to same account in configurable window

    public function checkWithdrawalAmount(Withdrawal $withdrawal): bool;
    // Exceeds max withdrawal threshold

    public function checkWithdrawalFailureRate(Merchant $merchant): bool;
    // >3 failed withdrawals in 1 hour

    public function flagSuspicious(string $category, Model $entity, array $context): void;
    // Creates notification, audit log with fraud_alert, holds transaction
}
```

### Updated ProviderManager

The existing `ProviderManager` will be updated to:
1. Remove FossaPay from `createProviderInstance()` match statement
2. Add `'flutterwave'` case that instantiates `FlutterwaveProvider`
3. Update `registerFromConfig()` fallback to use Flutterwave
4. Keep the existing `getOrderedProviders()` fallback logic intact

### Updated FeeService

```php
<?php

namespace App\Services;

class FeeService
{
    public function calculateDepositFee(float $amount): array;
    // Returns ['total' => x, 'provider_fee' => y, 'platform_fee' => z]
    // Supports percentage, fixed, and capped (max fee)

    public function getWithdrawalFee(): float;
    public function getMinWithdrawal(): float;
    public function getMaxWithdrawal(): float;
}
```

### Webhook Delivery (Enhanced WebhookService)

The existing `WebhookService` will be enhanced with:
- HMAC-SHA512 signing using merchant `secret_key`
- `X-Bridgenetic-Signature` header on outbound webhooks
- Retry schedule: 1, 5, 15, 30 minutes (4 retries)
- 10-second connection/response timeout
- Delivery logging in `webhook_deliveries` table
- Admin notification on exhausted retries

## Data Models

### New Tables

#### `webhook_deliveries`
| Column | Type | Description |
|--------|------|-------------|
| id | bigint PK | Auto-increment |
| webhook_log_id | bigint FK | References webhook_logs |
| attempt_number | tinyint | 1-5 |
| http_status | smallint nullable | Response status code |
| response_time_ms | int nullable | Round-trip time |
| response_body | text nullable | First 1000 chars |
| status | enum(pending,success,failed) | Delivery status |
| scheduled_at | timestamp | When to attempt |
| attempted_at | timestamp nullable | When attempted |
| created_at | timestamp | |

#### `narration_blacklist`
| Column | Type | Description |
|--------|------|-------------|
| id | bigint PK | Auto-increment |
| word | varchar(100) | Blacklisted word/pattern |
| category | enum(blacklist,bank,institution,government,fraud_pattern) | Category |
| is_active | boolean | Whether rule is active |
| created_at | timestamp | |
| updated_at | timestamp | |

#### `reconciliation_logs`
| Column | Type | Description |
|--------|------|-------------|
| id | bigint PK | Auto-increment |
| type | enum(missing,mismatch,duplicate,recovered) | Discrepancy type |
| transaction_id | bigint nullable FK | Related transaction |
| provider_reference | varchar(255) nullable | Provider ref |
| details | json | Discrepancy details |
| status | enum(pending,resolved,ignored) | Resolution status |
| resolved_at | timestamp nullable | |
| created_at | timestamp | |

### Modified Tables

#### `transactions` (add columns)
| Column | Type | Description |
|--------|------|-------------|
| provider_fee | decimal(16,2) default 0 | Provider's fee portion |
| bridgenetic_fee | decimal(16,2) default 0 | Platform fee portion |
| flutterwave_reference | varchar(255) nullable unique | Flutterwave-specific ref |
| verified_at | timestamp nullable | When provider verification completed |

#### `withdrawals` (add columns)
| Column | Type | Description |
|--------|------|-------------|
| bank_code | varchar(10) nullable | Bank code for transfers |
| flutterwave_reference | varchar(255) nullable | Flutterwave transfer ref |
| failure_reason | text nullable | Reason for failure |
| retry_count | tinyint default 0 | Number of retry attempts |
| approved_at | timestamp nullable | When approved |
| processed_at | timestamp nullable | When payout completed |

#### `providers` (add columns)
| Column | Type | Description |
|--------|------|-------------|
| health_status | enum(operational,degraded,down) default 'operational' | Current health |
| last_health_check_at | timestamp nullable | Last check time |

#### `webhook_logs` (add columns)
| Column | Type | Description |
|--------|------|-------------|
| delivery_attempts | tinyint default 0 | Total attempts made |
| last_attempt_at | timestamp nullable | Last delivery attempt |
| completed_at | timestamp nullable | When delivery succeeded |

### Existing Tables (No Changes Required)
- `merchants` — already has balance fields, webhook_url, api_key, secret_key
- `virtual_accounts` — already has provider_name, provider_reference, provider_payload
- `wallet_ledgers` — already has type, amount, balance_before, balance_after, reference
- `api_keys` — already exists
- `api_logs` — already exists
- `audit_logs` — already exists
- `merchant_kyc` — already exists with all required fields

### Database Indexes (New)

```sql
-- Performance indexes for common queries
CREATE INDEX idx_transactions_flutterwave_ref ON transactions(flutterwave_reference);
CREATE INDEX idx_transactions_merchant_status_type ON transactions(merchant_id, status, type);
CREATE INDEX idx_virtual_accounts_merchant_status ON virtual_accounts(merchant_id, status);
CREATE INDEX idx_wallet_ledgers_merchant_type ON wallet_ledgers(merchant_id, type);
CREATE INDEX idx_withdrawals_merchant_status ON withdrawals(merchant_id, status);
CREATE INDEX idx_webhook_logs_merchant_status ON webhook_logs(merchant_id, status);
CREATE INDEX idx_provider_logs_provider_created ON provider_logs(provider_name, created_at);
CREATE INDEX idx_narration_blacklist_active ON narration_blacklist(is_active, category);
```

## Correctness Properties

*A property is a characteristic or behavior that should hold true across all valid executions of a system — essentially, a formal statement about what the system should do. Properties serve as the bridge between human-readable specifications and machine-verifiable correctness guarantees.*

### Property 1: Narration Validation — Invalid Narrations Rejected

*For any* narration string that violates at least one validation rule (contains a blacklisted word case-insensitively, contains a bank/institution/government name, matches a fraud pattern, exceeds 50 characters, is shorter than 3 characters, or contains characters outside alphanumeric/spaces/hyphens/apostrophes), the NarrationValidator SHALL reject it and return the matched rule category.

**Validates: Requirements 4.1, 4.2, 4.3, 4.4**

### Property 2: Narration Validation — Valid Narrations Accepted

*For any* narration string that is between 3 and 50 characters, contains only alphanumeric characters, spaces, hyphens, and apostrophes, does not contain any blacklisted word, does not contain any institution name, and does not match any fraud pattern, the NarrationValidator SHALL accept it.

**Validates: Requirements 4.4, 4.5**

### Property 3: Fee Calculation Correctness

*For any* positive deposit amount and any valid fee configuration (percentage rate ≥ 0, fixed amount ≥ 0, optional cap > 0), the FeeService SHALL compute total_fee = min(cap, (amount × percentage / 100) + fixed_amount), and net_amount SHALL equal amount − total_fee, where net_amount is always ≥ 0.

**Validates: Requirements 6.1, 6.2**

### Property 4: Balance Ledger Arithmetic

*For any* sequence of deposit credits and withdrawal debits applied to a merchant balance starting at 0, the available_balance SHALL equal the sum of all credit amounts minus the sum of all successful debit amounts, and SHALL never become negative. Each ledger entry's balance_after SHALL equal balance_before plus amount (for credits) or balance_before minus amount (for debits).

**Validates: Requirements 7.1, 7.2, 7.3, 7.8**

### Property 5: Withdrawal Reversal Restores Balance

*For any* merchant with a pending withdrawal that fails, the reversal SHALL return the withdrawal amount from pending_balance to available_balance and return the withdrawal fee to available_balance, such that available_balance after reversal equals available_balance before the original withdrawal was initiated.

**Validates: Requirements 7.5, 8.5**

### Property 6: Webhook Signature Verification

*For any* raw request body and webhook secret hash, computing HMAC-SHA512 of the body using the secret SHALL produce a signature that passes verification. Conversely, *for any* body where the provided signature does not match the computed HMAC-SHA512, verification SHALL fail.

**Validates: Requirements 5.1, 20.1**

### Property 7: Deposit Idempotency

*For any* valid webhook payload processed successfully, processing the same payload a second time (same flutterwave_reference) SHALL NOT create a duplicate transaction and SHALL NOT credit the merchant balance again.

**Validates: Requirements 5.3, 14.3**

### Property 8: Amount Mismatch Rejection

*For any* webhook payload where the amount reported by Flutterwave transaction verification differs from the webhook payload amount, the system SHALL reject the transaction and NOT credit the merchant balance.

**Validates: Requirements 5.9**

### Property 9: Provider Isolation in Merchant Responses

*For any* transaction or API response returned to a merchant, the response SHALL NOT contain provider-specific identifiers (flutterwave_reference, provider_transaction_id, provider error codes, provider name) and SHALL use only the internal transaction_reference formatted as "TXN_{date}_{alphanumeric}".

**Validates: Requirements 19.1, 19.2, 19.5, 19.6**

### Property 10: Outbound Webhook Signature Correctness

*For any* webhook payload and merchant secret_key, the X-Bridgenetic-Signature header SHALL contain the hex-encoded HMAC-SHA512 of the JSON-encoded payload using the merchant's secret_key, and a recipient computing the same HMAC SHALL be able to verify the signature matches.

**Validates: Requirements 9.2**

### Property 11: Provider Health State Machine

*For any* sequence of Flutterwave API responses within a rolling window, IF the error rate (HTTP ≥ 500 responses / total responses) exceeds the configured threshold AND the sample size ≥ 10, THEN provider status SHALL be "degraded". IF the error rate subsequently drops below the threshold for one full window duration, THEN status SHALL return to "operational".

**Validates: Requirements 17.2, 17.3, 17.5**

### Property 12: Fraud Detection Threshold Alerting

*For any* sequence of deposits to the same virtual account, IF more than 5 deposits occur within the configured time window, THEN the system SHALL flag the activity as suspicious, create an admin notification, and log with category "fraud_alert".

**Validates: Requirements 20.2, 20.7**

### Property 13: Provider Fallback Ordering

*For any* virtual account creation request where the preferred provider is unavailable, the system SHALL attempt providers in priority order (default first, then fallback) and return success from the first available provider that succeeds, or error only if all providers fail.

**Validates: Requirements 3.6**

### Property 14: Insufficient Balance Rejection

*For any* withdrawal request where the requested amount plus withdrawal fee exceeds the merchant's available_balance, the system SHALL reject the request without modifying any balance and return an error indicating insufficient funds.

**Validates: Requirements 7.7, 8.1**

## Error Handling

### Provider Layer Errors

| Error Source | Internal Handling | Merchant-Facing Response |
|---|---|---|
| Flutterwave API timeout | Log, retry via queue (3 attempts) | "Service temporarily unavailable" (503) |
| Flutterwave 4xx error | Log full payload, return structured failure | "account_creation_failed" / "verification_failed" (422) |
| Flutterwave 5xx error | Log, mark provider degraded if threshold hit | "Service temporarily unavailable" (503) |
| Invalid webhook signature | Reject with 401, log IP + timestamp | N/A (not merchant-facing) |
| Amount mismatch on verify | Reject transaction, log mismatch details | N/A (internal processing) |

### Balance/Ledger Errors

| Error | Handling |
|---|---|
| Insufficient balance | Reject within DB transaction before commit, return error with available/required amounts |
| Concurrent balance update | Row-level locking (`lockForUpdate()`) prevents race conditions |
| Negative balance attempt | DB transaction rolls back, exception thrown |

### Webhook Delivery Errors

| Scenario | Handling |
|---|---|
| Merchant endpoint returns non-2xx | Retry with backoff: 1, 5, 15, 30 minutes |
| Connection timeout (>10s) | Count as failed attempt, retry |
| All retries exhausted | Mark failed, create admin notification |
| No webhook_url configured | Skip silently, no log entry |

### Queue Job Failures

| Failure Type | Handling |
|---|---|
| Transient (network, rate limit) | Retry 3x with exponential backoff (1, 5, 15 min) |
| Permanent (invalid payload, auth rejection) | Move to failed_jobs immediately |
| Timeout (>90s) | Release back to queue for retry |
| All retries exhausted | Log details, create admin notification |

## Testing Strategy

### Property-Based Testing

**Library**: [PHPUnit with `spatie/phpunit-snapshot-assertions`](https://github.com/spatie/phpunit-snapshot-assertions) for snapshots, and custom property test harness using PHPUnit data providers with randomized inputs (100+ iterations per property).

Since PHP lacks a mature property-based testing library equivalent to QuickCheck, we will implement property tests using PHPUnit with:
- Custom generators for domain objects (narrations, amounts, webhook payloads, merchant states)
- `@dataProvider` methods that generate 100+ random test cases per property
- Each test tagged with: `/** Feature: flutterwave-payment-infrastructure, Property {N}: {title} */`

**Property tests cover:**
- NarrationValidator (Properties 1, 2)
- FeeService calculations (Property 3)
- WalletService/Balance arithmetic (Properties 4, 5, 14)
- Webhook signature verification (Properties 6, 10)
- Deposit idempotency (Property 7)
- Amount mismatch detection (Property 8)
- Provider isolation in responses (Property 9)
- ProviderHealthService state transitions (Property 11)
- FraudDetectionService thresholds (Property 12)
- ProviderManager fallback ordering (Property 13)

**Minimum 100 iterations per property test.**

### Unit Tests (Example-Based)

- FlutterwaveProvider API call structure (mocked HTTP)
- Webhook controller endpoint routing and signature check
- KYC approval/rejection workflow
- API key generation and deactivation
- Rate limiting enforcement
- Email template rendering
- Queue job dispatch verification

### Integration Tests

- Full deposit flow: webhook → verification → balance credit → merchant webhook
- Full withdrawal flow: request → approval → payout → completion
- Reconciliation job execution with mock provider data
- Provider health monitoring with simulated error sequences

### Edge Case Tests

- Empty/null webhook payloads
- Extremely large deposit amounts (decimal overflow)
- Concurrent withdrawal requests from same merchant
- Provider switching mid-transaction
- Expired/revoked API keys
- Unicode in narration strings
- IP whitelist with IPv6 addresses
