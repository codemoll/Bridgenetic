# Design Document: Merchant Onboarding & KYC

## Overview

This design enhances the existing merchant registration and KYC verification system for a Nigerian payment gateway. The current system has a minimal registration flow (business_name, business_email, password) and a basic `merchant_kyc` table with limited fields. This design expands both to support comprehensive Nigerian regulatory requirements including BVN/NIN verification, CAC documentation, and settlement bank account collection.

**Key Design Decisions:**
1. **Expand merchants table** with new columns for business metadata rather than creating a separate table — keeps queries simple and avoids unnecessary joins for frequently accessed data.
2. **Rebuild merchant_kyc table** via a new migration that adds columns for all document paths, encrypted identity numbers, and bank details — the existing table structure is too limited.
3. **Use Laravel's `encrypt()`/`decrypt()`** for BVN/NIN at-rest encryption — leverages the APP_KEY already configured, no additional key management needed.
4. **Store files in `storage/app/kyc/{merchant_id}/`** — non-public, organized per merchant, served via a controller route when admin needs to view them.
5. **CDN-only frontend** — Tailwind CSS via CDN, Alpine.js for interactivity, no build step.
6. **Conditional KYC forms** — the submission form adapts based on `business_type` (individual vs registered_business) set during registration.

## Architecture

```mermaid
flowchart TD
    subgraph Registration
        A[Register Page] -->|POST /register| B[AuthController@register]
        B --> C[Create Merchant<br/>status=inactive, kyc_status=pending]
        C --> D[Redirect to Dashboard]
    end

    subgraph KYC Submission
        D --> E[Dashboard shows KYC Banner]
        E -->|Click Submit KYC| F[KycController@create]
        F --> G[KYC Form<br/>Conditional on business_type]
        G -->|POST /merchant/kyc| H[KycController@store]
        H --> I[Validate & Upload Files]
        I --> J[Encrypt BVN/NIN]
        J --> K[Save MerchantKyc Record]
        K --> L[Update kyc_status=submitted]
    end

    subgraph Admin Review
        M[Admin KYC Review Page] --> N[List submitted merchants]
        N -->|View Detail| O[Show documents & data]
        O -->|Approve| P[DashboardController@approveKyc]
        O -->|Reject| Q[DashboardController@rejectKyc]
        P --> R[kyc_status=approved, status=active]
        Q --> S[kyc_status=rejected, store reason]
    end

    subgraph Account Gating
        T[Merchant attempts action] --> U{status == active?}
        U -->|Yes| V[Allow action]
        U -->|No| W[Block & show message]
    end
```

## Components and Interfaces

### 1. Enhanced Registration (AuthController)

**File:** `app/Http/Controllers/Merchant/AuthController.php`

The existing `register()` method is expanded to validate and persist additional fields:
- `business_type` (enum: individual, registered_business)
- `business_category` (string)
- `business_address`, `city`, `state`, `country` (strings)
- `phone` (required, was nullable)

The registration view is rebuilt as a multi-section form with Alpine.js for conditional display of business_type-specific hints.

### 2. KYC Submission Controller

**New File:** `app/Http/Controllers/Merchant/KycController.php`

| Method | Route | Purpose |
|--------|-------|---------|
| `create()` | GET `/merchant/kyc` | Show KYC submission form |
| `store()` | POST `/merchant/kyc` | Validate, upload files, encrypt sensitive data, save |
| `show()` | GET `/merchant/kyc/status` | Show current KYC status (optional) |

**Validation Rules (Individual):**
- `bvn`: required, digits:11
- `nin`: required, digits:11
- `government_id`: required, file, mimes:jpeg,png,pdf, max:5120
- `proof_of_address`: required, file, mimes:jpeg,png,pdf, max:5120
- `passport_photo`: required, file, mimes:jpeg,png,pdf, max:5120
- `bank_name`: required, string
- `bank_account_number`: required, digits:10
- `bank_account_name`: required, string

**Validation Rules (Registered Business):**
- `cac_registration_number`: required, string, alpha_num
- `cac_certificate`: required, file, mimes:jpeg,png,pdf, max:5120
- `business_tin`: required, string, alpha_num
- `director_id`: required, file, mimes:jpeg,png,pdf, max:5120
- `business_address_proof`: required, file, mimes:jpeg,png,pdf, max:5120
- `utility_bill`: required, file, mimes:jpeg,png,pdf, max:5120
- `bank_name`: required, string
- `bank_account_number`: required, digits:10
- `bank_account_name`: required, string

