# Requirements Document

## Introduction

This document specifies the requirements for completely rebuilding the Bridgenetic payment infrastructure backend, replacing all FossaPay integrations with Flutterwave as the primary payment provider. Bridgenetic is a merchant payment infrastructure platform that enables businesses to generate virtual accounts, receive bank transfer payments, process settlements, and integrate payment APIs into their own platforms. The critical architectural constraint is that merchants never communicate directly with Flutterwave — only Bridgenetic acts as the intermediary.

## Glossary

- **Bridgenetic**: The payment infrastructure platform that mediates between merchants and payment providers
- **Merchant**: A registered business that uses Bridgenetic APIs to accept payments from their customers
- **Customer**: An end-user of a merchant who makes payments into virtual accounts
- **Flutterwave**: The external payment provider that handles virtual account creation, bank transfers, and payouts
- **Virtual_Account**: A dedicated bank account number generated via Flutterwave for receiving customer payments
- **Provider_Manager**: The service layer that abstracts payment provider communication and supports provider switching
- **Webhook_Processor**: The system component that receives, validates, and processes inbound webhooks from Flutterwave
- **Webhook_Dispatcher**: The system component that delivers payment event notifications to merchant webhook URLs
- **Fee_Engine**: The component that calculates platform fees, provider fees, and net amounts for transactions
- **Balance_Ledger**: The internal accounting system that tracks merchant available balance, pending balance, and withdrawal history
- **Narration_Validator**: The component that validates and moderates account naming to prevent fraud and impersonation
- **Reconciliation_Engine**: The system that compares internal transaction records with provider records to detect discrepancies
- **KYC**: Know Your Customer — the merchant verification process including BVN, CAC, and settlement details
- **HMAC**: Hash-based Message Authentication Code used for webhook signature verification and API request signing
- **Settlement**: The process of transferring merchant funds from Bridgenetic to the merchant's bank account via Flutterwave Transfers API

## Requirements

### Requirement 1: FossaPay Removal

**User Story:** As a platform administrator, I want all FossaPay integrations completely removed, so that the codebase contains only Flutterwave as the active payment provider.

#### Acceptance Criteria

1. WHEN the migration is complete, THE Bridgenetic system SHALL contain no FossaPay service classes, provider implementations, configuration files, environment variables, webhook routes, controllers, cron jobs, view templates, or documentation files referencing FossaPay as an active provider
2. WHEN the migration is complete, THE Provider_Manager SHALL not reference FossaPay in import statements, provider registration, match/factory cases, fallback logic, or default provider resolution
3. WHEN the migration is complete, THE Bridgenetic system SHALL retain all existing database records in transaction and virtual account tables where provider_name equals "fossapay", without modifying or deleting those rows
4. WHEN the migration is complete, THE Bridgenetic system SHALL update all system settings and configuration values that reference "fossapay" as a default or fallback provider to reference the active provider instead
5. IF a user or API request references "fossapay" as a provider after migration is complete, THEN THE Bridgenetic system SHALL return an error message indicating the provider is not available, without causing an unhandled exception or application crash

### Requirement 2: Flutterwave Provider Integration

**User Story:** As a platform administrator, I want Flutterwave integrated as the primary payment provider, so that all virtual account creation, transaction verification, and payouts route through Flutterwave APIs.

#### Acceptance Criteria

1. THE Provider_Manager SHALL register Flutterwave as the default active provider implementing the PaymentProviderInterface
2. THE Flutterwave provider SHALL support dedicated virtual account creation via POST /v3/virtual-account-numbers
3. THE Flutterwave provider SHALL support transaction verification via GET /v3/transactions/{id}/verify
4. THE Flutterwave provider SHALL support bank transfers (payouts) via POST /v3/transfers
5. THE Flutterwave provider SHALL support account resolution via POST /v3/accounts/resolve
6. THE Flutterwave provider SHALL support bank list fetching via GET /v3/banks/NG
7. THE Provider_Manager SHALL implement a provider interface that allows future addition of Paystack, SafeHaven, or OnePipe without modifying existing provider logic
8. WHEN the Flutterwave API returns an error response, THE Flutterwave provider SHALL log the full error payload and return a structured failure result to the calling service

