# Requirements Document

## Introduction

This document defines the requirements for improving all merchant dashboard pages in the Bridgenetic payment gateway platform. The goal is to make each page more professional, advanced, and modern while maintaining the existing dark-theme design. Improvements include slug-based URLs for customer routes, enhanced filtering and search capabilities, data export functionality, summary statistics cards, and missing professional features across all merchant pages.

## Glossary

- **Dashboard_System**: The merchant-facing web application built with Laravel Blade, Tailwind CSS, and Alpine.js
- **Transaction_Page**: The page at `/merchant/transactions` displaying deposit and payment transaction history
- **Virtual_Account_Page**: The page at `/merchant/virtual-accounts` displaying assigned virtual bank accounts
- **Customer_Page**: The page at `/merchant/customers` displaying merchant's customer records
- **Withdrawal_Page**: The page at `/merchant/withdrawals` displaying withdrawal requests and history
- **API_Key_Page**: The page at `/merchant/api-keys` for managing API credentials
- **Webhook_Log_Page**: The page at `/merchant/webhook-logs` displaying webhook delivery history
- **API_Log_Page**: The page at `/merchant/api-logs` displaying API request/response logs
- **Reports_Page**: The page at `/merchant/reports` displaying analytics and downloadable reports
- **Wallet_Ledger_Page**: The page at `/merchant/wallet-ledger` displaying balance movement history
- **Settings_Page**: The page at `/merchant/settings` for managing merchant profile and configuration
- **Slug**: A URL-friendly string identifier derived from a name, used instead of numeric IDs in URLs
- **Stats_Card**: A summary card displaying a key metric with label, value, and optional trend indicator
- **Export_Function**: The ability to download displayed data as CSV or PDF
- **Merchant**: The authenticated business user accessing the dashboard

## Requirements

### Requirement 1: Customer Slug-Based URLs

**User Story:** As a merchant, I want customer detail pages to use readable slugs instead of numeric IDs, so that URLs are professional and do not expose internal database identifiers.

#### Acceptance Criteria

1. THE Dashboard_System SHALL generate a unique slug for each Customer record based on the customer_name field
2. WHEN a Customer is created, THE Dashboard_System SHALL auto-generate a slug using the customer_name and append a numeric suffix if a duplicate exists
3. WHEN a merchant navigates to a customer detail page, THE Dashboard_System SHALL resolve the Customer by slug instead of numeric ID
4. THE Dashboard_System SHALL use the slug in all customer-related URL generation including links, redirects, and form actions
5. WHEN a Customer slug does not match any record for the authenticated merchant, THE Dashboard_System SHALL return a 404 response

### Requirement 2: Transaction Page Enhancement

**User Story:** As a merchant, I want an advanced transaction management page with statistics, filtering, search, and export, so that I can efficiently monitor and analyze payment activity.

#### Acceptance Criteria

1. THE Transaction_Page SHALL display stats cards showing total transactions count, total successful amount, total failed count, and total fees collected
2. THE Transaction_Page SHALL provide filter controls for status (all, successful, pending, failed), type (all, deposit, withdrawal), date range (start and end date), and provider
3. WHEN a merchant applies filters, THE Transaction_Page SHALL reload the transaction list matching all selected filter criteria
4. THE Transaction_Page SHALL provide a text search field that filters transactions by reference, payer name, or amount
5. WHEN a merchant clicks the export button, THE Dashboard_System SHALL generate a CSV file containing the currently filtered transaction data and trigger a browser download
6. THE Transaction_Page SHALL display transactions in a paginated table with 20 records per page
7. WHEN a merchant clicks a transaction row, THE Dashboard_System SHALL navigate to a transaction detail view showing full transaction information including provider payload

### Requirement 3: Virtual Account Page Enhancement

**User Story:** As a merchant, I want an advanced virtual account management page with statistics, filtering, and bulk actions, so that I can efficiently manage assigned bank accounts.

#### Acceptance Criteria

1. THE Virtual_Account_Page SHALL display stats cards showing total accounts count, active accounts count, inactive accounts count, and total deposits received across all accounts
2. THE Virtual_Account_Page SHALL provide filter controls for status (all, active, inactive), bank name, and associated customer
3. WHEN a merchant applies filters, THE Virtual_Account_Page SHALL reload the account list matching all selected filter criteria
4. THE Virtual_Account_Page SHALL provide a text search field that filters accounts by account number, account name, or customer name
5. THE Virtual_Account_Page SHALL display a creation form allowing the merchant to create a new virtual account with customer selection
6. THE Virtual_Account_Page SHALL display accounts in a paginated table with 20 records per page
7. WHEN a merchant clicks an account row, THE Dashboard_System SHALL navigate to an account detail view showing account information and recent transactions on that account

### Requirement 4: Customer Page Enhancement

