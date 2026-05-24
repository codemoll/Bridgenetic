# Requirements Document

## Introduction

Complete redesign and build-out of the merchant dashboard for the Bridgenetic payment gateway platform. This feature transforms the existing light-themed, partially-complete merchant dashboard into a fully professional, dark fintech-themed dashboard with complete business logic, API key management, customer management, and all missing pages. The design matches the public-facing pages (dark navy backgrounds, glassmorphism effects, purple/blue gradients, Inter + Space Grotesk fonts). All code must be production-ready with real logic — no placeholders, no TODOs, no dummy functions.

## Glossary

- **Dashboard_System**: The complete merchant-facing web application including layout, sidebar, navigation, and all page views served under the `/merchant` route prefix
- **API_Key_Manager**: The subsystem responsible for generating, displaying, revoking, and regenerating test and live API keys for merchants within the dashboard UI
- **Customer_Manager**: The subsystem responsible for displaying, creating, editing, searching, and managing customer records and their associated virtual accounts
- **Layout_Engine**: The merchant Blade layout (`layouts/merchant.blade.php`) that provides the sidebar, top navigation, and page shell for all merchant pages
- **Dark_Theme**: The visual design system using dark navy backgrounds (#050816, #0B1020, #0d1225), glassmorphism card effects (backdrop-blur, semi-transparent borders), purple/blue accent gradients (#5B5FF5, #3B82F6, #6366f1), Inter body font, and Space Grotesk display font
- **Merchant**: An authenticated business user who accesses the dashboard to manage payments, customers, virtual accounts, and withdrawals
- **Virtual_Account**: A dedicated bank account number generated for a customer, used to receive deposits that credit the merchant's wallet
- **Withdrawal_System**: The subsystem handling withdrawal requests, displaying withdrawal history, and providing withdrawal request forms
- **Transaction_Viewer**: The subsystem displaying transaction history with filtering, search, and detail views
- **Webhook_Monitor**: The subsystem displaying webhook delivery logs with payload inspection
- **API_Log_Viewer**: The subsystem displaying API request/response logs with filtering
- **Settings_Manager**: The subsystem managing merchant profile, webhook URL configuration, password changes, and account preferences
- **Reports_Page**: The analytics and reporting page showing charts, summaries, and exportable data about merchant activity
- **Wallet_Ledger_Viewer**: The subsystem displaying the merchant's wallet transaction history (credits, debits, balance changes)

## Requirements

### Requirement 1: Dashboard Layout Redesign

**User Story:** As a Merchant, I want the dashboard layout to use a modern dark fintech theme matching the public pages, so that the platform feels cohesive and professional.

#### Acceptance Criteria

1. THE Layout_Engine SHALL render a dark-themed sidebar with background color #0B1020, glassmorphism card effects using backdrop-blur and semi-transparent borders, and purple/blue gradient accents
2. THE Layout_Engine SHALL load Inter font for body text and Space Grotesk font for display headings via Google Fonts CDN, with a fallback stack of system-ui, sans-serif if the CDN fonts fail to load within 3 seconds
3. THE Layout_Engine SHALL render navigation links for Dashboard, Transactions, Virtual Accounts, Customers, Withdrawals, API Keys, Webhooks, API Logs, Reports, Wallet Ledger, Settings, and API Documentation in the sidebar in that order
4. THE Layout_Engine SHALL highlight the currently active navigation item using a purple (#7c3aed) left-border indicator of 3px width and a background of rgba(124, 58, 237, 0.1)
5. THE Layout_Engine SHALL render a top navigation bar with background color #0B1020, the merchant business name, a notification bell icon, and a quick-access API Documentation link with semi-transparent border styling consistent with the sidebar
6. WHEN the viewport width is less than 1024px, THE Layout_Engine SHALL hide the sidebar and display a hamburger menu button in the top navigation bar
7. WHEN the merchant taps the hamburger menu button on viewports less than 1024px, THE Layout_Engine SHALL display the sidebar as a full-height overlay with a semi-transparent backdrop, dismissible by tapping the backdrop area or navigating to a new page
8. THE Layout_Engine SHALL display the merchant's available balance formatted as Nigerian Naira (₦) with two decimal places in the sidebar, with a show/hide toggle that masks the balance as "₦••••••••" when hidden, and a "Request Withdrawal" call-to-action button linking to the Withdrawals page
9. WHILE the page is loading, THE Layout_Engine SHALL display content area backgrounds using color #050816 with card surfaces using rgba(255,255,255,0.03) borders
10. THE Layout_Engine SHALL ensure all navigation links and interactive elements in the sidebar and top bar meet a minimum touch target size of 44x44 CSS pixels and a color contrast ratio of at least 4.5:1 against their background

### Requirement 2: Dashboard Overview Page

**User Story:** As a Merchant, I want a comprehensive dashboard overview showing my key metrics, recent activity, and system status, so that I can monitor my business at a glance.

#### Acceptance Criteria

1. THE Dashboard_System SHALL display stat cards showing Total Balance (available_balance), Total Deposits (sum of successful deposit transactions), Total Withdrawn (withdrawn_balance), Pending Withdrawals (pending_balance), Virtual Accounts Count, and Customers Count, each displaying the value formatted as currency (NGN with 2 decimal places) or as a whole number for counts, with the Dark_Theme styling
2. THE Dashboard_System SHALL compute Total Deposits by summing the amount field of all transactions where type is "deposit" and status is "successful" for the authenticated Merchant
3. WHEN the Merchant selects a time period filter (This Week, This Month, or Last 30 Days), THE Dashboard_System SHALL display a deposits overview bar chart showing daily deposit totals for the selected period, defaulting to "This Week" on initial page load
4. THE Dashboard_System SHALL display the five most recent deposit transactions ordered by creation date descending, showing payer name, virtual account number, amount formatted as NGN currency, and status (successful, pending, or failed)
5. THE Dashboard_System SHALL display a system status section showing operational health of Collections, Webhooks, API, and Withdrawals subsystems, each indicated as either "Operational" or "Degraded"
6. THE Dashboard_System SHALL display a quick actions grid with links to Create Virtual Account, Request Withdrawal, Generate API Key, and View API Docs, where each link navigates to the corresponding Merchant feature page
7. THE Dashboard_System SHALL display the three most recent withdrawals ordered by creation date descending, showing bank name, account number, amount formatted as NGN currency, and status
8. THE Dashboard_System SHALL display a virtual accounts donut chart showing the count of accounts in each status: active, pending, and inactive for the authenticated Merchant
9. WHEN the Merchant has no transactions and no virtual accounts, THE Dashboard_System SHALL display contextual empty states with a message guiding the Merchant to create their first virtual account or view API documentation
10. IF the Dashboard_System fails to load metric data within 10 seconds, THEN THE Dashboard_System SHALL display an error indication in place of the affected stat card or chart section while preserving any successfully loaded components

### Requirement 3: API Key Management

**User Story:** As a Merchant, I want to generate, view, revoke, and regenerate API keys directly from the dashboard, so that I can manage my integration credentials without using the API.

#### Acceptance Criteria

1. THE API_Key_Manager SHALL display a dedicated API Keys page listing all API keys belonging to the authenticated Merchant with key prefix, creation date, last-used date, and active/revoked status, sorted by creation date descending
2. WHEN the Merchant clicks "Generate Test Key", THE API_Key_Manager SHALL create a new API key with prefix `gw_test_` followed by 32 random alphanumeric characters, store the hashed secret, and display the full secret exactly once in a dismissible panel with a copy-to-clipboard button
3. WHEN the Merchant clicks "Generate Live Key", THE API_Key_Manager SHALL create a new API key with prefix `gw_live_` followed by 32 random alphanumeric characters, store the hashed secret, and display the full secret exactly once in a dismissible panel with a copy-to-clipboard button
4. WHEN the Merchant clicks "Revoke" on an active API key, THE API_Key_Manager SHALL present a confirmation dialog requiring the Merchant to confirm the action before setting the key's `is_active` field to false and displaying a success notification
5. WHEN the Merchant clicks "Regenerate" on an existing key and confirms the action in the confirmation dialog, THE API_Key_Manager SHALL deactivate the current key, generate a new key of the same type (test or live), and display the new secret exactly once in a dismissible panel with a copy-to-clipboard button
6. THE API_Key_Manager SHALL display a warning banner stating that secret keys are shown only once and cannot be retrieved after the secret panel is dismissed or the page is navigated away from
7. IF the Merchant attempts to generate a key while their account status is not "active", THEN THE API_Key_Manager SHALL disable the generate buttons and display an error message indicating that API keys require an active account
8. WHEN the Merchant generates a new live key, THE API_Key_Manager SHALL deactivate any previously active live key and update the merchant's `api_key` column with the newly generated live key value
9. THE API_Key_Manager SHALL allow a maximum of 1 active test key and 1 active live key per Merchant at any time; generating a new key of the same type SHALL automatically deactivate the previous active key of that type
10. IF the Merchant clicks "Revoke" or "Regenerate" on an already-revoked key, THEN THE API_Key_Manager SHALL not display the revoke or regenerate actions for inactive keys

### Requirement 4: Customer Management

**User Story:** As a Merchant, I want to view, create, edit, search, and manage my customers with full detail views, so that I can maintain accurate customer records.

#### Acceptance Criteria

1. THE Customer_Manager SHALL display a paginated table (20 records per page) of all customers belonging to the authenticated Merchant with name, email, phone, external ID, virtual account count, and creation date
2. THE Customer_Manager SHALL provide a search input that filters the displayed customer list by name, email, or phone using Alpine.js client-side filtering, updating visible results on each keystroke without a full page reload
3. WHEN the Merchant submits the "Add Customer" form with valid data (customer_name: required string max 255 characters, customer_email: required valid email format max 255 characters, customer_phone: required string max 20 characters, date_of_birth: required date before today, address: required string max 500 characters, city: required string max 100 characters, country: optional string max 100 characters defaulting to "Nigeria", external_customer_id: optional string max 100 characters), THE Customer_Manager SHALL create a new Customer record associated with the authenticated Merchant and display a success notification
4. IF the "Add Customer" form submission fails validation, THEN THE Customer_Manager SHALL display field-level validation error messages indicating which fields are invalid and preserve the entered form data
5. WHEN the Merchant clicks "Edit" on a customer row, THE Customer_Manager SHALL display a modal pre-filled with the customer's current data allowing updates to name, email, phone, address, city, country, and external ID
6. WHEN the Merchant submits the edit form with valid data, THE Customer_Manager SHALL update the Customer record and display a success notification
7. IF the edit form submission fails validation, THEN THE Customer_Manager SHALL display field-level validation error messages and preserve the customer's entered changes in the modal
8. THE Customer_Manager SHALL display a customer detail view showing all customer fields, associated virtual accounts with account numbers and bank names, and the 10 most recent transactions for that customer ordered by date descending
9. WHEN the Merchant clicks "Create Virtual Account" for a customer who has zero virtual accounts, THE Customer_Manager SHALL display a provider selection modal and submit the request to the VirtualAccountService
10. IF the customer creation request contains an email already used by another customer of the same Merchant, THEN THE Customer_Manager SHALL display a validation error indicating the email is already in use without creating a duplicate record
11. THE Customer_Manager SHALL display summary statistics showing total customers, customers with at least one virtual account, and customers with zero virtual accounts

### Requirement 5: Transactions Page

**User Story:** As a Merchant, I want a complete transactions page with filtering, search, and detail views, so that I can track all payment activity.

#### Acceptance Criteria

1. THE Transaction_Viewer SHALL display a paginated table of all transactions for the authenticated Merchant with columns: reference, type, amount, fee, net amount, payer name, status, and date, sorted by date descending, with 20 transactions per page
2. THE Transaction_Viewer SHALL provide filter controls for status (all, successful, pending, failed), type (all, deposit, withdrawal), and date range (start date and end date selectable via date inputs)
3. WHEN the Merchant clicks on a transaction row, THE Transaction_Viewer SHALL display a detail modal showing: transaction reference, provider reference, provider name, type, amount, fee, net amount, currency, payer name, payer bank, narration, status, virtual account number, virtual account bank name, customer name, customer email, and processed date
4. THE Transaction_Viewer SHALL display summary cards showing total transaction count, total successful amount, total pending amount, and total failed count computed from the currently applied filters including status, type, and date range
5. THE Transaction_Viewer SHALL style all elements using the Dark_Theme with glassmorphism table containers and purple accent colors for interactive elements
6. THE Transaction_Viewer SHALL provide a text search input that filters transactions by reference, payer name, or amount, updating the displayed results within 1 second of the Merchant finishing input
7. IF the current filters and search return no matching transactions, THEN THE Transaction_Viewer SHALL display an empty-state message indicating no transactions were found for the selected criteria

### Requirement 6: Virtual Accounts Page

**User Story:** As a Merchant, I want a complete virtual accounts page showing all generated accounts with their details and status, so that I can manage my collection infrastructure.

#### Acceptance Criteria

1. THE Dashboard_System SHALL display a paginated table (20 rows per page) of all virtual accounts for the authenticated Merchant with account number, account name, bank name, customer name, provider name, status, and creation date, sorted by creation date descending
2. THE Dashboard_System SHALL display summary cards showing total accounts count, active accounts count, and accounts count grouped by provider (FossaPay, StroWallet)
3. THE Dashboard_System SHALL provide a search input that filters virtual accounts by account number, account name, or customer name
4. WHEN the Merchant clicks on a virtual account row, THE Dashboard_System SHALL display a detail view showing the account information (account number, account name, bank name, provider, status, creation date), associated customer (name, email, phone), and the 10 most recent transactions received on that account with reference, amount, status, and date
5. WHEN the Merchant clicks the "Create New Account" button, THE Dashboard_System SHALL open a flow that presents a list of existing customers for selection and a provider choice (FossaPay or StroWallet), then submits the request to the VirtualAccountService
6. IF the virtual account creation request fails, THEN THE Dashboard_System SHALL display an error message indicating the reason for failure without navigating away from the virtual accounts page
7. THE Dashboard_System SHALL style all elements using the Dark_Theme

### Requirement 7: Withdrawals Page

**User Story:** As a Merchant, I want a complete withdrawals page with a withdrawal request form and history, so that I can manage fund disbursements.

#### Acceptance Criteria

1. THE Withdrawal_System SHALL display a paginated table (20 rows per page) of all withdrawals for the authenticated Merchant with columns: reference, amount, fee, bank name, account number, account name, status, and date
2. THE Withdrawal_System SHALL provide a "Request Withdrawal" button that opens a form requiring bank name (max 100 characters), account number (exactly 10 digits), account name (max 255 characters), and amount (minimum 1,000 NGN, maximum 10,000,000 NGN)
3. WHEN the Merchant submits a valid withdrawal request, THE Withdrawal_System SHALL create a Withdrawal record with status "pending", deduct the requested amount plus the flat withdrawal fee from the merchant's available_balance, add the requested amount to pending_balance, and create a WalletLedger entry recording the total debit
4. IF the requested withdrawal amount plus the flat withdrawal fee exceeds the merchant's available_balance, THEN THE Withdrawal_System SHALL display an error message indicating insufficient funds without creating the withdrawal
5. IF the merchant's account status is not "active", THEN THE Withdrawal_System SHALL disable the withdrawal request form and display a message indicating that account activation is required before withdrawals can be made
6. THE Withdrawal_System SHALL display summary cards showing total withdrawn (lifetime successful withdrawals), pending withdrawals amount, and number of pending requests
7. THE Withdrawal_System SHALL style all elements using the Dark_Theme
8. IF the Merchant submits a withdrawal request with an amount below the minimum (1,000 NGN) or above the maximum (10,000,000 NGN), THEN THE Withdrawal_System SHALL display a validation error message indicating the allowed withdrawal range without creating the withdrawal

### Requirement 8: Webhook Logs Page

**User Story:** As a Merchant, I want to monitor webhook deliveries with payload inspection, so that I can debug integration issues.

#### Acceptance Criteria

1. THE Webhook_Monitor SHALL display a paginated table (20 rows per page) of all webhook logs for the authenticated Merchant, sorted by date descending (newest first), showing columns: event type, URL, response code, attempts count, status, and date
2. WHEN the Merchant clicks on a webhook log row, THE Webhook_Monitor SHALL display a detail modal showing the full JSON payload, response body (or a "No response received" indicator if the response body is empty), and a delivery timeline listing each attempt with its timestamp and outcome
3. THE Webhook_Monitor SHALL provide filter controls for status (all, sent, pending, failed) and event type, with "all" as the default selection for both filters
4. THE Webhook_Monitor SHALL display summary cards showing total webhooks sent, success rate percentage, and failed delivery count, calculated from all webhook logs belonging to the authenticated Merchant
5. THE Webhook_Monitor SHALL style all elements using the Dark_Theme with color-coded JSON payload display distinguishing keys, string values, numeric values, and boolean values
6. IF the authenticated Merchant has no webhook logs matching the current filters, THEN THE Webhook_Monitor SHALL display an empty state message indicating no webhook deliveries were found

### Requirement 9: API Logs Page

**User Story:** As a Merchant, I want to monitor my API usage with request/response details, so that I can debug and optimize my integration.

#### Acceptance Criteria

1. THE API_Log_Viewer SHALL display a paginated table of all API logs for the authenticated Merchant with HTTP method, endpoint, response code, response time in milliseconds, IP address, and date, showing 20 entries per page
2. WHEN the Merchant clicks on an API log row, THE API_Log_Viewer SHALL display a detail modal showing request headers, request body, response body, and response time in milliseconds
3. THE API_Log_Viewer SHALL provide filter controls for HTTP method (GET, POST, PUT, DELETE), response code range (2xx, 4xx, 5xx), and date range (start date and end date)
4. THE API_Log_Viewer SHALL display summary cards showing total API calls, average response time in milliseconds, error rate percentage calculated as the count of responses with 4xx and 5xx codes divided by total responses multiplied by 100, and count of calls made today based on server timezone
5. THE API_Log_Viewer SHALL style all elements using the Dark_Theme with syntax-highlighted JSON request/response display
6. IF the Merchant applies filters that match no API log records, THEN THE API_Log_Viewer SHALL display the filtered table with zero rows and a message indicating no logs match the selected filters

### Requirement 10: Settings Page

**User Story:** As a Merchant, I want a comprehensive settings page to manage my profile, webhook URL, password, and account preferences, so that I can configure my account.

#### Acceptance Criteria

1. THE Settings_Manager SHALL display the merchant's business profile with business_name, phone, and webhook_url as editable fields, and email, status, KYC status, and member since date as read-only fields
2. WHEN the Merchant submits profile updates with valid data (business_name: non-empty string, maximum 255 characters; phone: maximum 20 characters; webhook_url: valid URL format, maximum 500 characters), THE Settings_Manager SHALL update the merchant's business_name, phone, and webhook_url fields
3. IF the Merchant submits profile updates with invalid data, THEN THE Settings_Manager SHALL display a field-level error message indicating the validation failure without modifying any stored values
4. THE Settings_Manager SHALL provide a password change form requiring current password, new password, and password confirmation
5. WHEN the Merchant submits a valid password change (current password matches, new password meets minimum 8 characters with at least one uppercase letter, one lowercase letter, and one number, and new password matches confirmation), THE Settings_Manager SHALL update the merchant's password hash
6. IF the current password provided does not match the stored hash, THEN THE Settings_Manager SHALL display an error message without changing the password
7. THE Settings_Manager SHALL provide a webhook URL configuration field with a "Test Webhook" button that sends a test payload to the configured URL and displays the delivery result status (success with HTTP response code, or failure with error indication) within 10 seconds
8. IF the Test Webhook delivery fails or the configured URL is unreachable, THEN THE Settings_Manager SHALL display an error message indicating the failure reason without modifying the stored webhook URL
9. THE Settings_Manager SHALL display account balance information (available, pending, withdrawn) in a read-only summary card
10. THE Settings_Manager SHALL style all elements using the Dark_Theme

### Requirement 11: Reports and Analytics Page

**User Story:** As a Merchant, I want a reports page with charts and summaries of my business activity, so that I can analyze trends and make informed decisions.

#### Acceptance Criteria

1. WHEN the Merchant navigates to the Reports_Page, THE Reports_Page SHALL display a revenue summary showing total deposits, total fees paid, net revenue, and total withdrawals computed from successful Transaction and completed Withdrawal records, with the time period defaulting to 30 days
2. WHEN the Merchant selects a time period (7 days, 30 days, 90 days, or all time), THE Reports_Page SHALL recompute and update all displayed analytics data to reflect only records within the selected period
3. THE Reports_Page SHALL display a bar chart showing daily deposit amounts (summed from successful deposit Transactions) for the selected time period
4. THE Reports_Page SHALL display a breakdown of transactions by provider (FossaPay vs StroWallet) showing the count of successful transactions and total deposit amount for each provider
5. THE Reports_Page SHALL display the top 10 customers ranked by total successful deposit amount, showing customer_name, total deposit amount, and transaction count
6. THE Reports_Page SHALL display a monthly comparison table showing total deposits, total withdrawals, total fees, and net amount for each month within the selected time period
7. THE Reports_Page SHALL compute all analytics data exclusively from Transaction, Withdrawal, and WalletLedger records belonging to the authenticated Merchant, including only successful Transactions and completed Withdrawals in monetary totals
8. IF the authenticated Merchant has no records for the selected time period, THEN THE Reports_Page SHALL display a message indicating no data is available for the selected period in place of charts and summaries
9. THE Reports_Page SHALL style all elements using the Dark_Theme with chart colors using purple and blue gradient accents

### Requirement 12: Wallet Ledger Page

**User Story:** As a Merchant, I want to view my complete wallet transaction history showing all credits and debits, so that I can audit my balance changes.

#### Acceptance Criteria

1. THE Wallet_Ledger_Viewer SHALL display a paginated table of all wallet ledger entries for the authenticated Merchant with type (credit/debit), amount, balance before, balance after, reference, description, and date, sorted by date descending (most recent first), with 20 entries per page
2. THE Wallet_Ledger_Viewer SHALL provide filter controls for type (all, credit, debit) and date range, with the default view showing all types and all dates
3. WHEN the Merchant applies filters, THE Wallet_Ledger_Viewer SHALL update the summary cards to reflect totals for the filtered result set, showing total credits, total debits, net change (total credits minus total debits), and number of entries matching the current filters
4. THE Wallet_Ledger_Viewer SHALL display a current wallet balance card showing the merchant's available balance independent of applied filters
5. THE Wallet_Ledger_Viewer SHALL color-code entries with green for credits and red for debits
6. THE Wallet_Ledger_Viewer SHALL style all elements using the Dark_Theme
7. IF the authenticated Merchant has no wallet ledger entries matching the current filters, THEN THE Wallet_Ledger_Viewer SHALL display an empty state message indicating no entries were found

### Requirement 13: API Documentation Page

**User Story:** As a Merchant, I want comprehensive in-dashboard API documentation with code examples, so that I can integrate without leaving the dashboard.

#### Acceptance Criteria

1. THE Dashboard_System SHALL display an API documentation page with sections for Authentication, Customers, Virtual Accounts, Transactions, Withdrawals, Webhooks, and API Keys, where each section documents all endpoints available to the Merchant for that resource including HTTP method, URL path, description, and authentication requirements
2. THE Dashboard_System SHALL display code examples in PHP/Laravel, Node.js, and Python for each endpoint, with a tabbed language switcher allowing the Merchant to toggle between languages, where each example includes the API key header, request construction, and response handling
3. THE Dashboard_System SHALL display request/response schemas with field descriptions, types, and required indicators for each endpoint
4. THE Dashboard_System SHALL display webhook event documentation listing each event type (deposit.successful, deposit.failed, withdrawal.successful, withdrawal.failed) with payload structures and signature verification examples in all three supported languages
5. THE Dashboard_System SHALL provide a sidebar navigation within the docs page listing all documentation sections as anchor links that scroll the page to the corresponding section
6. THE Dashboard_System SHALL style all elements using the Dark_Theme with syntax-highlighted code blocks using a dark code theme
7. THE Dashboard_System SHALL provide a copy-to-clipboard button on each code example block that copies the code content and displays a confirmation indicator for 2 seconds

### Requirement 14: Professional UI Quality

**User Story:** As a Merchant, I want all dashboard pages to have consistent, professional styling with smooth interactions, so that the platform feels trustworthy and polished.

#### Acceptance Criteria

1. THE Dashboard_System SHALL apply glassmorphism effects to all card components using semi-transparent background, semi-transparent border, and backdrop blur consistent with the Dark_Theme design tokens defined in the project's Tailwind configuration
2. THE Dashboard_System SHALL use purple-to-blue gradient accents for primary buttons, active navigation states, and highlight elements, matching the accent color palette defined in the project's Tailwind configuration
3. THE Dashboard_System SHALL display all monetary values formatted with the Naira symbol (₦), comma-separated thousands, and exactly two decimal places (e.g., ₦1,250,000.00) for values in the range 0.00 to 999,999,999.99
4. WHEN a data table or list component contains no records, THE Dashboard_System SHALL display an empty state containing a relevant icon, a heading stating what data is missing, and a call-to-action guiding the user to create or generate the first record
5. WHEN a success or error flash message is triggered, THE Dashboard_System SHALL display a toast notification that appears within 300ms, remains visible for 5 seconds, is dismissible by the user before the timeout, and uses styling consistent with the Dark_Theme color palette
6. THE Dashboard_System SHALL ensure all interactive elements (buttons, links, form inputs) have hover and focus states that meet WCAG 2.1 AA contrast requirements (minimum 3:1 against adjacent colors) with CSS transitions not exceeding 300ms duration
7. THE Dashboard_System SHALL render all pages responsively using a single-column layout at viewport widths below 768px and multi-column grid layouts at viewport widths of 768px and above
8. THE Dashboard_System SHALL use Font Awesome 6.x icons for all navigation items, stat cards, and action buttons, with each icon semantically matching its associated label or action