### Requirement 3: Virtual Account Creation

**User Story:** As a merchant, I want to create dedicated virtual accounts for my customers via Bridgenetic APIs, so that my customers can make bank transfer payments.

#### Acceptance Criteria

1. WHEN a merchant calls POST /api/v1/virtual-accounts/create with a valid customer_id and optional account_name, bank, and provider fields, THE Bridgenetic system SHALL resolve the customer record belonging to that merchant, assemble the provider request payload using the customer's stored details (name, email, phone, date of birth, address), and forward the request to the configured payment provider
2. THE Bridgenetic system SHALL use the Flutterwave "narration" field to set the dynamic account name that appears during bank transfers
3. WHEN the payment provider returns a successful virtual account response containing an account_number, THE Bridgenetic system SHALL store the account_number, account_name, bank_name, provider_reference, provider_name, and provider_payload in the virtual_accounts table with status set to "active" and return the created account data to the merchant with HTTP status 201
4. IF the payment provider returns an error during virtual account creation, THEN THE Bridgenetic system SHALL return an error response to the merchant with HTTP status 422 containing a descriptive message without exposing provider-specific internal error details
5. IF the customer_id does not exist or does not belong to the authenticated merchant, THEN THE Bridgenetic system SHALL return an HTTP 404 error response indicating the customer was not found
6. IF the preferred provider is unavailable, THEN THE Bridgenetic system SHALL attempt creation with the next available provider in priority order (default provider first, then fallback provider) and return an error only if all providers fail
7. THE virtual_accounts table SHALL store: id, merchant_id, customer_id, account_number (unique), account_name, bank_name, provider_reference, provider_name, provider_payload, status (one of: active, inactive, closed), created_at, and updated_at

### Requirement 4: Narration Validation and Moderation

**User Story:** As a platform administrator, I want all virtual account narrations validated and moderated, so that fraudulent or misleading account names are prevented.

#### Acceptance Criteria

1. WHEN a merchant submits a narration for virtual account creation, THE Narration_Validator SHALL perform a case-insensitive check of the narration against a configurable blacklist of prohibited words and patterns, rejecting any narration that contains a full or partial match against a blacklist entry
2. IF a narration contains a case-insensitive match against any entry in the maintained list of bank names, financial institution names, or government agency names, THEN THE Narration_Validator SHALL reject the request with an error message indicating which category of prohibited name was matched (bank, financial institution, or government agency)
3. IF a narration matches a pattern associated with impersonation or fraud (including patterns that combine a personal name with an institutional keyword, or narrations composed entirely of numeric characters), THEN THE Narration_Validator SHALL reject the request and log the attempt in the audit trail including the merchant ID, submitted narration, matched rule, and timestamp
4. THE Narration_Validator SHALL enforce a maximum length of 50 characters and minimum length of 3 characters for narrations, and SHALL accept only alphanumeric characters, spaces, hyphens, and apostrophes
5. IF a narration passes all validation checks (blacklist, institution name, fraud pattern, length, and character set), THEN THE Narration_Validator SHALL allow the virtual account creation request to proceed within 2 seconds of submission
6. THE Bridgenetic system SHALL provide an admin interface for managing the narration blacklist and moderation rules, supporting add, edit, delete, and search operations on blacklist entries, with changes taking effect on subsequent validation requests without requiring a system restart

### Requirement 5: Inbound Webhook Processing

**User Story:** As a platform operator, I want Flutterwave webhooks processed securely and reliably, so that customer payments are credited to merchant balances in real time.

#### Acceptance Criteria

