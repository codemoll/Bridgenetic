# Implementation Plan: Admin Dashboard Redesign

## Overview

Complete rebuild of the admin panel for the PayBridge payment gateway platform. The implementation uses Laravel Blade templates with Tailwind CSS (CDN), Alpine.js for interactivity, and Chart.js for data visualizations. New database tables are created for providers, disputes, system logs, and admin notifications. All admin controllers, views, and routes are implemented following existing project patterns.

## Tasks

- [x] 1. Database Migrations & Models
  - [x] 1.1 Create migration for `providers` table with columns: id, name, code (unique), base_url, api_key, secret_key, webhook_secret (nullable), is_active (boolean, default true), status (enum: operational/degraded/down, default operational), uptime_percentage (decimal 5,2, default 100), avg_response_time (integer nullable), last_health_check (timestamp nullable), timestamps
    - _Requirements: 9.4_
  - [x] 1.2 Create migration for `disputes` table with columns: id, transaction_id (FK), merchant_id (FK), type (enum: dispute/chargeback), reason, description (text nullable), amount (decimal 14,2), status (enum: open/under_review/resolved/closed, default open), resolution (text nullable), resolved_by (FK admins nullable), resolved_at (timestamp nullable), evidence_path (nullable), timestamps
    - _Requirements: 11.1_
  - [x] 1.3 Create migration for `system_logs` table with columns: id, level (enum: error/warning/info/debug), message (text), context (json nullable), source (nullable), stack_trace (text nullable), created_at (timestamp)
    - _Requirements: 16.1_
  - [x] 1.4 Create migration for `admin_notifications` table with columns: id, admin_id (FK), title, message (text), type (enum: info/warning/error/success), is_read (boolean default false), link (nullable), timestamps
    - _Requirements: 18.1_
  - [x] 1.5 Create Provider model with fillable fields, casts (is_active as boolean, uptime_percentage as decimal, last_health_check as datetime), and relationship to transactions
    - _Requirements: 9.4_
  - [x] 1.6 Create Dispute model with fillable fields, casts (amount as decimal, resolved_at as datetime), and relationships to transaction, merchant, and resolver (admin)
    - _Requirements: 11.1_
  - [x] 1.7 Create SystemLog model with fillable fields, casts (context as array), and no updated_at timestamp
    - _Requirements: 16.1_
  - [x] 1.8 Create AdminNotification model with fillable fields, casts (is_read as boolean), and relationship to admin
    - _Requirements: 18.1_

- [x] 2. Admin Layout Redesign
  - [x] 2.1 Rewrite `resources/views/layouts/admin.blade.php` with: dark sidebar (bg-gray-900, w-64, fixed), main content area (ml-64), Alpine.js x-data for sidebar toggle/dark mode/search state, Chart.js CDN script tag, and responsive mobile drawer
    - _Requirements: 1.1, 1.5, 1.6_
  - [x] 2.2 Create `resources/views/admin/partials/sidebar.blade.php` with three grouped sections (MANAGEMENT, OPERATIONS, MONITORING), active state highlighting using request()->routeIs(), badge counts for pending items, and admin profile section at bottom with online indicator
    - _Requirements: 1.2, 1.3_
  - [x] 2.3 Create `resources/views/admin/partials/topbar.blade.php` with hamburger menu (lg:hidden), page title via @yield, search input with ⌘K shortcut, dark/light mode toggle button, notification bell dropdown, and date range picker inputs
    - _Requirements: 1.4, 19.1, 19.4, 20.1_
  - [x] 2.4 Create `resources/views/admin/partials/stats-card.blade.php` as a reusable Blade component accepting: title, value, icon, color, and optional trend percentage
    - _Requirements: 2.1_
  - [x] 2.5 Create `resources/views/admin/partials/status-badge.blade.php` as a reusable component mapping status strings to appropriate Tailwind color classes
    - _Requirements: 2.3, 3.1_
  - [x] 2.6 Create `resources/views/admin/partials/notification-dropdown.blade.php` with Alpine.js dropdown showing recent notifications, mark-as-read functionality, and link to full notifications page
    - _Requirements: 18.2, 18.3_