### 3. File Upload Strategy

Files are stored using Laravel's Storage facade:
```
storage/app/kyc/{merchant_id}/{document_type}_{timestamp}.{ext}
```

- **Disk:** `local` (not `public`) — files are never directly web-accessible
- **Admin viewing:** A secure route serves files via `Storage::download()` or inline response with proper headers
- **Naming:** `{document_type}_{unix_timestamp}.{extension}` prevents collisions

### 4. Admin KYC Review (Enhanced DashboardController)

The existing `approveKyc()` and `rejectKyc()` methods are enhanced:
- `approveKyc()` now also sets `reviewed_at` timestamp on the KYC record
- `rejectKyc()` already stores rejection reason and reviewed_at — verified working

**New admin routes/views:**
- `GET /admin/kyc-review` — dedicated paginated list of submitted KYC applications
- `GET /admin/kyc-review/{merchant}` — detailed view with inline document rendering
- `GET /admin/kyc-document/{merchant}/{field}` — secure file serving route

### 5. KYC Dashboard Banner Component

**New File:** `resources/views/components/kyc-banner.blade.php`

A Blade component included at the top of the merchant dashboard that conditionally renders based on `kyc_status`:
- **pending:** Yellow/amber banner with "Submit your KYC documents" CTA
- **submitted:** Blue/info banner with "Under review" message
- **rejected:** Red banner showing rejection reason + "Resubmit" link
- **approved:** No banner rendered

### 6. Account Activation Gating

Middleware-level checks are not needed since the existing routes already exist. Instead:
- The `ApiKeyController@generate` method checks `$merchant->isActive()` before generating keys
- The `DashboardController@storeWithdrawal` method checks `$merchant->isActive()` before processing
- The KYC banner provides clear guidance on what's blocking the merchant

### 7. Encryption Strategy for BVN/NIN

Laravel's `encrypt()` helper uses AES-256-CBC with the application's `APP_KEY`. The MerchantKyc model uses attribute accessors:

```php
// In MerchantKyc model
protected function bvn(): Attribute
{
    return Attribute::make(
        get: fn ($value) => $value ? decrypt($value) : null,
        set: fn ($value) => $value ? encrypt($value) : null,
    );
}
```

This ensures BVN/NIN are encrypted at rest and transparently decrypted when accessed in code.

## Data Models

### Merchants Table (New Columns via Migration)

| Column | Type | Constraints |
|--------|------|-------------|
| business_type | enum('individual','registered_business') | nullable (for existing merchants) |
| business_category | string(255) | nullable |
| business_address | string(255) | nullable |
| city | string(100) | nullable |
| state | string(100) | nullable |
| country | string(100) | default 'Nigeria' |

### Merchant KYC Table (Expanded via Migration)

| Column | Type | Purpose |
|--------|------|---------|
| id | bigint PK | Auto-increment |
| merchant_id | FK → merchants | Owner |
| bvn | text (encrypted) | Bank Verification Number |
| nin | text (encrypted) | National ID Number |
| government_id_path | string | File path for govt ID |
| proof_of_address_path | string | File path for address proof |
| passport_photo_path | string | File path for passport photo |
| cac_registration_number | string | CAC reg number |
| cac_certificate_path | string | File path for CAC cert |
| business_tin | string | Tax ID Number |
| director_id_path | string | File path for director's ID |
| business_address_proof_path | string | File path for business address proof |
| utility_bill_path | string | File path for utility bill |
| bank_name | string | Settlement bank name |
| bank_account_number | string | 10-digit account number |
| bank_account_name | string | Account holder name |
| rejection_reason | text | Admin rejection reason |
| submitted_at | timestamp | When KYC was submitted |
| reviewed_at | timestamp | When admin reviewed |
| created_at | timestamp | Record creation |
| updated_at | timestamp | Last update |

### Entity Relationship

```mermaid
erDiagram
    MERCHANT ||--o| MERCHANT_KYC : "has one"
    MERCHANT {
        bigint id PK
        string business_name
        string business_email UK
        string phone
        string password
        enum business_type
        string business_category
        string business_address
        string city
        string state
        string country
        enum status
        enum kyc_status
        decimal available_balance
        decimal pending_balance
        decimal withdrawn_balance
    }
    MERCHANT_KYC {
        bigint id PK
        bigint merchant_id FK
        text bvn_encrypted
        text nin_encrypted
        string government_id_path
        string proof_of_address_path
        string passport_photo_path
        string cac_registration_number
        string cac_certificate_path
        string business_tin
        string director_id_path
        string business_address_proof_path
        string utility_bill_path
        string bank_name
        string bank_account_number
        string bank_account_name
        text rejection_reason
        timestamp submitted_at
        timestamp reviewed_at
    }
```