1. WHEN Flutterwave sends a webhook to POST /api/webhooks/flutterwave, THE Webhook_Processor SHALL verify the request signature by computing an HMAC SHA-512 hash of the raw request body using the configured Flutterwave webhook secret hash and comparing it to the signature provided in the request header
2. IF the webhook signature verification fails, THEN THE Webhook_Processor SHALL reject the request with HTTP 401 and log the failed attempt including the source IP address and timestamp
3. WHEN a valid webhook is received with a flutterwave_reference that already exists in the transactions table, THE Webhook_Processor SHALL return HTTP 200 without creating a duplicate transaction
4. WHEN a valid deposit webhook is received, THE Webhook_Processor SHALL verify the transaction by calling Flutterwave GET /v3/transactions/{id}/verify with a timeout of 30 seconds before crediting the merchant balance
5. IF the Flutterwave verification API call fails due to network error or returns a non-successful status, THEN THE Webhook_Processor SHALL retry the queue job up to 3 attempts and log the failure reason
6. WHEN transaction verification confirms the payment status as "successful" and the amount and currency match the webhook payload, THE Webhook_Processor SHALL calculate the platform fee, create the transaction record with status "successful", credit the merchant balance with the net amount, and dispatch the merchant webhook notification
7. THE Webhook_Processor SHALL store the complete raw inbound webhook payload in a provider_logs record associated with the provider name and reference for audit purposes
8. WHEN a valid webhook is received, THE Webhook_Processor SHALL return HTTP 200 within 5 seconds and dispatch a queue job for asynchronous transaction verification and balance crediting
9. IF the deposit amount reported by Flutterwave verification does not match the webhook payload amount, THEN THE Webhook_Processor SHALL reject the transaction, log the mismatch, and not credit the merchant balance

### Requirement 6: Fee Calculation

**User Story:** As a platform administrator, I want automatic fee calculation on all transactions, so that platform revenue is collected and merchants receive accurate net amounts.

#### Acceptance Criteria

1. WHEN a deposit is received, THE Fee_Engine SHALL calculate the total fee as the sum of provider fee and Bridgenetic platform fee
2. THE Fee_Engine SHALL support percentage-based fees, fixed fees, and capped fees (maximum fee amount) as configurable parameters
3. THE transactions table SHALL store gross_amount, provider_fee, bridgenetic_fee, and net_amount for every transaction
4. THE Bridgenetic system SHALL provide an admin dashboard page for configuring fee structures including percentage rate, fixed amount, and fee cap
5. WHEN fee configuration is updated, THE Fee_Engine SHALL apply the new configuration to all subsequent transactions without affecting historical records

### Requirement 7: Balance and Ledger System

**User Story:** As a merchant, I want an accurate real-time balance reflecting my earnings, so that I can track my available funds and make informed withdrawal decisions.

#### Acceptance Criteria

1. THE Balance_Ledger SHALL track available_balance, pending_balance, and withdrawn_balance for each merchant, where all balance values are stored as decimal with 2 decimal places and a minimum value of 0.00
2. WHEN a deposit is confirmed (transaction created with status "successful"), THE Balance_Ledger SHALL credit the net_amount (deposit amount minus the platform fee) to the merchant available_balance and record a ledger entry containing type ("credit"), amount, balance_before, balance_after, reference, and description
3. WHEN a withdrawal is initiated, THE Balance_Ledger SHALL debit the withdrawal amount plus the withdrawal fee from available_balance, add the withdrawal amount to pending_balance, and record a ledger entry containing type ("debit"), amount, balance_before, balance_after, reference, and description
4. WHEN a withdrawal is completed, THE Balance_Ledger SHALL debit the amount from pending_balance and add it to withdrawn_balance
5. IF a withdrawal fails or is rejected, THEN THE Balance_Ledger SHALL reverse the debit by returning the withdrawal amount from pending_balance to available_balance, return the withdrawal fee to available_balance, and record a reversal ledger entry
6. THE Balance_Ledger SHALL use database transactions with row-level locking to prevent race conditions during concurrent balance updates
7. IF the merchant available_balance is less than the requested withdrawal amount plus the withdrawal fee, THEN THE Balance_Ledger SHALL reject the withdrawal request and return an error message indicating insufficient funds with the available balance and required amount
8. THE Balance_Ledger SHALL ensure that available_balance never becomes negative; any operation that would result in a negative available_balance SHALL be rejected within the database transaction before committing