- [x] 3. Dashboard Page
  - [x] 3.1 Rewrite `app/Http/Controllers/Admin/DashboardController.php` to handle dashboard index with date range filtering, computing: total volume, total transactions, total merchants, successful deposits (amount + rate), pending withdrawals (amount + count), platform revenue, chart data (daily/weekly grouping), recent transactions (10), top merchants (5 by volume), withdrawal distribution by status, and recent audit log entries (10)
    - _Requirements: 2.1, 2.2, 2.3, 2.4, 2.5, 2.8, 2.10_
  - [x] 3.2 Rewrite `resources/views/admin/dashboard.blade.php` with stats cards row, overview chart (Chart.js line/area), recent transactions table, top merchants list, withdrawals donut chart, system health indicators, provider status list, recent activity timeline, and quick actions buttons
    - _Requirements: 2.1, 2.2, 2.3, 2.4, 2.5, 2.6, 2.7, 2.8, 2.9_
  - [x] 3.3 Implement system health checks in DashboardController: database connectivity (DB::connection()->getPdo()), queue status (checking failed_jobs count), storage availability (Storage::exists test), and provider status from providers table
    - _Requirements: 2.6, 2.7_

- [x] 4. Merchants Management
  - [x] 4.1 Create `app/Http/Controllers/Admin/MerchantController.php` with index (paginated, searchable, filterable by status/kyc_status), show (with loaded relationships and stats), and updateStatus methods
    - _Requirements: 3.1, 3.2, 3.3, 3.4, 3.5, 3.6_
  - [x] 4.2 Create `resources/views/admin/merchants/index.blade.php` with search bar, status filter dropdowns, paginated table (Business Name, Email, Status badge, KYC Status badge, Balance, Transactions Count, Registration Date), and pagination links
    - _Requirements: 3.1, 3.2, 3.3_
  - [x] 4.3 Create `resources/views/admin/merchants/show.blade.php` with merchant profile card, statistics summary (total volume, transaction count, success rate, avg transaction), KYC documents section, transaction history table, withdrawal history table, API keys list, balance breakdown, and status change form with confirmation modal
    - _Requirements: 3.4, 3.5, 3.6_

- [x] 5. KYC Verification
  - [x] 5.1 Create `app/Http/Controllers/Admin/KycController.php` with index (filterable by status tabs: submitted/approved/rejected), show (with document preview URLs), approve, and reject methods
    - _Requirements: 4.1, 4.2, 4.4, 4.5, 4.6_
  - [x] 5.2 Create `resources/views/admin/kyc/index.blade.php` with status tabs, submission list table (Merchant, Submission Date, Documents Count, Status badge), and pagination
    - _Requirements: 4.1, 4.2_
  - [x] 5.3 Create `resources/views/admin/kyc/show.blade.php` with merchant info card, document grid with inline image/PDF preview, approve button, reject button with reason modal, and submission timeline
    - _Requirements: 4.3, 4.4_

- [x] 6. Customers Management
  - [x] 6.1 Create `app/Http/Controllers/Admin/CustomerController.php` with index (paginated, searchable by name/email/phone/merchant) and show (with virtual accounts and transactions) methods
    - _Requirements: 5.1, 5.2, 5.3, 5.4_
  - [x] 6.2 Create `resources/views/admin/customers/index.blade.php` with search bar, paginated table (Name, Email, Phone, Merchant, Virtual Accounts Count, Total Transactions, Registration Date), and pagination
    - _Requirements: 5.1, 5.2_
  - [x] 6.3 Create `resources/views/admin/customers/show.blade.php` with customer profile card, statistics, linked virtual accounts table, and transaction history table
    - _Requirements: 5.3, 5.4_

- [x] 7. Virtual Accounts Management
  - [x] 7.1 Create `app/Http/Controllers/Admin/VirtualAccountController.php` with index (paginated, searchable, filterable by status/provider) and show (with transactions) methods
    - _Requirements: 6.1, 6.2, 6.3, 6.4_
  - [x] 7.2 Create `resources/views/admin/virtual-accounts/index.blade.php` with search bar, filter dropdowns (status, provider), paginated table (Account Number, Account Name, Bank, Customer, Merchant, Provider, Status badge, Created Date), and pagination
    - _Requirements: 6.1, 6.2, 6.3_
  - [x] 7.3 Create `resources/views/admin/virtual-accounts/show.blade.php` with account details card, linked customer info, linked merchant info, and transaction history table
    - _Requirements: 6.4_

