# Requirements Document

## Introduction

Complete redesign and rebuild of the admin panel for the PayBridge payment gateway platform. The new admin dashboard follows a professional design with a dark-themed sidebar, card-based layout, data visualizations, and comprehensive management pages covering all aspects of merchant management, transaction monitoring, system operations, and reporting. All pages referenced in the sidebar navigation must be fully implemented with proper controllers, views, database tables, and business logic.

## Glossary

- **Admin_Panel**: The administrative interface used by platform operators to manage merchants, transactions, and system operations
- **Dashboard**: The main overview page showing key metrics, charts, recent activity, and system health
- **Sidebar**: The dark-themed left navigation panel containing grouped menu items for all admin pages
- **Top_Bar**: The horizontal header bar containing search, notifications, date range picker, and theme toggle
- **Stats_Card**: A card component displaying a single metric with label, value, and optional trend indicator
- **Provider**: A third-party payment service integrated into the platform (e.g., Strowallet, FossaPay)
- **Dispute**: A transaction contested by a customer or merchant requiring admin resolution
- **Chargeback**: A forced reversal of a transaction initiated by a bank or card network
- **System_Log**: Application-level log entries capturing errors, warnings, and informational events
- **Quick_Action**: A shortcut button on the dashboard for common admin tasks
- **KYC_Verification**: Know Your Customer identity verification process for merchants
- **Virtual_Account**: A bank account number assigned to a customer for receiving deposits
- **Webhook**: An HTTP callback sent to a merchant's URL when events occur on the platform
- **Fee_Configuration**: Rules defining how transaction fees are calculated (flat, percentage, or tiered)
- **System_Health**: Real-time status indicators for platform infrastructure components

## Requirements

### Requirement 1: Admin Layout Redesign

**User Story:** As an admin, I want a professional dark-themed sidebar layout with grouped navigation, so that I can efficiently access all management pages.

#### Acceptance Criteria

1. THE Admin_Panel SHALL display a dark-themed sidebar (slate-900/gray-900) fixed on the left side with a width of 256px containing the platform logo and grouped navigation links
2. THE Sidebar SHALL organize navigation items into three labeled sections: MANAGEMENT (Dashboard, Merchants, KYC Verification, Customers, Virtual Accounts, Transactions, Withdrawals), OPERATIONS (Providers, Webhooks, Disputes & Chargebacks, Fees & Charges, System Settings), and MONITORING (API Logs, Audit Logs, System Logs, Reports & Analytics)
3. THE Sidebar SHALL highlight the currently active page with a distinct background color and display an admin profile section at the bottom showing the admin name, role, and online status indicator
4. THE Top_Bar SHALL contain a hamburger menu icon for mobile sidebar toggle, the current page title, a search bar with placeholder text and keyboard shortcut indicator, a dark/light mode toggle, a notification bell with unread count badge, and a date range picker
5. THE Admin_Panel SHALL be fully responsive, collapsing the sidebar into a mobile drawer on screens smaller than 1024px
6. WHEN the hamburger menu icon is clicked on mobile, THE Admin_Panel SHALL toggle the sidebar visibility with a slide-in animation and backdrop overlay

### Requirement 2: Dashboard Overview Page

**User Story:** As an admin, I want a comprehensive dashboard showing key platform metrics at a glance, so that I can monitor business performance and system health.

#### Acceptance Criteria

