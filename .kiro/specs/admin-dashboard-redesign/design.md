# Design Document: Admin Dashboard Redesign

## Overview

This design covers the complete rebuild of the admin panel for the PayBridge payment gateway platform. The implementation uses Laravel Blade templates with Tailwind CSS (CDN) and Alpine.js for interactivity. New database tables are introduced for providers, disputes, system logs, and admin notifications. The architecture follows the existing project patterns with controllers in `app/Http/Controllers/Admin/`, models in `app/Models/`, and views in `resources/views/admin/`.

## Architecture

### Technology Stack
- **Backend**: Laravel PHP (existing)
- **Frontend**: Blade templates + Tailwind CSS (CDN) + Alpine.js
- **Charts**: Chart.js via CDN
- **Icons**: Font Awesome 6.5 (existing CDN)
- **Interactivity**: Alpine.js for dropdowns, modals, toggles, search

### File Structure

```
app/
├── Http/Controllers/Admin/
│   ├── DashboardController.php (rewrite)
│   ├── MerchantController.php (new)
│   ├── KycController.php (new)
│   ├── CustomerController.php (new)
│   ├── VirtualAccountController.php (new)
│   ├── TransactionController.php (new)
│   ├── WithdrawalController.php (new)
│   ├── ProviderController.php (new)
│   ├── WebhookController.php (new)
│   ├── DisputeController.php (new)
│   ├── FeeController.php (new)
│   ├── SettingsController.php (rewrite)
│   ├── ApiLogController.php (new)
│   ├── AuditLogController.php (new)
│   ├── SystemLogController.php (new)
│   ├── ReportController.php (new)
│   ├── NotificationController.php (new)
│   ├── SearchController.php (new)
│   └── AuthController.php (existing)
├── Models/
│   ├── Provider.php (new)
│   ├── Dispute.php (new)
│   ├── SystemLog.php (new)
│   └── AdminNotification.php (new)
resources/views/
├── layouts/
│   └── admin.blade.php (rewrite)
├── admin/
│   ├── dashboard.blade.php (rewrite)
│   ├── merchants/
│   │   ├── index.blade.php
│   │   └── show.blade.php
│   ├── kyc/
│   │   ├── index.blade.php
│   │   └── show.blade.php
│   ├── customers/
│   │   ├── index.blade.php
│   │   └── show.blade.php
│   ├── virtual-accounts/
│   │   ├── index.blade.php
│   │   └── show.blade.php
│   ├── transactions/
│   │   ├── index.blade.php
│   │   └── show.blade.php
│   ├── withdrawals/
│   │   └── index.blade.php
│   ├── providers/
│   │   ├── index.blade.php
│   │   └── form.blade.php
│   ├── webhooks/
│   │   ├── index.blade.php
│   │   └── show.blade.php
│   ├── disputes/
│   │   ├── index.blade.php
│   │   ├── show.blade.php
│   │   └── create.blade.php
│   ├── fees/
│   │   └── index.blade.php
│   ├── settings.blade.php (rewrite)
│   ├── api-logs/
│   │   ├── index.blade.php
│   │   └── show.blade.php
│   ├── audit-logs/
│   │   ├── index.blade.php
│   │   └── show.blade.php
│   ├── system-logs/
│   │   ├── index.blade.php
│   │   └── show.blade.php
│   ├── reports/
│   │   └── index.blade.php
│   └── partials/
│       ├── sidebar.blade.php
│       ├── topbar.blade.php
│       ├── stats-card.blade.php
│       ├── status-badge.blade.php
│       └── notification-dropdown.blade.php
database/migrations/
├── 2025_01_01_000001_create_providers_table.php
├── 2025_01_01_000002_create_disputes_table.php
├── 2025_01_01_000003_create_system_logs_table.php
└── 2025_01_01_000004_create_admin_notifications_table.php
```

## Data Models

### New Tables

#### providers
| Column | Type | Description |
|--------|------|-------------|
| id | bigint (PK) | Auto-increment |
| name | varchar(100) | Display name |
| code | varchar(50) | Unique identifier code |
| base_url | varchar(255) | API base URL |
| api_key | text | Encrypted API key |
| secret_key | text | Encrypted secret key |
| webhook_secret | text (nullable) | Webhook verification secret |
| is_active | boolean | Whether provider is enabled |
| status | enum(operational, degraded, down) | Current health status |
| uptime_percentage | decimal(5,2) | Calculated uptime % |
| avg_response_time | integer (nullable) | Average response time in ms |
| last_health_check | timestamp (nullable) | Last health check time |
| created_at | timestamp | |
| updated_at | timestamp | |