**User Story:** As a merchant, I want an advanced customer management page with statistics, search, and full CRUD operations, so that I can professionally manage my customer base.

#### Acceptance Criteria

1. THE Customer_Page SHALL display stats cards showing total customers count, customers added this month, customers with virtual accounts, and customers with transactions
2. THE Customer_Page SHALL provide a text search field that filters customers by name, email, or phone number
3. THE Customer_Page SHALL provide filter controls for date range (registration period) and status (has virtual account, has transactions)
4. WHEN a merchant clicks the add customer button, THE Dashboard_System SHALL display a modal form for creating a new customer with fields for name, email, phone, date of birth, address, city, and country
5. WHEN a merchant clicks a customer row, THE Dashboard_System SHALL navigate to the customer detail page using the customer slug in the URL
6. THE Customer_Page SHALL display customers in a paginated table with 20 records per page
7. WHEN a merchant views a customer detail page, THE Dashboard_System SHALL display the customer profile, associated virtual accounts, and transaction history for that customer
8. THE Customer_Page SHALL provide a CSV export button that downloads the currently filtered customer list

### Requirement 5: Withdrawal Page Enhancement

**User Story:** As a merchant, I want an advanced withdrawal management page with statistics, filtering, and a professional withdrawal request form, so that I can manage fund disbursements efficiently.

#### Acceptance Criteria

1. THE Withdrawal_Page SHALL display stats cards showing available balance, total withdrawn amount, pending withdrawal amount, and total withdrawal count
2. THE Withdrawal_Page SHALL provide filter controls for status (all, pending, approved, rejected, processed) and date range
3. WHEN a merchant applies filters, THE Withdrawal_Page SHALL reload the withdrawal list matching all selected filter criteria
4. THE Withdrawal_Page SHALL provide a withdrawal request form with fields for amount, bank name, account name, and account number
5. WHEN a merchant submits a withdrawal request, THE Dashboard_System SHALL validate that the requested amount does not exceed the available balance
6. IF the withdrawal amount exceeds the available balance, THEN THE Dashboard_System SHALL display an error message stating the maximum withdrawable amount
7. THE Withdrawal_Page SHALL display withdrawals in a paginated table with 20 records per page showing reference, amount, bank details, status, and date
8. WHEN a merchant clicks the export button, THE Dashboard_System SHALL generate a CSV file containing the currently filtered withdrawal data

### Requirement 6: API Key Page Enhancement

**User Story:** As a merchant, I want an advanced API key management page with usage statistics and clear key lifecycle management, so that I can securely manage API access credentials.

#### Acceptance Criteria

1. THE API_Key_Page SHALL display stats cards showing total keys count, active keys count, revoked keys count, and last API call timestamp
2. THE API_Key_Page SHALL display each key with its prefix (first 8 characters), type, status, creation date, and last used date
3. WHEN a merchant generates a new API key, THE Dashboard_System SHALL display the full secret key exactly once in a copy-friendly format with a copy-to-clipboard button
4. WHEN a merchant clicks revoke on an active key, THE Dashboard_System SHALL display a confirmation dialog before revoking the key
5. WHEN a merchant clicks regenerate on an active key, THE Dashboard_System SHALL display a confirmation dialog warning that the old key will stop working immediately
6. THE API_Key_Page SHALL display an integration guide section with example code snippets showing how to authenticate API requests

### Requirement 7: Webhook Log Page Enhancement

**User Story:** As a merchant, I want an advanced webhook log page with delivery statistics, filtering, and retry capabilities, so that I can monitor and troubleshoot webhook integrations.

#### Acceptance Criteria

1. THE Webhook_Log_Page SHALL display stats cards showing total webhooks sent, successful deliveries count, failed deliveries count, and average response time
2. THE Webhook_Log_Page SHALL provide filter controls for status (all, delivered, failed, pending), event type, and date range
3. WHEN a merchant applies filters, THE Webhook_Log_Page SHALL reload the log list matching all selected filter criteria
4. THE Webhook_Log_Page SHALL display logs in a paginated table with 20 records per page showing event, URL, status code, attempts, and timestamp
5. WHEN a merchant clicks a webhook log row, THE Dashboard_System SHALL display a detail view showing the full request payload and response body
6. WHEN a merchant clicks retry on a failed webhook, THE Dashboard_System SHALL re-send the webhook payload to the configured URL and update the log entry
7. THE Webhook_Log_Page SHALL provide a text search field that filters logs by event type or URL

### Requirement 8: API Log Page Enhancement

**User Story:** As a merchant, I want an advanced API log page with request statistics, filtering, and detailed request inspection, so that I can debug and monitor API integrations.

#### Acceptance Criteria

