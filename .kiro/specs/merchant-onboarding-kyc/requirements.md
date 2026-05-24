# Requirements Document

## Introduction

This document specifies the requirements for a complete merchant business onboarding and KYC (Know Your Customer) verification system for a Nigerian payment gateway platform. The system enhances the existing merchant registration flow to collect comprehensive business information, enables KYC document submission tailored to Nigerian regulatory requirements (BVN, NIN, CAC, TIN), provides an admin review workflow, and enforces account activation gating based on KYC approval status.

## Glossary

- **Registration_System**: The component responsible for collecting and persisting merchant business information during account creation
- **KYC_Submission_System**: The component responsible for collecting, validating, and storing KYC documents and identity information from merchants
- **KYC_Review_System**: The admin-facing component responsible for displaying, reviewing, approving, or rejecting merchant KYC submissions
- **Account_Activation_System**: The component responsible for transitioning merchant accounts from inactive to active upon KYC approval
- **KYC_Dashboard_Banner**: The merchant-facing UI component that displays KYC completion guidance when KYC is not yet approved
- **Merchant**: A business entity registered on the platform to accept payments
- **BVN**: Bank Verification Number — an 11-digit unique identifier issued by the Central Bank of Nigeria to bank account holders
- **NIN**: National Identification Number — an 11-digit unique identifier issued by the National Identity Management Commission of Nigeria
- **CAC**: Corporate Affairs Commission — the Nigerian government body responsible for registering companies; issues registration certificates
- **TIN**: Tax Identification Number — a unique number assigned to businesses for tax purposes in Nigeria
- **Individual_Merchant**: A merchant operating as a sole proprietor without formal business registration
- **Registered_Business_Merchant**: A merchant operating as a formally registered company with CAC documentation
- **Settlement_Account**: The bank account details provided by a merchant for receiving payment settlements

## Requirements

### Requirement 1: Enhanced Merchant Registration

**User Story:** As a prospective merchant, I want to provide comprehensive business information during registration, so that the platform has the details needed to verify my identity and business.

#### Acceptance Criteria

1. WHEN a merchant submits the registration form, THE Registration_System SHALL validate and persist the following fields: business name, business email, phone number, business type (individual or registered_business), business category, business address, city, state, country, and password.
2. WHEN a merchant submits the registration form with business_type set to "individual", THE Registration_System SHALL accept the registration without requiring CAC-related fields.
3. WHEN a merchant submits the registration form with business_type set to "registered_business", THE Registration_System SHALL accept the registration without requiring individual-specific identity fields.
4. WHEN a merchant completes registration successfully, THE Registration_System SHALL create the merchant account with status set to "inactive" and kyc_status set to "pending".
5. WHEN a merchant submits a registration form with a business_email that already exists in the system, THE Registration_System SHALL reject the submission and display a validation error indicating the email is already registered.
6. WHEN a merchant submits a registration form with a password that does not meet complexity requirements (minimum 8 characters, mixed case, at least one number), THE Registration_System SHALL reject the submission and display specific validation errors.
7. WHEN a merchant completes registration successfully, THE Registration_System SHALL authenticate the merchant and redirect to the merchant dashboard.

### Requirement 2: KYC Document Submission for Individual Merchants

**User Story:** As an individual merchant, I want to submit my identity documents and bank details, so that the platform can verify my identity and enable my account.

#### Acceptance Criteria

1. WHEN an Individual_Merchant accesses the KYC submission page, THE KYC_Submission_System SHALL display a form requesting: BVN (11 digits), NIN (11 digits), government-issued ID upload, proof of address upload, and passport photo upload.
2. WHEN an Individual_Merchant submits KYC documents, THE KYC_Submission_System SHALL validate that BVN contains exactly 11 numeric digits.
3. WHEN an Individual_Merchant submits KYC documents, THE KYC_Submission_System SHALL validate that NIN contains exactly 11 numeric digits.
4. WHEN an Individual_Merchant uploads a document file, THE KYC_Submission_System SHALL accept files in JPEG, PNG, and PDF formats with a maximum size of 5MB per file.
5. WHEN an Individual_Merchant submits all required KYC documents and bank details successfully, THE KYC_Submission_System SHALL update the merchant kyc_status from "pending" to "submitted".
6. WHEN an Individual_Merchant submits KYC documents with missing required fields, THE KYC_Submission_System SHALL reject the submission and display validation errors for each missing field.
7. IF an Individual_Merchant uploads a file that exceeds 5MB or is not in an accepted format, THEN THE KYC_Submission_System SHALL reject the file and display an error specifying the size limit and accepted formats.