#### disputes
| Column | Type | Description |
|--------|------|-------------|
| id | bigint (PK) | Auto-increment |
| transaction_id | bigint (FK) | Related transaction |
| merchant_id | bigint (FK) | Related merchant |
| type | enum(dispute, chargeback) | Dispute type |
| reason | varchar(255) | Reason category |
| description | text (nullable) | Detailed description |
| amount | decimal(14,2) | Disputed amount |
| status | enum(open, under_review, resolved, closed) | Current status |
| resolution | text (nullable) | Resolution notes |
| resolved_by | bigint (nullable, FK) | Admin who resolved |
| resolved_at | timestamp (nullable) | Resolution timestamp |
| evidence_path | varchar(255) (nullable) | Path to evidence file |
| created_at | timestamp | |
| updated_at | timestamp | |

#### system_logs
| Column | Type | Description |
|--------|------|-------------|
| id | bigint (PK) | Auto-increment |
| level | enum(error, warning, info, debug) | Log level |
| message | text | Log message |
| context | json (nullable) | Additional context data |
| source | varchar(255) (nullable) | Source class/file |
| stack_trace | text (nullable) | Stack trace for errors |
| created_at | timestamp | |

#### admin_notifications
| Column | Type | Description |
|--------|------|-------------|
| id | bigint (PK) | Auto-increment |
| admin_id | bigint (FK) | Target admin |
| title | varchar(255) | Notification title |
| message | text | Notification body |
| type | enum(info, warning, error, success) | Notification type |
| is_read | boolean | Read status |
| link | varchar(255) (nullable) | Navigation URL |
| created_at | timestamp | |
| updated_at | timestamp | |

## Components and Interfaces

### Layout (admin.blade.php)

The layout uses a flex container with:
- Fixed sidebar (w-64, bg-gray-900) with overflow-y-auto for scrolling
- Main content area (flex-1, ml-64 on desktop) with sticky top bar
- Alpine.js `x-data` on body for managing sidebar state, dark mode, and search

### Sidebar Component

- Dark background (bg-gray-900/slate-900)
- Logo section at top
- Three grouped sections with uppercase labels (text-xs, text-gray-400)
- Active item: bg-gray-700/bg-indigo-600 with white text
- Inactive items: text-gray-300 with hover:bg-gray-800
- Admin profile at bottom with green dot for online status

### Top Bar Component

- Sticky (sticky top-0 z-30), white background (dark:bg-gray-800)
- Left: hamburger (lg:hidden), page title
- Center: search input with ⌘K badge
- Right: theme toggle, notification bell, date range picker

### Stats Cards

- Grid layout (grid-cols-2 md:grid-cols-3 lg:grid-cols-6)
- Each card: white bg, rounded-xl, p-4, shadow-sm
- Icon with colored background circle
- Value in large bold text, label in small gray text
- Optional trend indicator (green up / red down arrow with %)

### Status Badges

Reusable component with color mapping:
- successful/active/operational: green (bg-green-100 text-green-800)
- pending/submitted: amber (bg-amber-100 text-amber-800)
- failed/rejected/down: red (bg-red-100 text-red-800)
- processing/under_review: blue (bg-blue-100 text-blue-800)
- inactive/closed: gray (bg-gray-100 text-gray-800)

### Charts

Using Chart.js CDN:
- Overview chart: Line/area chart with dual Y-axis (volume + count)
- Withdrawals donut: Doughnut chart with legend
- Report charts: Bar and line charts for analytics

## Routing Design

All admin routes under `prefix('admin')->name('admin.')` with `middleware('admin')`:

```
GET  /admin/dashboard                    → DashboardController@index
GET  /admin/merchants                    → MerchantController@index
GET  /admin/merchants/{merchant}         → MerchantController@show
PUT  /admin/merchants/{merchant}/status  → MerchantController@updateStatus
GET  /admin/kyc                          → KycController@index
GET  /admin/kyc/{merchant}               → KycController@show
POST /admin/kyc/{merchant}/approve       → KycController@approve
POST /admin/kyc/{merchant}/reject        → KycController@reject
GET  /admin/customers                    → CustomerController@index
GET  /admin/customers/{customer}         → CustomerController@show
GET  /admin/virtual-accounts             → VirtualAccountController@index
GET  /admin/virtual-accounts/{account}   → VirtualAccountController@show
GET  /admin/transactions                 → TransactionController@index
GET  /admin/transactions/{transaction}   → TransactionController@show
GET  /admin/withdrawals                  → WithdrawalController@index
POST /admin/withdrawals/{withdrawal}/approve → WithdrawalController@approve
POST /admin/withdrawals/{withdrawal}/reject  → WithdrawalController@reject
GET  /admin/providers                    → ProviderController@index
GET  /admin/providers/create             → ProviderController@create
POST /admin/providers                    → ProviderController@store
GET  /admin/providers/{provider}/edit    → ProviderController@edit
PUT  /admin/providers/{provider}         → ProviderController@update
DELETE /admin/providers/{provider}       → ProviderController@destroy
GET  /admin/webhooks                     → WebhookController@index
GET  /admin/webhooks/{webhookLog}        → WebhookController@show
POST /admin/webhooks/{webhookLog}/retry  → WebhookController@retry
GET  /admin/disputes                     → DisputeController@index
GET  /admin/disputes/create              → DisputeController@create
POST /admin/disputes                     → DisputeController@store
GET  /admin/disputes/{dispute}           → DisputeController@show
PUT  /admin/disputes/{dispute}           → DisputeController@update
GET  /admin/fees                         → FeeController@index
POST /admin/fees                         → FeeController@store
PUT  /admin/fees/{fee}                   → FeeController@update
DELETE /admin/fees/{fee}                 → FeeController@destroy
GET  /admin/settings                     → SettingsController@index
PUT  /admin/settings                     → SettingsController@update
GET  /admin/api-logs                     → ApiLogController@index
GET  /admin/api-logs/{apiLog}            → ApiLogController@show
GET  /admin/audit-logs                   → AuditLogController@index
GET  /admin/audit-logs/{auditLog}        → AuditLogController@show
GET  /admin/system-logs                  → SystemLogController@index
GET  /admin/system-logs/{systemLog}      → SystemLogController@show
GET  /admin/reports                      → ReportController@index
GET  /admin/reports/export               → ReportController@export
GET  /admin/notifications                → NotificationController@index
POST /admin/notifications/{id}/read      → NotificationController@markAsRead
POST /admin/notifications/read-all       → NotificationController@markAllAsRead
GET  /admin/search                       → SearchController@search
```

## Correctness Properties

*A property is a characteristic or behavior that should hold true across all valid executions of a system—essentially, a formal statement about what the system should do. Properties serve as the bridge between human-readable specifications and machine-verifiable correctness guarantees.*

### Property 1: Search returns only matching results

*For any* search term and any searchable entity (merchants, customers, virtual accounts, transactions, API logs, audit logs, withdrawals), all returned results SHALL contain the search term in at least one of the entity's searchable fields (name, email, phone, reference, endpoint, etc.).

**Validates: Requirements 3.2, 5.2, 6.2, 7.2, 14.2, 15.2, 19.2**

### Property 2: Filters return only matching results

*For any* combination of filter values applied to a listing page (status, type, provider, date range, log level, HTTP method), all returned results SHALL satisfy every active filter condition simultaneously.

**Validates: Requirements 3.3, 6.3, 7.3, 8.2, 10.2, 11.3, 14.3, 15.3, 16.3**

### Property 3: Fee validation rejects negative values

*For any* negative numeric value submitted as a fee configuration amount, the system SHALL reject the input and return a validation error, leaving the fee configuration unchanged.

**Validates: Requirements 12.5**

### Property 4: Period comparison percentage change calculation

*For any* pair of current period value and previous period value (both non-negative, previous period > 0), the displayed percentage change SHALL equal ((current - previous) / previous) × 100, rounded to the configured precision.

**Validates: Requirements 17.5**

## Error Handling

### Validation Errors
- All form submissions validate input server-side using Laravel Form Requests
- Validation errors are displayed inline next to the relevant field using Blade `@error` directives
- Fee configuration rejects negative values with a clear error message
- KYC rejection requires a non-empty reason field
- Withdrawal rejection requires a non-empty reason field
- Provider configuration validates required fields (name, code, base_url, api_key, secret_key)

### Authentication & Authorization Errors
- All admin routes are protected by the `admin` middleware
- Unauthenticated requests redirect to the admin login page
- Session timeout redirects to login with a "session expired" flash message