## Correctness Properties

*A property is a characteristic or behavior that should hold true across all valid executions of a system — essentially, a formal statement about what the system should do. Properties serve as the bridge between human-readable specifications and machine-verifiable correctness guarantees.*

### Property 1: Registration data round-trip

*For any* valid set of merchant registration fields (business_name, business_email, phone, business_type, business_category, business_address, city, state, country, password), after successful registration, reading the merchant record back from the database should return all the same field values (except password, which should verify via Hash::check).

**Validates: Requirements 1.1, 9.1**

### Property 2: Conditional registration validation by business_type

*For any* valid registration payload, if business_type is "individual" then the registration SHALL succeed without CAC-related fields present, and if business_type is "registered_business" then the registration SHALL succeed without individual-specific identity fields present. Conversely, an invalid business_type value SHALL always be rejected.

**Validates: Requirements 1.2, 1.3**

### Property 3: Initial status invariant

*For any* successfully created merchant (regardless of business_type or other field values), the resulting merchant record SHALL have status="inactive" and kyc_status="pending".

**Validates: Requirements 1.4, 5.1**

### Property 4: Duplicate email rejection

*For any* merchant that already exists in the system, attempting to register a new merchant with the same business_email SHALL be rejected with a validation error.

**Validates: Requirements 1.5**

### Property 5: Password complexity enforcement

*For any* string that does not satisfy all of: minimum 8 characters, at least one uppercase letter, at least one lowercase letter, and at least one number — registration SHALL be rejected.

**Validates: Requirements 1.6**

### Property 6: BVN/NIN numeric digit validation

*For any* string, the BVN and NIN validation SHALL accept it if and only if it consists of exactly 11 numeric digits. All other strings (wrong length, non-numeric characters, empty) SHALL be rejected.

**Validates: Requirements 2.2, 2.3**

### Property 7: File upload validation

*For any* uploaded file, the system SHALL accept it if and only if its MIME type is one of (image/jpeg, image/png, application/pdf) AND its size is ≤ 5MB. Files violating either condition SHALL be rejected with an appropriate error message.

**Validates: Requirements 2.4, 2.7, 3.4, 3.7**

### Property 8: Bank account number validation

*For any* string, the bank account number validation SHALL accept it if and only if it consists of exactly 10 numeric digits. All other strings SHALL be rejected.

**Validates: Requirements 4.2**

### Property 9: KYC submission status transition

*For any* merchant with kyc_status in ("pending", "rejected"), when all required KYC documents and bank details are submitted successfully, the kyc_status SHALL transition to "submitted" AND the submitted_at timestamp SHALL be set to approximately the current time.

**Validates: Requirements 2.5, 3.5, 5.2, 5.5, 5.6**

### Property 10: KYC approval activates merchant

*For any* merchant with kyc_status="submitted" and status="inactive", when an admin approves the KYC, the kyc_status SHALL become "approved", the status SHALL become "active", and the reviewed_at timestamp SHALL be set.

**Validates: Requirements 5.3, 5.7, 7.1**

### Property 11: KYC rejection requires reason and records timestamp

*For any* merchant with kyc_status="submitted", rejection SHALL fail if the reason is empty, and SHALL succeed if a non-empty reason is provided — setting kyc_status="rejected", storing the rejection_reason, and recording reviewed_at.

**Validates: Requirements 5.4, 6.4**

### Property 12: Inactive merchant feature gating

*For any* merchant with status="inactive", attempts to generate API keys or initiate withdrawals SHALL be blocked. For any merchant with status="active", these operations SHALL be permitted (assuming other preconditions are met).

**Validates: Requirements 7.2, 7.3, 7.4**

### Property 13: BVN/NIN encryption round-trip

*For any* 11-digit numeric string stored as BVN or NIN, the raw database column value SHALL differ from the plaintext (proving encryption), and decrypting the stored value SHALL return the original plaintext string.

**Validates: Requirements 9.3**

### Property 14: Admin KYC list filtering

*For any* set of merchants with various kyc_statuses, the admin KYC review list filtered by a specific status SHALL return only merchants matching that status, and the default view (status="submitted") SHALL be ordered by submitted_at ascending.

**Validates: Requirements 6.1, 6.6**

## Error Handling