1. THE Dashboard SHALL display a row of Stats_Cards showing: Total Volume (sum of successful transactions for selected period), Total Transactions (count for selected period), Total Merchants (total registered count), Successful Deposits (amount with success rate percentage), Pending Withdrawals (total amount with request count), and Platform Revenue (total fees collected for selected period)
2. THE Dashboard SHALL display an area/line chart labeled "Overview" showing Volume (₦) and Transaction count plotted over time for the selected date range
3. THE Dashboard SHALL display a "Recent Transactions" table showing the 10 most recent transactions with columns: Reference, Merchant, Amount, Type, Status (color-coded badge), and Time
4. THE Dashboard SHALL display a "Top Merchants" section listing the top 5 merchants by volume with their name, avatar/initial, total volume, and transaction count for the selected period
5. THE Dashboard SHALL display a "Withdrawals Overview" donut chart showing the distribution of withdrawals by status (Pending, Processing, Successful, Failed) with amounts and percentages
6. THE Dashboard SHALL display a "System Health" section showing operational status and response metrics for: API, Webhooks, Database, Queue Workers, and Storage
7. THE Dashboard SHALL display a "Provider Status" section listing each configured payment provider with their operational status badge, uptime percentage, and average response time
8. THE Dashboard SHALL display a "Recent Activity" timeline showing the last 10 audit log entries with event description, timestamp, and relevant entity
9. THE Dashboard SHALL display a "Quick Actions" section with shortcut buttons for: Approve Merchants, Review Withdrawals, View Disputes, System Settings, and Generate Report
10. WHEN the date range picker value changes, THE Dashboard SHALL reload all metrics and charts to reflect the selected time period

### Requirement 3: Merchants Management Page

**User Story:** As an admin, I want to view, search, filter, and manage all registered merchants, so that I can oversee merchant operations and take action when needed.

#### Acceptance Criteria

1. THE Admin_Panel SHALL display a paginated table of all merchants with columns: Business Name, Email, Status (badge), KYC Status (badge), Balance, Transactions Count, and Registration Date
2. THE Admin_Panel SHALL provide search functionality filtering merchants by business name, email, or phone number
3. THE Admin_Panel SHALL provide filter controls for merchant status (active, inactive, suspended, frozen) and KYC status (pending, submitted, approved, rejected)
4. WHEN an admin clicks on a merchant row, THE Admin_Panel SHALL navigate to a merchant detail page showing full profile information, KYC documents, transaction history, withdrawal history, API keys, and balance details
5. THE Admin_Panel SHALL allow admins to change a merchant's status (active, inactive, suspended, frozen) from the detail page with a confirmation dialog
6. THE Admin_Panel SHALL display merchant statistics on the detail page including total volume, transaction count, success rate, and average transaction value

### Requirement 4: KYC Verification Page

**User Story:** As an admin, I want a dedicated KYC verification queue, so that I can efficiently review and process merchant identity verification submissions.

#### Acceptance Criteria

1. THE Admin_Panel SHALL display a filterable list of KYC submissions with tabs for: Pending Review, Approved, and Rejected
2. THE Admin_Panel SHALL show each KYC submission with merchant name, submission date, document types submitted, and current status
3. WHEN an admin opens a KYC submission, THE Admin_Panel SHALL display all uploaded documents (government ID, proof of address, passport photo, CAC certificate, director ID, business address proof, utility bill) with inline preview capability
4. THE Admin_Panel SHALL provide Approve and Reject buttons on the KYC detail page, where rejection requires a reason text input
5. WHEN KYC is approved, THE Admin_Panel SHALL update the merchant's kyc_status to "approved" and status to "active"
6. WHEN KYC is rejected, THE Admin_Panel SHALL update the merchant's kyc_status to "rejected" and store the rejection reason

### Requirement 5: Customers Management Page

**User Story:** As an admin, I want to view and manage all customers across all merchants, so that I can monitor customer activity and resolve issues.

#### Acceptance Criteria

1. THE Admin_Panel SHALL display a paginated table of all customers with columns: Customer Name, Email, Phone, Merchant (parent), Virtual Accounts Count, Total Transactions, and Registration Date
2. THE Admin_Panel SHALL provide search functionality filtering customers by name, email, phone, or merchant name
3. WHEN an admin clicks on a customer row, THE Admin_Panel SHALL navigate to a customer detail page showing profile information, linked virtual accounts, and transaction history
4. THE Admin_Panel SHALL display customer statistics including total deposit volume, transaction count, and linked account details

### Requirement 6: Virtual Accounts Management Page

**User Story:** As an admin, I want to view and monitor all virtual accounts across the platform, so that I can track account usage and troubleshoot issues.

#### Acceptance Criteria