### Database & Query Errors
- Failed database operations display a generic error message to the admin and log the full exception
- Pagination handles out-of-range page numbers gracefully by redirecting to the last valid page
- Search queries are sanitized to prevent SQL injection (using Eloquent query builder)

### External Service Errors
- Provider health checks handle timeout and connection errors gracefully
- Webhook retry failures are logged and the admin is notified
- CSV export handles memory limits by using streaming responses

### Not Found Errors
- Invalid entity IDs return a 404 page with a "back to list" link
- Deleted or non-existent resources show appropriate messages

### Concurrent Modification
- Withdrawal approval checks current status before processing to prevent double-approval
- Dispute status updates use optimistic locking to prevent conflicting changes

## Testing Strategy

### Unit Tests
- **Controllers**: Test each controller action returns correct view/data, handles invalid input, and enforces authorization
- **Models**: Test relationships, scopes, accessors, and mutators for new models (Provider, Dispute, SystemLog, AdminNotification)
- **Services**: Test NotificationService generates correct notifications for each event type
- **Validation**: Test form request validation rules reject invalid input and accept valid input
- **Fee Calculation**: Test fee validation rejects negative values and accepts valid configurations

### Feature/Integration Tests
- **CRUD Operations**: Test full create/read/update/delete flows for providers, disputes, fees, and settings
- **KYC Workflow**: Test approval updates merchant status, rejection stores reason
- **Withdrawal Workflow**: Test approval processes withdrawal, rejection requires reason
- **Search**: Test global search returns results from multiple entity types grouped correctly
- **Filters**: Test filter combinations return correctly filtered results
- **Export**: Test CSV export generates valid file with correct data
- **Notifications**: Test event-driven notification creation and mark-as-read functionality

### Property-Based Tests
- **Search correctness**: For any random search term, verify all results contain the term in a searchable field (100+ iterations)
  - Tag: **Feature: admin-dashboard-redesign, Property 1: Search returns only matching results**
- **Filter correctness**: For any random filter combination, verify all results satisfy all active filters (100+ iterations)
  - Tag: **Feature: admin-dashboard-redesign, Property 2: Filters return only matching results**
- **Fee validation**: For any random negative number, verify rejection (100+ iterations)
  - Tag: **Feature: admin-dashboard-redesign, Property 3: Fee validation rejects negative values**
- **Percentage change**: For any random pair of period values, verify correct calculation (100+ iterations)
  - Tag: **Feature: admin-dashboard-redesign, Property 4: Period comparison percentage change calculation**

### Browser/E2E Tests
- Test sidebar navigation highlights active page
- Test dark/light mode toggle persists preference
- Test mobile responsive sidebar collapse/expand
- Test date range picker updates dashboard metrics
- Test keyboard shortcut (⌘K) focuses search input

### Testing Tools
- **PHPUnit**: Unit and feature tests (existing in project)
- **Property-based testing**: Use `phpunit-quickcheck` or equivalent PHP PBT library for property tests with minimum 100 iterations per property
- **Laravel Dusk** (optional): Browser tests for interactive features

## Key Implementation Details

### Dashboard Data Aggregation

The DashboardController will accept `start_date` and `end_date` query parameters (defaulting to current week). All stats, charts, and tables will be filtered by this range. Chart data will be grouped by day for ranges ≤ 30 days, by week for ranges ≤ 90 days, and by month for longer ranges.

### Search Implementation

The SearchController will perform parallel queries across merchants, transactions, and withdrawals tables, limiting to 5 results per entity type. Results are returned as JSON for the Alpine.js dropdown. The search is triggered on keyup with a 300ms debounce.

### Notification Generation

Notifications are created via a `NotificationService` class that is called from existing event handlers and controller actions. Events that trigger notifications:
- Merchant registration → info notification
- KYC submission → info notification
- Withdrawal request → warning notification
- Failed transaction threshold (>5 in 1 hour) → error notification
- Provider status change → error/success notification

### Dark Mode

Implemented via Tailwind's `dark:` variant classes. Alpine.js manages the `dark` class on the `<html>` element. Preference stored in `localStorage('admin_theme')`. The sidebar always uses dark styling regardless of mode.

### Date Range Picker

Implemented with a native HTML date input pair styled with Tailwind, wrapped in an Alpine.js component. Default range is current week (Monday to Sunday).

### Export Functionality

Reports export uses Laravel's streaming response to generate CSV files on-the-fly without memory issues for large datasets.