1. THE API_Log_Page SHALL display stats cards showing total API calls, successful calls count (2xx responses), failed calls count (4xx/5xx responses), and average response time
2. THE API_Log_Page SHALL provide filter controls for HTTP method (GET, POST, PUT, DELETE), response status code range, endpoint path, and date range
3. WHEN a merchant applies filters, THE API_Log_Page SHALL reload the log list matching all selected filter criteria
4. THE API_Log_Page SHALL display logs in a paginated table with 20 records per page showing method, endpoint, status code, response time, and timestamp
5. WHEN a merchant clicks an API log row, THE Dashboard_System SHALL display a detail view showing request headers, request body, response headers, and response body
6. THE API_Log_Page SHALL provide a text search field that filters logs by endpoint path or request IP address

### Requirement 9: Reports Page Enhancement

**User Story:** As a merchant, I want a comprehensive reports and analytics page with charts, date range selection, and downloadable reports, so that I can analyze business performance.

#### Acceptance Criteria

1. THE Reports_Page SHALL display summary stats cards showing total revenue, total fees paid, net revenue, and transaction success rate as a percentage
2. THE Reports_Page SHALL provide a date range selector allowing the merchant to choose predefined ranges (today, last 7 days, last 30 days, this month, last month, custom range)
3. WHEN a merchant selects a date range, THE Reports_Page SHALL update all charts and statistics to reflect the selected period
4. THE Reports_Page SHALL display a line chart showing daily transaction volume over the selected period
5. THE Reports_Page SHALL display a bar chart showing revenue breakdown by provider
6. THE Reports_Page SHALL display a pie chart showing transaction status distribution (successful, pending, failed)
7. WHEN a merchant clicks the download report button, THE Dashboard_System SHALL generate a PDF report containing the summary statistics and charts for the selected period
8. THE Reports_Page SHALL display a table of top customers by transaction volume within the selected period

### Requirement 10: Wallet Ledger Page Enhancement

**User Story:** As a merchant, I want an advanced wallet ledger page with balance statistics, filtering, and export, so that I can track all balance movements with full audit trail.

#### Acceptance Criteria

1. THE Wallet_Ledger_Page SHALL display stats cards showing current balance, total credits, total debits, and total ledger entries count
2. THE Wallet_Ledger_Page SHALL provide filter controls for type (all, credit, debit), date range, and minimum amount
3. WHEN a merchant applies filters, THE Wallet_Ledger_Page SHALL reload the ledger list matching all selected filter criteria
4. THE Wallet_Ledger_Page SHALL display ledger entries in a paginated table with 20 records per page showing type, amount, balance before, balance after, reference, description, and date
5. THE Wallet_Ledger_Page SHALL provide a text search field that filters entries by reference or description
6. WHEN a merchant clicks the export button, THE Dashboard_System SHALL generate a CSV file containing the currently filtered ledger data
7. THE Wallet_Ledger_Page SHALL display a running balance indicator showing how the balance changed over the filtered period

### Requirement 11: Settings Page Enhancement

**User Story:** As a merchant, I want a comprehensive settings page with organized sections for profile, security, webhook configuration, and notification preferences, so that I can manage all account settings in one place.

#### Acceptance Criteria

1. THE Settings_Page SHALL organize settings into tabbed sections: Profile, Security, Webhooks, and Notifications
2. THE Settings_Page SHALL display the Profile tab with editable fields for business name, business email, phone, business type, business category, address, city, state, and country
3. THE Settings_Page SHALL display the Security tab with a password change form requiring current password, new password, and password confirmation
4. THE Settings_Page SHALL display the Webhooks tab with an editable webhook URL field, a test webhook button, and a log of recent webhook delivery results
5. WHEN a merchant clicks the test webhook button, THE Dashboard_System SHALL send a test payload to the configured webhook URL and display the response status
6. THE Settings_Page SHALL display the Notifications tab with toggle switches for email notifications on deposits, withdrawals, and failed webhooks
7. WHEN a merchant updates any settings section, THE Dashboard_System SHALL validate the input and display a success or error message without full page reload where possible

### Requirement 12: Shared Page Components

**User Story:** As a merchant, I want consistent professional UI patterns across all pages, so that the dashboard feels cohesive and modern.

#### Acceptance Criteria

1. THE Dashboard_System SHALL display a page header on each merchant page containing the page title, a breadcrumb trail, and contextual action buttons
2. THE Dashboard_System SHALL display stats cards with a consistent design including an icon, label, formatted value, and optional percentage change indicator
3. THE Dashboard_System SHALL display all data tables with consistent column alignment, hover states, and responsive behavior on smaller screens
4. THE Dashboard_System SHALL display loading states using skeleton placeholders while data is being fetched via Alpine.js
5. THE Dashboard_System SHALL display empty states with an illustration and helpful message when no data matches the current filters
6. THE Dashboard_System SHALL display confirmation dialogs for destructive actions using a modal overlay with cancel and confirm buttons