### Requirement 8: Withdrawal and Payout System

**User Story:** As a merchant, I want to withdraw my available balance to my bank account, so that I can access my earnings.

#### Acceptance Criteria

1. WHEN a merchant submits a withdrawal request, THE Bridgenetic system SHALL validate that the requested amount plus withdrawal fee does not exceed the merchant available_balance
2. THE Bridgenetic system SHALL resolve the merchant bank account via Flutterwave POST /v3/accounts/resolve before processing the payout
3. WHEN a withdrawal is approved, THE Bridgenetic system SHALL initiate the transfer via Flutterwave POST /v3/transfers with the merchant settlement bank details
4. THE Bridgenetic system SHALL implement a withdrawal queue with configurable approval workflow (auto-approve below threshold, manual approval above threshold)
5. IF a payout fails at Flutterwave, THEN THE Bridgenetic system SHALL mark the withdrawal as failed, reverse the balance debit, and notify the merchant
6. THE Bridgenetic system SHALL support retry handling for failed payouts with a maximum of 3 retry attempts
7. THE withdrawals table SHALL track: id, merchant_id, amount, fee, bank_name, account_number, account_name, bank_code, flutterwave_reference, status, failure_reason, retry_count, and timestamps

### Requirement 9: Outbound Merchant Webhook Delivery

**User Story:** As a merchant, I want to receive webhook notifications for payment events, so that my system can automatically process incoming payments.

#### Acceptance Criteria

1. WHEN a payment event occurs (deposit success, deposit failure, withdrawal update, settlement completion), THE Webhook_Dispatcher SHALL send an HTTP POST to the merchant registered webhook_url with a JSON payload containing the event type, transaction reference, amount, currency, status, and timestamp
2. THE Webhook_Dispatcher SHALL sign each webhook payload using HMAC-SHA512 with the merchant secret_key and include the hex-encoded signature in the X-Bridgenetic-Signature header
3. IF a merchant webhook delivery fails (non-2xx response or connection timeout), THEN THE Webhook_Dispatcher SHALL retry up to 4 additional times with delays of 1, 5, 15, and 30 minutes respectively between each retry attempt
4. THE Webhook_Dispatcher SHALL log each delivery attempt including HTTP response status code, round-trip response time in milliseconds, and the first 1000 characters of the response body in the webhook_deliveries table
5. IF all 4 retry attempts are exhausted without a successful delivery, THEN THE Webhook_Dispatcher SHALL mark the delivery as failed and generate an admin notification visible in the admin dashboard alerts panel
6. THE Webhook_Dispatcher SHALL enforce a 10-second connection and response timeout per delivery attempt
7. IF the merchant has no webhook_url configured, THEN THE Webhook_Dispatcher SHALL skip delivery without creating a webhook log entry

### Requirement 10: Merchant KYC System

**User Story:** As a platform administrator, I want merchants to complete KYC verification before accessing payment features, so that the platform maintains regulatory compliance.

#### Acceptance Criteria