1. THE Admin_Panel SHALL display a paginated table of all virtual accounts with columns: Account Number, Account Name, Bank Name, Customer, Merchant, Provider, Status (badge), and Creation Date
2. THE Admin_Panel SHALL provide search functionality filtering virtual accounts by account number, account name, customer name, or merchant name
3. THE Admin_Panel SHALL provide filter controls for account status (active, inactive, closed) and provider name
4. WHEN an admin clicks on a virtual account row, THE Admin_Panel SHALL navigate to a detail page showing account information, linked customer, linked merchant, and transaction history for that account

### Requirement 7: Transactions Management Page

**User Story:** As an admin, I want comprehensive transaction monitoring with filtering and export capabilities, so that I can track all platform financial activity.

#### Acceptance Criteria

1. THE Admin_Panel SHALL display a paginated table of all transactions with columns: Reference, Merchant, Customer, Amount, Fee, Net Amount, Type (badge), Status (badge), Provider, and Date
2. THE Admin_Panel SHALL provide search functionality filtering transactions by reference, merchant name, or customer name
3. THE Admin_Panel SHALL provide filter controls for transaction status (pending, successful, failed), type (deposit, withdrawal), provider, and date range
4. WHEN an admin clicks on a transaction row, THE Admin_Panel SHALL navigate to a detail page showing full transaction information including provider reference, payer details, narration, and timeline
5. THE Admin_Panel SHALL display transaction summary statistics at the top of the page showing total volume, total count, success rate, and total fees for the current filter

### Requirement 8: Withdrawals Management Page

**User Story:** As an admin, I want to review, approve, and reject merchant withdrawal requests, so that I can control fund disbursements.

#### Acceptance Criteria

1. THE Admin_Panel SHALL display a paginated table of all withdrawals with columns: Reference, Merchant, Amount, Fee, Bank Name, Account Number, Status (badge), and Request Date
2. THE Admin_Panel SHALL provide filter controls for withdrawal status (pending, processing, successful, failed, rejected) and date range
3. WHEN a withdrawal has status "pending", THE Admin_Panel SHALL display Approve and Reject action buttons
4. WHEN an admin clicks Approve, THE Admin_Panel SHALL process the withdrawal through the WithdrawalService and update the status
5. WHEN an admin clicks Reject, THE Admin_Panel SHALL require a rejection reason and update the withdrawal status to "rejected" with the reason stored
6. THE Admin_Panel SHALL display withdrawal summary statistics showing total pending amount, total approved today, and total rejected today

### Requirement 9: Providers Management Page

**User Story:** As an admin, I want to manage payment provider configurations and monitor their health, so that I can ensure reliable payment processing.

#### Acceptance Criteria

1. THE Admin_Panel SHALL display a list of all configured payment providers with columns: Provider Name, Status (Operational/Degraded/Down badge), Uptime Percentage, Average Response Time, Total Transactions, and Last Health Check timestamp
2. THE Admin_Panel SHALL allow admins to add new provider configurations with fields: name, code, base URL, API key, secret key, webhook secret, and active status
3. THE Admin_Panel SHALL allow admins to edit existing provider configurations and toggle their active status
4. THE Admin_Panel SHALL store provider configurations in a "providers" database table with columns: id, name, code, base_url, api_key, secret_key, webhook_secret, is_active, status, uptime_percentage, avg_response_time, last_health_check, created_at, updated_at
5. WHEN a provider's status changes, THE Admin_Panel SHALL log the event in the audit log

### Requirement 10: Webhooks Management Page

**User Story:** As an admin, I want to monitor all webhook deliveries across merchants, so that I can troubleshoot delivery failures and ensure reliable event notifications.

#### Acceptance Criteria

1. THE Admin_Panel SHALL display a paginated table of all webhook delivery logs with columns: Event, Merchant, URL, Status (badge), Response Code, Attempts, and Timestamp
2. THE Admin_Panel SHALL provide filter controls for webhook status (pending, delivered, failed), event type, and merchant
3. WHEN an admin clicks on a webhook log entry, THE Admin_Panel SHALL display the full payload sent, response received, delivery attempts timeline, and next retry time if applicable
4. THE Admin_Panel SHALL provide a "Retry" button for failed webhook deliveries to manually trigger redelivery
5. THE Admin_Panel SHALL display webhook delivery statistics showing total sent, success rate, and average delivery time

### Requirement 11: Disputes & Chargebacks Page

