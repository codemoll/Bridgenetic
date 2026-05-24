# Implementation Plan: Merchant Onboarding & KYC

## Overview

This plan implements a comprehensive merchant onboarding and KYC verification system for a Nigerian payment gateway. It covers database migrations, model updates, controller logic, Blade views, and admin review workflows. All code is PHP/Laravel with Blade templates using Tailwind CSS (CDN) and Alpine.js for interactivity.

## Tasks

- [x] 1. Database migrations and model updates
  - [x] 1.1 Create migration to add columns to merchants table
    - Add columns: `business_type` (enum: individual, registered_business, nullable), `business_category` (string, nullable), `business_address` (string, nullable), `city` (string, nullable), `state` (string, nullable), `country` (string, nullable, default 'Nigeria')
    - Ensure existing merchants are unaffected (all new columns nullable)
    - _Requirements: 9.1_

  - [x] 1.2 Create migration to expand merchant_kyc table
    - Add columns: `bvn` (text, nullable), `nin` (text, nullable), `government_id_path` (string, nullable), `proof_of_address_path` (string, nullable), `passport_photo_path` (string, nullable), `cac_registration_number` (string, nullable), `cac_certificate_path` (string, nullable), `business_tin` (string, nullable), `director_id_path` (string, nullable), `business_address_proof_path` (string, nullable), `utility_bill_path` (string, nullable), `bank_name` (string, nullable), `bank_account_number` (string, nullable), `bank_account_name` (string, nullable)
    - Keep existing columns (merchant_id, business_type, registration_number, document_type, document_path, address, city, state, rejection_reason, submitted_at, reviewed_at)
    - _Requirements: 9.2, 9.3, 9.4_

  - [x] 1.3 Update Merchant model
    - Add new fields to `$fillable`: business_type, business_category, business_address, city, state, country
    - Add cast for `business_type` if needed
    - _Requirements: 9.1, 1.1_

  - [x] 1.4 Update MerchantKyc model
    - Add all new fields to `$fillable`: bvn, nin, government_id_path, proof_of_address_path, passport_photo_path, cac_registration_number, cac_certificate_path, business_tin, director_id_path, business_address_proof_path, utility_bill_path, bank_name, bank_account_number, bank_account_name
    - Add encrypted attribute accessors for `bvn` and `nin` using `Illuminate\Database\Eloquent\Casts\Attribute` with encrypt/decrypt
    - _Requirements: 9.2, 9.3_

- [x] 2. Enhanced merchant registration
  - [x] 2.1 Update AuthController register method
    - Expand validation to include: business_type (required, in:individual,registered_business), business_category (required, string), business_address (required, string), city (required, string), state (required, string), country (required, string), phone (required, string)
    - Create merchant with status=inactive, kyc_status=pending
    - Authenticate and redirect to merchant dashboard after registration
    - _Requirements: 1.1, 1.2, 1.3, 1.4, 1.5, 1.6, 1.7_

  - [x] 2.2 Rebuild the register Blade view
    - Create a multi-section registration form at `resources/views/auth/register.blade.php`
    - Include fields: business_name, business_email, phone, password, password_confirmation, business_type (radio/select), business_category, business_address, city, state, country
    - Use Alpine.js for conditional display of business_type-specific hints
    - Display validation errors per field using `$errors` bag
    - Use Tailwind CSS via CDN for styling
    - _Requirements: 1.1, 1.2, 1.3_

- [x] 3. Checkpoint - Ensure migrations run and registration works
  - Ensure all tests pass, ask the user if questions arise.