### Requirement 3: KYC Document Submission for Registered Business Merchants

**User Story:** As a registered business merchant, I want to submit my company documents and bank details, so that the platform can verify my business and enable my account.

#### Acceptance Criteria

1. WHEN a Registered_Business_Merchant accesses the KYC submission page, THE KYC_Submission_System SHALL display a form requesting: CAC registration number, CAC certificate upload, business TIN, director's government-issued ID upload, proof of business address upload, and utility bill upload.
2. WHEN a Registered_Business_Merchant submits KYC documents, THE KYC_Submission_System SHALL validate that the CAC registration number is a non-empty alphanumeric string.
3. WHEN a Registered_Business_Merchant submits KYC documents, THE KYC_Submission_System SHALL validate that the business TIN is a non-empty alphanumeric string.
4. WHEN a Registered_Business_Merchant uploads a document file, THE KYC_Submission_System SHALL accept files in JPEG, PNG, and PDF formats with a maximum size of 5MB per file.
5. WHEN a Registered_Business_Merchant submits all required KYC documents and bank details successfully, THE KYC_Submission_System SHALL update the merchant kyc_status from "pending" to "submitted".
6. WHEN a Registered_Business_Merchant submits KYC documents with missing required fields, THE KYC_Submission_System SHALL reject the submission and display validation errors for each missing field.
7. IF a Registered_Business_Merchant uploads a file that exceeds 5MB or is not in an accepted format, THEN THE KYC_Submission_System SHALL reject the file and display an error specifying the size limit and accepted formats.

### Requirement 4: Settlement Bank Account Collection

**User Story:** As a merchant, I want to provide my bank account details during KYC submission, so that the platform can settle payments to my account.

#### Acceptance Criteria

1. WHEN a merchant accesses the KYC submission page, THE KYC_Submission_System SHALL display fields for settlement bank account details: bank name, account number, and account name.
2. WHEN a merchant submits bank account details, THE KYC_Submission_System SHALL validate that the account number contains exactly 10 numeric digits (Nigerian bank account standard).
3. WHEN a merchant submits bank account details, THE KYC_Submission_System SHALL validate that bank name and account name are non-empty strings.
4. THE KYC_Submission_System SHALL store settlement bank account details as part of the merchant KYC record.

### Requirement 5: KYC Status Flow Management

**User Story:** As a platform operator, I want the KYC status to follow a defined lifecycle, so that merchant verification progresses through clear stages.

#### Acceptance Criteria

1. WHEN a merchant registers, THE KYC_Submission_System SHALL set the initial kyc_status to "pending".
2. WHEN a merchant submits all required KYC documents, THE KYC_Submission_System SHALL transition kyc_status from "pending" to "submitted".
3. WHEN an admin approves a KYC submission, THE KYC_Review_System SHALL transition kyc_status from "submitted" to "approved".
4. WHEN an admin rejects a KYC submission, THE KYC_Review_System SHALL transition kyc_status from "submitted" to "rejected" and store the rejection reason.
5. WHEN a merchant with kyc_status "rejected" resubmits KYC documents, THE KYC_Submission_System SHALL transition kyc_status from "rejected" to "submitted".
6. THE KYC_Submission_System SHALL record a submitted_at timestamp when kyc_status transitions to "submitted".
7. THE KYC_Review_System SHALL record a reviewed_at timestamp when kyc_status transitions to "approved" or "rejected".

### Requirement 6: Admin KYC Review Interface

**User Story:** As an admin, I want a dedicated KYC review page, so that I can efficiently review, approve, or reject merchant KYC submissions.