**User Story:** As an admin, I want to manage transaction disputes and chargebacks, so that I can resolve customer complaints and track financial reversals.

#### Acceptance Criteria

1. THE Admin_Panel SHALL store disputes in a "disputes" database table with columns: id, transaction_id, merchant_id, type (dispute/chargeback), reason, description, amount, status (open/under_review/resolved/closed), resolution, resolved_by, resolved_at, evidence_path, created_at, updated_at
2. THE Admin_Panel SHALL display a paginated table of all disputes with columns: ID, Transaction Reference, Merchant, Type (badge), Amount, Status (badge), Reason, and Filed Date
3. THE Admin_Panel SHALL provide filter controls for dispute type (dispute/chargeback), status (open, under_review, resolved, closed), and date range
4. WHEN an admin opens a dispute, THE Admin_Panel SHALL display full details including the original transaction, merchant information, reason, description, evidence files, and resolution history
5. THE Admin_Panel SHALL allow admins to update dispute status, add resolution notes, and close disputes
6. THE Admin_Panel SHALL allow admins to create new disputes manually by selecting a transaction and providing reason and description

### Requirement 12: Fees & Charges Configuration Page

**User Story:** As an admin, I want to configure transaction fees and charges, so that I can control platform revenue and offer competitive pricing.

#### Acceptance Criteria

1. THE Admin_Panel SHALL display a table of all fee configurations with columns: Name, Type (flat/percentage/tiered), Value, Min Amount, Max Amount, Status (active/inactive badge), and Actions
2. THE Admin_Panel SHALL allow admins to create new fee configurations with fields: name, type (flat/percentage), value, minimum amount threshold, maximum amount cap, and active status
3. THE Admin_Panel SHALL allow admins to edit existing fee configurations and toggle their active status
4. THE Admin_Panel SHALL allow admins to delete fee configurations with a confirmation dialog
5. IF a fee configuration value is set to a negative number, THEN THE Admin_Panel SHALL reject the input and display a validation error message

### Requirement 13: System Settings Page

**User Story:** As an admin, I want to configure all platform-wide settings from a single page, so that I can manage branding, notifications, and operational parameters.

#### Acceptance Criteria

1. THE Admin_Panel SHALL display system settings organized into tabs/sections: General (site name, logo, contact email, support phone), Notifications (email templates toggle, SMS notifications toggle), Security (session timeout, max login attempts, IP whitelist), and Maintenance (maintenance mode toggle, maintenance message)
2. THE Admin_Panel SHALL allow admins to upload a new site logo with image preview before saving
3. THE Admin_Panel SHALL allow admins to toggle maintenance mode which displays a maintenance page to non-admin users
4. WHEN settings are saved, THE Admin_Panel SHALL store values in the system_settings table and display a success confirmation
5. THE Admin_Panel SHALL validate all setting inputs before saving and display appropriate error messages for invalid values

### Requirement 14: API Logs Page

**User Story:** As an admin, I want to view all API request logs, so that I can monitor API usage, debug issues, and detect abuse.

#### Acceptance Criteria

1. THE Admin_Panel SHALL display a paginated table of all API logs with columns: Method (badge), Endpoint, Merchant, Response Code (color-coded badge), Response Time, IP Address, and Timestamp
2. THE Admin_Panel SHALL provide search functionality filtering logs by endpoint, merchant name, or IP address
3. THE Admin_Panel SHALL provide filter controls for HTTP method (GET, POST, PUT, DELETE), response code range (2xx, 4xx, 5xx), and date range
4. WHEN an admin clicks on a log entry, THE Admin_Panel SHALL display the full request headers, request body, response body, and timing details
5. THE Admin_Panel SHALL display API usage statistics showing total requests, average response time, error rate, and top endpoints

### Requirement 15: Audit Logs Page

**User Story:** As an admin, I want to view all administrative actions taken on the platform, so that I can maintain accountability and investigate incidents.

#### Acceptance Criteria

1. THE Admin_Panel SHALL display a paginated table of all audit logs with columns: Action, Entity Type, Entity ID, User, IP Address, and Timestamp
2. THE Admin_Panel SHALL provide search functionality filtering logs by action type, entity type, or user name
3. THE Admin_Panel SHALL provide filter controls for action type and date range
4. WHEN an admin clicks on an audit log entry, THE Admin_Panel SHALL display the full old values and new values as formatted JSON with highlighted differences