- [x] 4. KYC submission system
  - [x] 4.1 Create KycController with create and store methods
    - Create `app/Http/Controllers/Merchant/KycController.php`
    - `create()`: Load merchant with KYC relation, determine business_type, return appropriate view
    - `store()`: Validate based on business_type (individual vs registered_business), upload files to `storage/app/kyc/{merchant_id}/`, encrypt BVN/NIN, create/update MerchantKyc record, set kyc_status=submitted and submitted_at=now()
    - Handle resubmission (merchant with kyc_status=rejected can resubmit)
    - Individual validation: bvn (digits:11), nin (digits:11), government_id (file, mimes:jpeg,png,pdf, max:5120), proof_of_address (file), passport_photo (file), bank_name, bank_account_number (digits:10), bank_account_name
    - Registered business validation: cac_registration_number (alpha_num), cac_certificate (file), business_tin (alpha_num), director_id (file), business_address_proof (file), utility_bill (file), bank_name, bank_account_number (digits:10), bank_account_name
    - _Requirements: 2.1–2.7, 3.1–3.7, 4.1–4.4, 5.2, 5.5, 5.6_

  - [x] 4.2 Create KYC submission Blade view
    - Create `resources/views/merchant/kyc/create.blade.php`
    - Use Alpine.js to conditionally show individual fields (BVN, NIN, govt ID, proof of address, passport photo) or registered business fields (CAC number, CAC cert, TIN, director ID, business address proof, utility bill) based on merchant's business_type
    - Always show settlement bank account fields (bank_name, bank_account_number, bank_account_name)
    - Show file format/size hints (JPEG, PNG, PDF, max 5MB)
    - Display validation errors per field
    - If kyc_status is "rejected", show the rejection reason at the top
    - _Requirements: 2.1, 3.1, 4.1_

  - [x] 4.3 Add KYC routes to merchant route group
    - Add `GET /merchant/kyc` → `KycController@create` named `merchant.kyc.create`
    - Add `POST /merchant/kyc` → `KycController@store` named `merchant.kyc.store`
    - Place inside the existing `auth:merchant` middleware group
    - _Requirements: 2.1, 3.1_

- [x] 5. KYC dashboard banner and account gating
  - [x] 5.1 Create KYC banner Blade component
    - Create `resources/views/components/kyc-banner.blade.php`
    - Render conditionally based on merchant's kyc_status:
      - pending: amber/yellow banner with "Submit your KYC documents" and link to merchant.kyc.create
      - submitted: blue/info banner with "Your documents are under review"
      - rejected: red banner showing rejection_reason and "Resubmit" link
      - approved: render nothing
    - _Requirements: 8.1, 8.2, 8.3, 8.4, 8.5_

  - [x] 5.2 Update merchant dashboard view to include KYC banner
    - Include the `<x-kyc-banner>` component at the top of the merchant dashboard view
    - Pass the authenticated merchant's kyc_status and rejection_reason (from kyc relation)
    - _Requirements: 8.1_

  - [x] 5.3 Add account activation gating to ApiKeyController and DashboardController
    - In `ApiKeyController@generate`: check `$merchant->isActive()` before generating, return error if inactive
    - In `DashboardController@storeWithdrawal`: check `$merchant->isActive()` before processing, return error if inactive
    - _Requirements: 7.2, 7.3, 7.4_

- [x] 6. Checkpoint - Ensure KYC submission and banner work end-to-end
  - Ensure all tests pass, ask the user if questions arise.

- [x] 7. Admin KYC review system
  - [x] 7.1 Enhance approveKyc and rejectKyc methods in Admin DashboardController
    - `approveKyc()`: Also set `reviewed_at` on the merchant's KYC record when approving
    - `rejectKyc()`: Verify it already stores rejection_reason and reviewed_at (confirmed working), ensure kyc_status check (only allow from "submitted" state)
    - _Requirements: 5.3, 5.4, 5.7, 6.3, 6.5, 6.8, 7.1_

  - [x] 7.2 Create admin KYC review page and controller methods
    - Add `kycReview()` method to Admin DashboardController: paginated list of merchants filtered by kyc_status (default: submitted), ordered by submitted_at ascending
    - Add `kycReviewDetail(Merchant $merchant)` method: load merchant with KYC relation, display all submitted data
    - Add `serveKycDocument(Merchant $merchant, string $field)` method: securely serve KYC document files from storage using `Storage::download()` or inline response, validate field name against allowed document fields
    - _Requirements: 6.1, 6.2, 6.6, 6.7_

  - [x] 7.3 Add admin KYC routes
    - Add `GET /admin/kyc-review` → `kycReview` named `admin.kyc-review`
    - Add `GET /admin/kyc-review/{merchant}` → `kycReviewDetail` named `admin.kyc-review.show`
    - Add `GET /admin/kyc-document/{merchant}/{field}` → `serveKycDocument` named `admin.kyc-document`
    - Place inside the existing admin authenticated middleware group
    - _Requirements: 6.1, 6.2_

  - [x] 7.4 Create admin KYC review list Blade view
    - Create `resources/views/admin/kyc-review.blade.php`
    - Display paginated table of merchants with: business_name, business_type, kyc_status, submitted_at
    - Add filter dropdown for kyc_status (pending, submitted, approved, rejected)
    - Link each row to the detail view
    - _Requirements: 6.1, 6.6_

  - [x] 7.5 Create admin KYC review detail Blade view
    - Create `resources/views/admin/kyc-review-detail.blade.php`
    - Display all merchant info and KYC data: identity numbers (BVN/NIN or CAC/TIN), bank details
    - Render image documents inline (via secure route), PDFs as download links
    - Show approve button and reject button (with rejection reason textarea)
    - Display KYC history: current status, submission date, review date, rejection reason if applicable
    - _Requirements: 6.2, 6.3, 6.4, 6.5, 6.7_

  - [x] 7.6 Update admin layout to add KYC Review navigation link
    - Add "KYC Review" link to the admin sidebar/navigation pointing to `admin.kyc-review` route
    - Show pending count badge if there are submitted KYC applications
    - _Requirements: 6.1_