#### Acceptance Criteria

1. WHEN an admin navigates to the KYC review page, THE KYC_Review_System SHALL display a paginated list of all merchants with kyc_status "submitted", ordered by submission date (oldest first).
2. WHEN an admin selects a merchant from the KYC review list, THE KYC_Review_System SHALL display all submitted documents (images rendered inline, PDFs as downloadable links), identity numbers, and bank account details for that merchant.
3. WHEN an admin clicks the approve button for a KYC submission, THE KYC_Review_System SHALL update the merchant kyc_status to "approved" and record the reviewed_at timestamp.
4. WHEN an admin clicks the reject button for a KYC submission, THE KYC_Review_System SHALL require a rejection reason text input before processing the rejection.
5. WHEN an admin submits a rejection with a reason, THE KYC_Review_System SHALL update the merchant kyc_status to "rejected", store the rejection reason, and record the reviewed_at timestamp.
6. WHEN an admin views the KYC review page, THE KYC_Review_System SHALL allow filtering by kyc_status (pending, submitted, approved, rejected).
7. WHEN an admin views a merchant detail page, THE KYC_Review_System SHALL display the complete KYC history including current status, submission date, review date, and rejection reason if applicable.
8. THE KYC_Review_System SHALL log all approve and reject actions in the audit log with the admin identity and timestamp.

### Requirement 7: Account Activation on KYC Approval

**User Story:** As a merchant, I want my account to be activated automatically when my KYC is approved, so that I can start using platform features like API key generation and withdrawals.

#### Acceptance Criteria

1. WHEN an admin approves a merchant KYC submission, THE Account_Activation_System SHALL update the merchant status from "inactive" to "active".
2. WHILE a merchant status is "inactive", THE Account_Activation_System SHALL prevent the merchant from generating API keys.
3. WHILE a merchant status is "inactive", THE Account_Activation_System SHALL prevent the merchant from initiating withdrawals.
4. WHILE a merchant status is "active", THE Account_Activation_System SHALL allow the merchant to access all platform features including API key generation and withdrawals.

### Requirement 8: KYC Dashboard Banner and Guidance

**User Story:** As a merchant with incomplete KYC, I want to see clear guidance on my dashboard, so that I know what steps to take to activate my account.

#### Acceptance Criteria

1. WHILE a merchant kyc_status is "pending", THE KYC_Dashboard_Banner SHALL display a prominent banner instructing the merchant to submit KYC documents, with a direct link to the KYC submission page.
2. WHILE a merchant kyc_status is "submitted", THE KYC_Dashboard_Banner SHALL display a banner informing the merchant that KYC documents are under review.
3. WHILE a merchant kyc_status is "rejected", THE KYC_Dashboard_Banner SHALL display a banner showing the rejection reason and a link to resubmit KYC documents.
4. WHILE a merchant kyc_status is "approved", THE KYC_Dashboard_Banner SHALL not display any KYC-related banner.
5. WHEN a merchant with kyc_status "pending" or "rejected" clicks the KYC submission link in the banner, THE KYC_Dashboard_Banner SHALL navigate the merchant to the KYC submission page.

### Requirement 9: Database Schema Enhancement

**User Story:** As a developer, I want the database schema to support all KYC data fields for Nigerian merchants, so that the system can store and retrieve complete verification information.

#### Acceptance Criteria

1. THE Registration_System SHALL store the following additional merchant fields in the merchants table: business_type, business_category, business_address, city, state, and country.
2. THE KYC_Submission_System SHALL store the following fields in the merchant_kyc table: bvn (encrypted), nin (encrypted), government_id_path, proof_of_address_path, passport_photo_path, cac_registration_number, cac_certificate_path, business_tin, director_id_path, business_address_proof_path, utility_bill_path, bank_name, bank_account_number, and bank_account_name.
3. THE KYC_Submission_System SHALL encrypt sensitive identity numbers (BVN, NIN) at rest in the database.
4. THE KYC_Submission_System SHALL store uploaded document files in a secure, non-publicly-accessible storage location with unique file names.