### Registration Errors

| Error Condition | Response | User Feedback |
|----------------|----------|---------------|
| Duplicate email | 422 Validation Error | "This email is already registered" |
| Invalid password | 422 Validation Error | Specific rule violations listed |
| Missing required fields | 422 Validation Error | Per-field error messages |
| Invalid business_type | 422 Validation Error | "Business type must be individual or registered_business" |

### KYC Submission Errors

| Error Condition | Response | User Feedback |
|----------------|----------|---------------|
| Invalid BVN format | 422 Validation Error | "BVN must be exactly 11 digits" |
| Invalid NIN format | 422 Validation Error | "NIN must be exactly 11 digits" |
| File too large | 422 Validation Error | "File must not exceed 5MB" |
| Invalid file type | 422 Validation Error | "File must be JPEG, PNG, or PDF" |
| Invalid account number | 422 Validation Error | "Account number must be exactly 10 digits" |
| Missing required documents | 422 Validation Error | Per-field error messages |
| File upload failure (disk) | 500 Server Error | "Unable to upload file. Please try again." |
| Encryption failure | 500 Server Error | Logged, generic error shown to user |

### Admin Review Errors

| Error Condition | Response | User Feedback |
|----------------|----------|---------------|
| Reject without reason | 422 Validation Error | "Rejection reason is required" |
| Approve non-submitted merchant | 400 Bad Request | "Merchant KYC is not in submitted state" |
| File not found for viewing | 404 Not Found | "Document not found" |

### General Error Strategy

- All validation errors use Laravel's built-in validation with `$errors` bag displayed in Blade templates
- File system errors are caught, logged, and a user-friendly message is shown
- Encryption/decryption errors are caught and logged — admin is notified if decryption fails when viewing
- All 500 errors are logged with full context for debugging

## Testing Strategy

### Unit Tests (Example-Based)

Unit tests cover specific scenarios, UI rendering verification, and integration points:

1. **Registration form rendering** — verify correct fields display for the registration page
2. **KYC form conditional rendering** — verify individual vs registered_business forms show correct fields
3. **KYC banner rendering** — verify correct banner for each kyc_status state (pending, submitted, rejected, approved)
4. **Admin KYC detail view** — verify all documents and data are displayed
5. **Post-registration redirect** — verify merchant is authenticated and redirected to dashboard
6. **Audit log creation** — verify approve/reject actions create audit entries

### Property-Based Tests

Property-based tests validate universal correctness properties using [Pest PHP](https://pestphp.com/) with a custom property testing helper (since PHP lacks a mature PBT library, we use data providers with randomized inputs via Faker):

**Configuration:**
- Minimum 100 iterations per property test
- Each test tagged with: `Feature: merchant-onboarding-kyc, Property {N}: {description}`
- Use Laravel's `RefreshDatabase` trait for isolation
- Use `Illuminate\Http\UploadedFile::fake()` for file generation

**Properties to implement:**
1. Registration data round-trip (Property 1)
2. Conditional validation by business_type (Property 2)
3. Initial status invariant (Property 3)
4. Duplicate email rejection (Property 4)
5. Password complexity enforcement (Property 5)
6. BVN/NIN digit validation (Property 6)
7. File upload validation (Property 7)
8. Bank account number validation (Property 8)
9. KYC submission status transition (Property 9)
10. KYC approval activates merchant (Property 10)
11. KYC rejection requires reason (Property 11)
12. Inactive merchant feature gating (Property 12)
13. BVN/NIN encryption round-trip (Property 13)
14. Admin KYC list filtering (Property 14)

### Integration Tests

- Full registration → KYC submission → admin approval flow (happy path)
- Full registration → KYC submission → admin rejection → resubmission flow
- File upload and secure retrieval by admin
- Middleware gating for inactive merchants attempting restricted actions

### Test Organization

```
tests/
├── Feature/
│   ├── Registration/
│   │   └── RegistrationTest.php          (Properties 1-5)
│   ├── Kyc/
│   │   ├── KycValidationTest.php         (Properties 6-8)
│   │   ├── KycSubmissionTest.php         (Property 9)
│   │   └── KycEncryptionTest.php         (Property 13)
│   ├── Admin/
│   │   ├── KycApprovalTest.php           (Properties 10-11)
│   │   └── KycListingTest.php            (Property 14)
│   └── Gating/
│       └── MerchantGatingTest.php        (Property 12)
└── Unit/
    └── Kyc/
        └── KycBannerTest.php             (Example-based banner tests)
```