1. THE Bridgenetic system SHALL require merchants to submit: business_name, email, phone, BVN, CAC number, settlement_account_number, settlement_bank_code, and webhook_url during KYC
2. THE KYC system SHALL support statuses: pending, under_review, approved, rejected, and suspended
3. WHILE a merchant KYC status is not "approved", THE Bridgenetic system SHALL block access to virtual account creation, transaction viewing, and withdrawal endpoints via the EnsureKycIsApproved middleware
4. WHEN an admin approves a merchant KYC, THE Bridgenetic system SHALL update the merchant kyc_status to "approved" and status to "active", record the reviewed_at timestamp, log the action in the audit trail, and send a KYC approval email notification
5. WHEN an admin rejects a merchant KYC, THE Bridgenetic system SHALL record the rejection reason, update kyc_status to "rejected", record the reviewed_at timestamp, log the action in the audit trail, and send a KYC rejection email with the reason
6. THE Bridgenetic system SHALL store KYC documents securely using Laravel filesystem storage and provide admin-only access for document review via signed URLs

### Requirement 11: API Authentication and Security

**User Story:** As a merchant developer, I want secure API authentication with multiple layers, so that my integration is protected against unauthorized access.

#### Acceptance Criteria

1. THE Bridgenetic system SHALL authenticate merchant API requests using an API key transmitted via the X-Api-Key header and an HMAC-SHA256 signature of the request body (using the merchant's API secret) transmitted via the X-Signature header
2. IF a merchant API request is missing the API key header, provides an inactive or non-existent API key, or provides an invalid HMAC-SHA256 signature, THEN THE Bridgenetic system SHALL reject the request with a 401 status code and an error message indicating the authentication failure reason
3. THE Bridgenetic system SHALL support Laravel Sanctum token-based authentication for merchant dashboard sessions
4. THE Bridgenetic system SHALL enforce rate limiting on all API endpoints, configurable between 10 and 1000 requests per minute per merchant (default: 60 requests per minute), identified by authenticated merchant ID or by IP address for unauthenticated requests
5. IF a merchant exceeds the configured rate limit, THEN THE Bridgenetic system SHALL reject the request with a 429 status code and include a Retry-After header indicating the number of seconds until the limit resets
6. THE Bridgenetic system SHALL support IP whitelisting for merchant API access as an optional security layer, accepting one or more IPv4 or IPv6 addresses configured per merchant
7. IF IP whitelisting is enabled for a merchant and a request originates from an IP address not in the merchant's whitelist, THEN THE Bridgenetic system SHALL reject the request with a 403 status code
8. THE Bridgenetic system SHALL encrypt all stored API credentials and provider secrets using Laravel encryption
9. WHEN a merchant generates new API keys, THE Bridgenetic system SHALL deactivate all previous active keys for that merchant, return the new API key and secret in the response (the secret shown only once), and log the regeneration event in the audit trail with the merchant ID, action, and timestamp
10. THE Bridgenetic system SHALL log all API requests including endpoint path, HTTP method, response status code, response time in milliseconds, and requesting IP address, retaining logs for a minimum of 90 days

### Requirement 12: Admin Dashboard Backend

**User Story:** As a platform administrator, I want comprehensive backend APIs for the admin dashboard, so that I can monitor and manage all platform operations.

#### Acceptance Criteria

1. THE Bridgenetic system SHALL provide admin APIs for: merchant management, KYC approvals, transaction monitoring, provider logs, webhook monitoring, settlement overview, payout management, and audit logs
2. THE Bridgenetic system SHALL provide revenue analytics including total platform fees collected, fee breakdown by period, and transaction volume trends
3. THE Bridgenetic system SHALL provide fraud monitoring with suspicious activity alerts for unusual transaction patterns, rapid successive deposits, or abnormal withdrawal requests
4. THE Bridgenetic system SHALL provide provider health monitoring showing Flutterwave API response times, error rates, and availability status
5. WHEN a suspicious activity is detected, THE Bridgenetic system SHALL create an admin notification and log the event in the audit trail

### Requirement 13: Merchant Dashboard Backend

**User Story:** As a merchant, I want backend APIs for my dashboard, so that I can monitor my transactions, balances, and integration health.

#### Acceptance Criteria

1. THE Bridgenetic system SHALL provide merchant APIs for: balance overview, transaction history with filtering, virtual account listing, withdrawal management, settlement logs, and webhook delivery logs
2. THE Bridgenetic system SHALL provide API usage monitoring showing request counts, error rates, and rate limit status for the authenticated merchant
3. THE Bridgenetic system SHALL provide fee breakdown analytics showing total fees paid, fee per transaction, and fee trends over time
4. THE Bridgenetic system SHALL provide payment analytics including daily/weekly/monthly transaction volumes, success rates, and average transaction amounts

### Requirement 14: Reconciliation System

**User Story:** As a platform operator, I want automated reconciliation between internal records and Flutterwave, so that discrepancies are detected and resolved promptly.

#### Acceptance Criteria

1. THE Reconciliation_Engine SHALL periodically compare internal transaction records with Flutterwave transaction records to detect missing or mismatched transactions
2. WHEN a discrepancy is detected (webhook received but transaction not recorded, or transaction recorded but not verified), THE Reconciliation_Engine SHALL flag the transaction for manual review and notify administrators
3. THE Reconciliation_Engine SHALL detect duplicate transactions by checking flutterwave_reference uniqueness before processing
4. THE Reconciliation_Engine SHALL implement auto-recovery for transactions where the webhook was received but balance was not updated due to processing errors
5. THE Reconciliation_Engine SHALL run as a scheduled Laravel job with configurable frequency (default: every 15 minutes)

### Requirement 15: Queue and Job Processing

**User Story:** As a platform operator, I want all heavy processing handled asynchronously via queues, so that API response times remain fast and processing is reliable.

#### Acceptance Criteria

1. THE Bridgenetic system SHALL dispatch the following operations to Laravel queues rather than processing them synchronously within the API request: webhook processing, merchant webhook delivery, payout processing, reconciliation jobs, retry handling, and email notifications
2. WHEN a queued job fails due to a transient failure (network timeout, temporary service unavailability, or rate limiting), THE Bridgenetic system SHALL retry the job up to 3 attempts with exponential backoff delays of 1, 5, and 15 minutes between attempts
3. IF a queued job fails due to a permanent failure (invalid payload, authentication rejection, or resource not found) or exhausts all retry attempts, THEN THE Bridgenetic system SHALL move the job to the failed jobs table with the failure reason, exception details, and original payload preserved
4. THE Bridgenetic system SHALL provide an admin dashboard view displaying queue health metrics including: pending job count, failed job count within the last 24 hours, and average job processing time within the last hour, with data refreshed on each page load
5. IF the failed job count exceeds 5, THEN THE Bridgenetic system SHALL display the queue status as "degraded" on the admin dashboard
6. WHEN a queued job fails after all retry attempts are exhausted, THE Bridgenetic system SHALL log the failure details including job class, payload, exception message, and attempt count, and create an in-app admin notification within 60 seconds of the final failure
7. THE Bridgenetic system SHALL enforce a maximum job execution timeout of 90 seconds per job, after which the job is released back to the queue for retry

### Requirement 16: Email Notification System

**User Story:** As a merchant, I want professional email notifications for important events, so that I stay informed about my account activity.

#### Acceptance Criteria

1. WHEN any of the following events occurs: merchant onboarding welcome, KYC approval, KYC rejection, payment received, withdrawal completed, withdrawal failed, webhook delivery failures, or security alerts, THE Bridgenetic system SHALL send an email notification to the merchant's registered business email address within 30 seconds of the triggering event being dispatched to the queue
2. THE Bridgenetic system SHALL render all notification emails using the existing Bridgenetic email template system, applying the shared layout wrapper (header with logo, accent line, body content, and footer with unsubscribe link) and populating the template-defined variables for each notification type
3. THE Bridgenetic system SHALL dispatch all emails via Laravel queues to prevent blocking API responses
4. IF email delivery fails, THEN THE Bridgenetic system SHALL retry delivery up to 3 times with exponential backoff (30 seconds, 120 seconds, 480 seconds between attempts) before marking the delivery as permanently failed
5. IF all retry attempts for an email delivery are exhausted, THEN THE Bridgenetic system SHALL log the failure including the recipient address, template slug, failure reason, and timestamp to the system log
6. IF an email template referenced by a notification event has its is_active flag set to false, THEN THE Bridgenetic system SHALL skip sending that notification and log a warning indicating the template is inactive

### Requirement 17: Provider Monitoring and Health

**User Story:** As a platform operator, I want real-time monitoring of the Flutterwave provider, so that I can detect and respond to outages or degraded performance.

#### Acceptance Criteria

1. WHEN the Bridgenetic system makes a Flutterwave API call, THE Bridgenetic system SHALL log the endpoint, request payload (excluding fields containing secrets such as api_key, secret_key, and webhook_secret), HTTP response status code, response time in milliseconds, and response payload in the provider_logs table within 2 seconds of receiving the response
2. THE Bridgenetic system SHALL calculate a rolling availability percentage and average response time for the Flutterwave provider over a configurable rolling window (default: 5 minutes), where availability is defined as the percentage of API calls that returned an HTTP status code below 500
3. IF the Flutterwave provider error rate (percentage of API calls returning HTTP status code 500 or above) exceeds a configurable threshold (default: 10%) within the rolling window (default: 5 minutes) and a minimum sample size of 10 requests has been reached, THEN THE Bridgenetic system SHALL generate an admin alert notification visible on the admin dashboard and update the provider status to "degraded"
4. THE Bridgenetic system SHALL expose provider health metrics via the admin dashboard API including: current availability percentage, average response time in milliseconds, total request count within the rolling window, current error rate percentage, current provider status (operational, degraded, or down), and timestamp of the last health check
5. IF the Flutterwave provider error rate returns below the configured threshold for the duration of one full rolling window, THEN THE Bridgenetic system SHALL update the provider status back to "operational"

### Requirement 18: Database Schema

**User Story:** As a platform developer, I want a well-structured database schema, so that all payment data is stored efficiently and supports the required queries.

#### Acceptance Criteria

1. THE Bridgenetic system SHALL maintain these database tables: merchants, api_keys, customers, virtual_accounts, transactions, wallet_ledgers, withdrawals, webhook_logs, api_logs, audit_logs, merchant_kyc, providers, disputes, system_logs, system_settings, fees, email_templates, and webhook_deliveries
2. THE virtual_accounts table SHALL contain at minimum: id (primary key), merchant_id (foreign key to merchants), customer_id (foreign key to customers), account_number (unique string, max 20 characters), account_name (string, max 255 characters), bank_name (string, max 255 characters), provider_reference (nullable string), provider_name (string), provider_payload (nullable JSON), status (enum: active, inactive, closed; default: active), created_at, and updated_at
3. THE transactions table SHALL contain at minimum: id (primary key), merchant_id (foreign key to merchants), customer_id (nullable foreign key to customers), virtual_account_id (nullable foreign key to virtual_accounts), transaction_reference (unique string), provider_reference (nullable string), provider_name (nullable string), provider_transaction_id (nullable string), amount (decimal 16,2), fee (decimal 16,2, default 0), net_amount (decimal 16,2), currency (string max 5, default "NGN"), payer_name (nullable string), payer_bank (nullable string), narration (nullable string), status (enum: pending, successful, failed, reversed; default: pending), type (enum: deposit, withdrawal; default: deposit), provider_payload (nullable JSON), processed_at (nullable timestamp), created_at, and updated_at
4. WHEN a new payment provider is integrated, THE Bridgenetic system SHALL create additive database migrations that add provider-specific fields to existing tables without removing or renaming existing columns, and each migration SHALL be reversible via a down() method that drops only the newly added columns
5. THE Bridgenetic system SHALL define composite database indexes on foreign key and status columns used in query filters, including at minimum: virtual_accounts(merchant_id, status), transactions(merchant_id, status, type), transactions(provider_reference), wallet_ledgers(merchant_id, type), withdrawals(merchant_id, status), and webhook_logs(merchant_id, status)

### Requirement 19: Architectural Isolation

**User Story:** As a platform architect, I want merchants completely isolated from the payment provider, so that provider changes do not affect merchant integrations.

#### Acceptance Criteria

1. THE Bridgenetic system SHALL ensure that no provider-specific identifiers (e.g., Flutterwave transaction IDs, provider error codes), provider-specific error messages, or provider-specific API structures are exposed in merchant-facing API responses or webhook payloads
2. THE Bridgenetic system SHALL use internal reference identifiers (transaction_reference formatted as "TXN_{date}_{alphanumeric}") in all merchant-facing API responses and webhook payloads, while storing provider-specific references (provider_reference) in internal-only fields not returned to merchants via the API
3. WHEN the payment provider is changed, THE Bridgenetic system SHALL require changes only within the provider layer (classes implementing PaymentProviderInterface and ProviderManager registration) without modifying merchant-facing API response schemas, merchant-facing webhook payload structures, or merchant-accessible database columns
4. THE Provider_Manager SHALL implement the existing PaymentProviderInterface contract, and each registered provider class SHALL implement the methods: createVirtualAccount, verifyTransaction, verifyWebhook, parseWebhookPayload, and isAvailable
5. IF a provider-layer operation returns a provider-specific error, THEN THE Bridgenetic system SHALL translate it into a platform-defined error category (e.g., "payment_failed", "account_creation_failed", "verification_failed") before returning it in the merchant-facing API response, without exposing the originating provider name or provider error codes
6. THE Bridgenetic system SHALL ensure that merchant-facing API response schemas contain no fields that identify or vary by the active payment provider, limited to platform-defined fields: transaction_reference, amount, currency, status, type, fee, and timestamps

### Requirement 20: Security and Fraud Controls

**User Story:** As a platform administrator, I want comprehensive security controls, so that the platform is protected against fraud, unauthorized access, and data breaches.

#### Acceptance Criteria

1. THE Bridgenetic system SHALL validate all inbound Flutterwave webhooks by comparing the request signature against the stored webhook secret hash, and SHALL reject any request that fails validation with HTTP 401 before any further processing occurs
2. THE Bridgenetic system SHALL flag suspicious activity when any of the following thresholds are exceeded within a configurable time window (default: 5 minutes): more than 5 deposits to the same virtual account, a single withdrawal request exceeding the configured maximum withdrawal amount, or more than 3 failed withdrawal attempts from the same merchant within 1 hour
3. THE Bridgenetic system SHALL maintain an admin audit trail that records for each administrative action: the action performed, the admin user_id, the affected entity type and ID, the old values, the new values, the admin IP address, and the timestamp — covering at minimum KYC approvals, KYC rejections, withdrawal approvals, settings changes, and merchant status changes
4. IF failed login attempts from a single IP address exceed the configured threshold (default: 5 attempts), THEN THE Bridgenetic system SHALL lock out that IP for 60 seconds and create an admin notification visible in the admin dashboard
5. THE Bridgenetic system SHALL store all sensitive credentials (Flutterwave API keys, webhook secrets) encrypted at rest using Laravel encryption, and SHALL never expose decrypted credential values in API responses, logs, or error messages
6. THE Bridgenetic system SHALL implement 2FA readiness by providing a TOTP secret storage field on admin and merchant accounts, a verification method in the authentication service, and a configurable system setting to enable or disable 2FA enforcement — without requiring 2FA to be active at launch
7. WHEN suspicious activity is detected per the thresholds defined in criterion 2, THE Bridgenetic system SHALL create an admin notification, log the event in the audit trail with category "fraud_alert", and temporarily hold the flagged transaction for manual review