- [x] 8. Transactions Management
  - [x] 8.1 Create `app/Http/Controllers/Admin/TransactionController.php` with index (paginated, searchable, filterable by status/type/provider/date range, with summary stats) and show methods
    - _Requirements: 7.1, 7.2, 7.3, 7.4, 7.5_
  - [x] 8.2 Create `resources/views/admin/transactions/index.blade.php` with summary stats row (total volume, count, success rate, total fees), search bar, filter controls, paginated table (Reference, Merchant, Customer, Amount, Fee, Net, Type badge, Status badge, Provider, Date), and pagination
    - _Requirements: 7.1, 7.2, 7.3, 7.5_
  - [x] 8.3 Create `resources/views/admin/transactions/show.blade.php` with transaction details card (all fields), merchant info, customer info, provider details, payer information, and timeline
    - _Requirements: 7.4_

- [x] 9. Withdrawals Management
  - [x] 9.1 Create `app/Http/Controllers/Admin/WithdrawalController.php` with index (paginated, filterable by status/date range, with summary stats), approve, and reject methods using WithdrawalService
    - _Requirements: 8.1, 8.2, 8.3, 8.4, 8.5, 8.6_
  - [x] 9.2 Create `resources/views/admin/withdrawals/index.blade.php` with summary stats (pending amount, approved today, rejected today), filter controls, paginated table (Reference, Merchant, Amount, Fee, Bank, Account Number, Status badge, Date), approve/reject action buttons for pending items, and reject reason modal
    - _Requirements: 8.1, 8.2, 8.3, 8.6_

- [x] 10. Providers Management
  - [x] 10.1 Create `app/Http/Controllers/Admin/ProviderController.php` with index, create, store, edit, update, and destroy methods with validation and audit logging
    - _Requirements: 9.1, 9.2, 9.3, 9.5_
  - [x] 10.2 Create `resources/views/admin/providers/index.blade.php` with provider cards/table (Name, Status badge, Uptime %, Response Time, Total Transactions, Last Check), "Add Provider" button, and edit/delete actions
    - _Requirements: 9.1_
  - [x] 10.3 Create `resources/views/admin/providers/form.blade.php` as a shared create/edit form with fields: name, code, base_url, api_key, secret_key, webhook_secret, is_active toggle, and save/cancel buttons
    - _Requirements: 9.2, 9.3_

- [x] 11. Webhooks Management
  - [x] 11.1 Create `app/Http/Controllers/Admin/WebhookController.php` with index (paginated, filterable by status/event/merchant, with delivery stats), show, and retry methods
    - _Requirements: 10.1, 10.2, 10.3, 10.4, 10.5_
  - [x] 11.2 Create `resources/views/admin/webhooks/index.blade.php` with delivery stats row (total sent, success rate, avg delivery time), filter controls, paginated table (Event, Merchant, URL, Status badge, Response Code, Attempts, Timestamp), and pagination
    - _Requirements: 10.1, 10.2, 10.5_
  - [x] 11.3 Create `resources/views/admin/webhooks/show.blade.php` with webhook details, payload JSON display, response display, delivery attempts timeline, retry button for failed deliveries
    - _Requirements: 10.3, 10.4_

- [x] 12. Disputes & Chargebacks
  - [x] 12.1 Create `app/Http/Controllers/Admin/DisputeController.php` with index (paginated, filterable by type/status/date range), create, store, show, and update methods
    - _Requirements: 11.2, 11.3, 11.4, 11.5, 11.6_
  - [x] 12.2 Create `resources/views/admin/disputes/index.blade.php` with filter controls (type, status, date range), paginated table (ID, Transaction Ref, Merchant, Type badge, Amount, Status badge, Reason, Filed Date), and "Create Dispute" button
    - _Requirements: 11.2, 11.3_
  - [x] 12.3 Create `resources/views/admin/disputes/show.blade.php` with dispute details card, original transaction info, merchant info, evidence display, status update form, resolution notes textarea, and action buttons
    - _Requirements: 11.4, 11.5_
  - [x] 12.4 Create `resources/views/admin/disputes/create.blade.php` with form: transaction reference lookup, type select, reason input, description textarea, amount input, evidence file upload, and submit button
    - _Requirements: 11.6_

- [x] 13. Fees & Charges
  - [x] 13.1 Create `app/Http/Controllers/Admin/FeeController.php` with index, store, update, and destroy methods with validation (value must be >= 0)
    - _Requirements: 12.1, 12.2, 12.3, 12.4, 12.5_
  - [x] 13.2 Create `resources/views/admin/fees/index.blade.php` with fees table (Name, Type badge, Value, Min Amount, Max Amount, Status badge, Actions), inline create/edit form using Alpine.js modal, delete confirmation modal, and toggle active status button
    - _Requirements: 12.1, 12.2, 12.3, 12.4_