### Requirement 16: System Logs Page

**User Story:** As an admin, I want to view application system logs, so that I can monitor errors, warnings, and debug application issues.

#### Acceptance Criteria

1. THE Admin_Panel SHALL store system logs in a "system_logs" database table with columns: id, level (error/warning/info/debug), message, context (JSON), source, stack_trace, created_at
2. THE Admin_Panel SHALL display a paginated table of system logs with columns: Level (color-coded badge), Message (truncated), Source, and Timestamp
3. THE Admin_Panel SHALL provide filter controls for log level (error, warning, info, debug) and date range
4. WHEN an admin clicks on a system log entry, THE Admin_Panel SHALL display the full message, context data, and stack trace if available
5. THE Admin_Panel SHALL display log statistics showing error count (last 24h), warning count (last 24h), and most frequent error messages

### Requirement 17: Reports & Analytics Page

**User Story:** As an admin, I want to generate and view platform reports, so that I can analyze business performance and make data-driven decisions.

#### Acceptance Criteria

1. THE Admin_Panel SHALL display a reports page with predefined report types: Transaction Summary, Merchant Performance, Revenue Report, Provider Performance, and Withdrawal Summary
2. THE Admin_Panel SHALL allow admins to select a date range and report type, then generate the report with relevant charts and data tables
3. THE Admin_Panel SHALL display key analytics metrics: daily/weekly/monthly transaction volume trends, merchant growth rate, revenue breakdown by fee type, and provider success rates
4. THE Admin_Panel SHALL provide an export button to download report data as CSV format
5. THE Admin_Panel SHALL display comparison metrics showing percentage change from the previous period for key indicators

### Requirement 18: Notification System

**User Story:** As an admin, I want to receive real-time notifications for important platform events, so that I can respond quickly to issues requiring attention.

#### Acceptance Criteria

1. THE Admin_Panel SHALL store notifications in an "admin_notifications" database table with columns: id, admin_id, title, message, type (info/warning/error/success), is_read, link, created_at, updated_at
2. THE Top_Bar SHALL display a notification bell icon with a badge showing the count of unread notifications
3. WHEN the notification bell is clicked, THE Admin_Panel SHALL display a dropdown showing the 10 most recent notifications with title, message preview, type icon, and timestamp
4. THE Admin_Panel SHALL generate notifications for: new merchant registration, KYC submission, withdrawal request, failed transactions exceeding threshold, provider downtime, and system errors
5. WHEN a notification is clicked, THE Admin_Panel SHALL mark it as read and navigate to the relevant page via the stored link

### Requirement 19: Search Functionality

**User Story:** As an admin, I want a global search feature, so that I can quickly find merchants, transactions, and other records across the platform.

#### Acceptance Criteria

1. THE Top_Bar SHALL display a search input with placeholder text "Search merchants, transactions, reference..." and a keyboard shortcut indicator (⌘K)
2. WHEN the admin types in the search bar, THE Admin_Panel SHALL search across merchants (by name, email), transactions (by reference), and withdrawals (by reference) and display results in a dropdown grouped by entity type
3. WHEN a search result is clicked, THE Admin_Panel SHALL navigate to the detail page of the selected entity
4. WHEN the keyboard shortcut ⌘K (or Ctrl+K on Windows) is pressed, THE Admin_Panel SHALL focus the search input

### Requirement 20: Dark/Light Mode Toggle

**User Story:** As an admin, I want to switch between dark and light themes, so that I can use the interface comfortably in different lighting conditions.

#### Acceptance Criteria

1. THE Top_Bar SHALL display a theme toggle button (sun/moon icon) that switches between light and dark mode
2. WHEN dark mode is activated, THE Admin_Panel SHALL apply dark background colors to the main content area, cards, tables, and text elements while maintaining readability and contrast
3. THE Admin_Panel SHALL persist the selected theme preference in localStorage and apply it on subsequent page loads
4. THE Sidebar SHALL maintain its dark theme regardless of the selected mode for the main content area