- [x] 8. Final checkpoint - Ensure all features work together
  - Ensure all tests pass, ask the user if questions arise.

- [x] 9. Feature tests
  - [x] 9.1 Write feature tests for registration
    - Test successful registration with all fields for individual merchant
    - Test successful registration with all fields for registered_business merchant
    - Test duplicate email rejection
    - Test password complexity validation
    - Test initial status=inactive and kyc_status=pending after registration
    - _Requirements: 1.1–1.7_

  - [x] 9.2 Write feature tests for KYC submission
    - Test individual merchant KYC submission with valid data
    - Test registered business KYC submission with valid data
    - Test BVN/NIN validation (must be exactly 11 digits)
    - Test bank account number validation (must be exactly 10 digits)
    - Test file upload validation (size and mime type)
    - Test kyc_status transitions to "submitted" after successful submission
    - Test resubmission from "rejected" state
    - Test BVN/NIN encryption at rest
    - _Requirements: 2.1–2.7, 3.1–3.7, 4.1–4.4, 5.2, 5.5, 9.3_

  - [x] 9.3 Write feature tests for admin KYC review
    - Test KYC approval sets kyc_status=approved, status=active, reviewed_at
    - Test KYC rejection requires reason, sets kyc_status=rejected, stores reason
    - Test admin KYC list filtering by status
    - Test secure document serving route
    - Test audit log creation on approve/reject
    - _Requirements: 5.3, 5.4, 5.7, 6.1–6.8, 7.1_

  - [x] 9.4 Write feature tests for account gating
    - Test inactive merchant cannot generate API keys
    - Test inactive merchant cannot initiate withdrawals
    - Test active merchant can access all features
    - _Requirements: 7.2, 7.3, 7.4_

## Notes

- Tasks marked with `*` are optional and can be skipped for faster MVP
- Each task references specific requirements for traceability
- Checkpoints ensure incremental validation
- The admin already has `approveKyc`/`rejectKyc` methods — task 7.1 enhances them (adds reviewed_at on approve, adds state check)
- All file uploads go to `storage/app/kyc/{merchant_id}/` (non-public, served via controller)
- BVN/NIN use Laravel's `encrypt()`/`decrypt()` via model attribute accessors
- Tailwind CSS via CDN and Alpine.js for frontend — no build step required

## Task Dependency Graph

```json
{
  "waves": [
    { "id": 0, "tasks": ["1.1", "1.2"] },
    { "id": 1, "tasks": ["1.3", "1.4"] },
    { "id": 2, "tasks": ["2.1", "2.2"] },
    { "id": 3, "tasks": ["4.1", "4.2", "4.3"] },
    { "id": 4, "tasks": ["5.1", "5.3"] },
    { "id": 5, "tasks": ["5.2", "7.1"] },
    { "id": 6, "tasks": ["7.2", "7.3"] },
    { "id": 7, "tasks": ["7.4", "7.5", "7.6"] },
    { "id": 8, "tasks": ["9.1", "9.2", "9.3", "9.4"] }
  ]
}
```