- [x] 14. System Settings
  - [x] 14.1 Rewrite `app/Http/Controllers/Admin/SettingsController.php` to handle grouped settings: General (site_name, logo, contact_email, support_phone), Notifications (email_notifications, sms_notifications), Security (session_timeout, max_login_attempts, ip_whitelist), Maintenance (maintenance_mode, maintenance_message)
    - _Requirements: 13.1, 13.2, 13.3, 13.4, 13.5_
  - [x] 14.2 Rewrite `resources/views/admin/settings.blade.php` with tabbed interface (General, Notifications, Security, Maintenance), logo upload with preview, toggle switches for boolean settings, text inputs for string settings, and save button per section
    - _Requirements: 13.1, 13.2, 13.3_

- [x] 15. API Logs
  - [x] 15.1 Create `app/Http/Controllers/Admin/ApiLogController.php` with index (paginated, searchable by endpoint/merchant/IP, filterable by method/response code/date range, with usage stats) and show methods
    - _Requirements: 14.1, 14.2, 14.3, 14.4, 14.5_
  - [x] 15.2 Create `resources/views/admin/api-logs/index.blade.php` with usage stats row (total requests, avg response time, error rate, top endpoints), search bar, filter controls, paginated table (Method badge, Endpoint, Merchant, Response Code badge, Response Time, IP, Timestamp), and pagination
    - _Requirements: 14.1, 14.2, 14.3, 14.5_
  - [x] 15.3 Create `resources/views/admin/api-logs/show.blade.php` with request details (method, endpoint, IP, timestamp), request headers (formatted JSON), request body (formatted JSON), response body (formatted JSON), and response timing
    - _Requirements: 14.4_

- [x] 16. Audit Logs
  - [x] 16.1 Create `app/Http/Controllers/Admin/AuditLogController.php` with index (paginated, searchable by action/entity/user, filterable by action type/date range) and show methods
    - _Requirements: 15.1, 15.2, 15.3, 15.4_
  - [x] 16.2 Create `resources/views/admin/audit-logs/index.blade.php` with search bar, filter controls, paginated table (Action, Entity Type, Entity ID, User, IP Address, Timestamp), and pagination
    - _Requirements: 15.1, 15.2, 15.3_
  - [x] 16.3 Create `resources/views/admin/audit-logs/show.blade.php` with audit details, old values (formatted JSON with syntax highlighting), new values (formatted JSON), and diff view highlighting changes
    - _Requirements: 15.4_

- [x] 17. System Logs
  - [x] 17.1 Create `app/Http/Controllers/Admin/SystemLogController.php` with index (paginated, filterable by level/date range, with log stats: error count 24h, warning count 24h) and show methods
    - _Requirements: 16.2, 16.3, 16.4, 16.5_
  - [x] 17.2 Create `resources/views/admin/system-logs/index.blade.php` with log stats row (errors 24h, warnings 24h, most frequent errors), filter controls (level, date range), paginated table (Level badge, Message truncated, Source, Timestamp), and pagination
    - _Requirements: 16.2, 16.3, 16.5_
  - [x] 17.3 Create `resources/views/admin/system-logs/show.blade.php` with log details: level badge, full message, context data (formatted JSON), stack trace (monospace pre block), and timestamp
    - _Requirements: 16.4_

- [x] 18. Reports & Analytics
  - [x] 18.1 Create `app/Http/Controllers/Admin/ReportController.php` with index (generating report data based on type and date range parameters) and export (CSV streaming download) methods
    - _Requirements: 17.1, 17.2, 17.3, 17.4, 17.5_
  - [x] 18.2 Create `resources/views/admin/reports/index.blade.php` with report type selector (Transaction Summary, Merchant Performance, Revenue Report, Provider Performance, Withdrawal Summary), date range picker, generate button, charts section (Chart.js bar/line), data table section, comparison metrics with period-over-period change, and export CSV button
    - _Requirements: 17.1, 17.2, 17.3, 17.4, 17.5_

- [x] 19. Notifications & Search
  - [x] 19.1 Create `app/Http/Controllers/Admin/NotificationController.php` with index (paginated list), markAsRead, and markAllAsRead methods
    - _Requirements: 18.2, 18.3, 18.5_
  - [x] 19.2 Create `app/Http/Controllers/Admin/SearchController.php` with search method that queries merchants (by name/email), transactions (by reference), and withdrawals (by reference), returning JSON results grouped by type (max 5 per type)
    - _Requirements: 19.1, 19.2, 19.3_
  - [x] 19.3 Create `app/Services/NotificationService.php` with methods to create notifications for: merchant registration, KYC submission, withdrawal request, failed transaction threshold, and provider status change
    - _Requirements: 18.4_

- [x] 20. Routes & Dark Mode
  - [x] 20.1 Update `routes/web.php` to replace existing admin routes with the new controller-based routes for all pages (merchants, kyc, customers, virtual-accounts, transactions, withdrawals, providers, webhooks, disputes, fees, settings, api-logs, audit-logs, system-logs, reports, notifications, search)
    - _Requirements: 1.1, 1.2_
  - [x] 20.2 Implement dark mode in the admin layout using Alpine.js to toggle `dark` class on `<html>` element, persist preference in localStorage, and apply `dark:` Tailwind variants to all admin views (cards: dark:bg-gray-800, text: dark:text-gray-200, borders: dark:border-gray-700)
    - _Requirements: 20.1, 20.2, 20.3_
  - [x] 20.3 Add Tailwind darkMode configuration via CDN config script and ensure all view templates include appropriate dark: variant classes for backgrounds, text, borders, and form inputs
    - _Requirements: 20.2, 20.4_

- [x] 21. Checkpoint - Ensure all tests pass
  - Ensure all tests pass, ask the user if questions arise.

- [x] 22. Property-Based Tests
  - [x] 22.1 Write property test for search correctness
    - **Property 1: Search returns only matching results**
    - **Validates: Requirements 3.2, 5.2, 6.2, 7.2, 14.2, 15.2, 19.2**
  - [x] 22.2 Write property test for filter correctness
    - **Property 2: Filters return only matching results**
    - **Validates: Requirements 3.3, 6.3, 7.3, 8.2, 10.2, 11.3, 14.3, 15.3, 16.3**
  - [x] 22.3 Write property test for fee validation
    - **Property 3: Fee validation rejects negative values**
    - **Validates: Requirements 12.5**
  - [x] 22.4 Write property test for percentage change calculation
    - **Property 4: Period comparison percentage change calculation**
    - **Validates: Requirements 17.5**

- [x] 23. Final Checkpoint - Ensure all tests pass
  - Ensure all tests pass, ask the user if questions arise.

## Notes

- Tasks marked with `*` are optional and can be skipped for faster MVP
- Each task references specific requirements for traceability
- Checkpoints ensure incremental validation
- Property tests validate universal correctness properties from the design document
- The implementation uses Laravel Blade + Tailwind CSS (CDN) + Alpine.js + Chart.js
- All controllers follow existing project patterns in `app/Http/Controllers/Admin/`
- New database tables (providers, disputes, system_logs, admin_notifications) must be migrated before dependent controllers are built
- Routes must be registered before views can be tested in browser

## Task Dependency Graph

```json
{
  "waves": [
    { "id": 0, "tasks": ["1.1", "1.2", "1.3", "1.4"] },
    { "id": 1, "tasks": ["1.5", "1.6", "1.7", "1.8", "2.1"] },
    { "id": 2, "tasks": ["2.2", "2.3", "2.4", "2.5", "2.6"] },
    { "id": 3, "tasks": ["3.1", "4.1", "5.1", "6.1", "7.1", "8.1", "9.1"] },
    { "id": 4, "tasks": ["3.2", "3.3", "4.2", "5.2", "6.2", "7.2", "8.2", "9.2"] },
    { "id": 5, "tasks": ["4.3", "5.3", "6.3", "7.3", "8.3"] },
    { "id": 6, "tasks": ["10.1", "11.1", "12.1", "13.1", "14.1", "15.1", "16.1", "17.1"] },
    { "id": 7, "tasks": ["10.2", "10.3", "11.2", "11.3", "12.2", "12.3", "12.4", "13.2", "14.2"] },
    { "id": 8, "tasks": ["15.2", "15.3", "16.2", "16.3", "17.2", "17.3", "18.1"] },
    { "id": 9, "tasks": ["18.2", "19.1", "19.2", "19.3"] },
    { "id": 10, "tasks": ["20.1", "20.2"] },
    { "id": 11, "tasks": ["20.3"] },
    { "id": 12, "tasks": ["22.1", "22.2", "22.3", "22.4"] }
  ]
}
```
