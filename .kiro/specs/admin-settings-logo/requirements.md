# Requirements Document

## Introduction

This feature adds a centralized Admin Settings page for managing website-wide configuration (site logo, site name, contact details) and replaces the hardcoded SVG bolt icon across all layouts (homepage navbar, merchant sidebar, admin sidebar) with a dynamic logo image loaded from the database. A default fallback to `public/logowhite.png` is used when no custom logo has been uploaded.

## Glossary

- **Admin_Settings_Page**: The page at `/admin/settings` where administrators manage website configuration values.
- **System_Setting**: The `SystemSetting` Eloquent model that stores key-value configuration pairs in the `system_settings` database table.
- **Site_Logo**: The image file used as the brand logo across all application layouts, stored as a file path in the `system_settings` table under the key `site_logo`.
- **Default_Logo**: The static fallback logo file located at `public/logowhite.png`, used when no custom logo has been uploaded.
- **Homepage_Navbar**: The navigation bar partial at `resources/views/partials/navbar.blade.php` displayed on public-facing pages.
- **Merchant_Sidebar**: The sidebar navigation in the merchant dashboard layout at `resources/views/layouts/merchant.blade.php`.
- **Admin_Sidebar**: The sidebar navigation in the admin dashboard layout at `resources/views/layouts/admin.blade.php`.
- **Settings_Controller**: The controller at `App\Http\Controllers\Admin\SettingsController` responsible for handling admin settings CRUD operations.
- **Logo_Upload**: The process of uploading a new logo image file via the Admin_Settings_Page and storing it in the `public/logos` directory.

## Requirements

### Requirement 1: Display Dynamic Logo in Homepage Navbar

**User Story:** As a site visitor, I want to see the brand logo in the homepage navigation bar, so that the site has a professional and recognizable identity.

#### Acceptance Criteria

1. WHEN the Homepage_Navbar renders, THE Homepage_Navbar SHALL display the Site_Logo as an `<img>` element instead of the hardcoded SVG bolt icon.
2. WHEN a custom Site_Logo value exists in the System_Setting table, THE Homepage_Navbar SHALL use the custom logo file path as the image source.
3. IF no custom Site_Logo value exists in the System_Setting table, THEN THE Homepage_Navbar SHALL display the Default_Logo located at `/logowhite.png`.
4. THE Homepage_Navbar SHALL render the logo image with a maximum height of 32 pixels and automatic width to preserve aspect ratio.

### Requirement 2: Display Dynamic Logo in Merchant Sidebar

**User Story:** As a merchant, I want to see the brand logo in the dashboard sidebar, so that the platform identity is consistent across all pages.

#### Acceptance Criteria

1. WHEN the Merchant_Sidebar renders, THE Merchant_Sidebar SHALL display the Site_Logo as an `<img>` element instead of the hardcoded SVG bolt icon.
2. WHEN a custom Site_Logo value exists in the System_Setting table, THE Merchant_Sidebar SHALL use the custom logo file path as the image source.
3. IF no custom Site_Logo value exists in the System_Setting table, THEN THE Merchant_Sidebar SHALL display the Default_Logo located at `/logowhite.png`.
4. THE Merchant_Sidebar SHALL render the logo image with a maximum height of 32 pixels and automatic width to preserve aspect ratio.

### Requirement 3: Display Dynamic Logo in Admin Sidebar

**User Story:** As an administrator, I want to see the brand logo in the admin dashboard sidebar, so that the platform identity is consistent across all admin pages.

#### Acceptance Criteria

1. WHEN the Admin_Sidebar renders, THE Admin_Sidebar SHALL display the Site_Logo as an `<img>` element instead of the hardcoded text/emoji logo.
2. WHEN a custom Site_Logo value exists in the System_Setting table, THE Admin_Sidebar SHALL use the custom logo file path as the image source.
3. IF no custom Site_Logo value exists in the System_Setting table, THEN THE Admin_Sidebar SHALL display the Default_Logo located at `/logowhite.png`.
4. THE Admin_Sidebar SHALL render the logo image with a maximum height of 32 pixels and automatic width to preserve aspect ratio.

### Requirement 4: Admin Settings Page — Logo Management

**User Story:** As an administrator, I want to upload and change the site logo from the admin settings page, so that I can update the brand identity without modifying code.

#### Acceptance Criteria

1. WHEN an administrator navigates to `/admin/settings`, THE Admin_Settings_Page SHALL display the current Site_Logo as a preview image.
2. WHEN an administrator submits a new logo file via the upload form, THE Settings_Controller SHALL validate that the file is an image of type PNG, JPG, JPEG, SVG, or WEBP.
3. WHEN an administrator submits a new logo file via the upload form, THE Settings_Controller SHALL validate that the file size does not exceed 2 megabytes.
4. WHEN a valid logo file is uploaded, THE Settings_Controller SHALL store the file in the `public/logos` directory with a unique filename.
5. WHEN a valid logo file is stored, THE Settings_Controller SHALL save the file path in the System_Setting table with the key `site_logo` and group `branding`.
6. IF an invalid logo file is submitted, THEN THE Settings_Controller SHALL return validation error messages and redisplay the form with the previous values intact.
7. WHEN a new logo is uploaded and a previous custom logo file exists, THE Settings_Controller SHALL delete the previous custom logo file from disk.

### Requirement 5: Admin Settings Page — Site Name Management

**User Story:** As an administrator, I want to manage the site name from the admin settings page, so that the platform name can be updated without code changes.

#### Acceptance Criteria

1. WHEN an administrator navigates to `/admin/settings`, THE Admin_Settings_Page SHALL display the current site name value in an editable text field.
2. WHEN an administrator submits a new site name, THE Settings_Controller SHALL validate that the site name is a non-empty string with a maximum length of 100 characters.
3. WHEN a valid site name is submitted, THE Settings_Controller SHALL save the value in the System_Setting table with the key `site_name` and group `general`.
4. IF no site name value exists in the System_Setting table, THEN THE Admin_Settings_Page SHALL display "Bridgenetic" as the default value.

### Requirement 6: Admin Settings Page — Contact Information Management

**User Story:** As an administrator, I want to manage contact information (email, phone) from the admin settings page, so that support details can be updated centrally.

#### Acceptance Criteria

1. WHEN an administrator navigates to `/admin/settings`, THE Admin_Settings_Page SHALL display editable fields for contact email and support phone number.
2. WHEN an administrator submits a contact email, THE Settings_Controller SHALL validate that the value is a valid email address format.
3. WHEN an administrator submits a support phone number, THE Settings_Controller SHALL validate that the value is a string with a maximum length of 20 characters.
4. WHEN valid contact information is submitted, THE Settings_Controller SHALL save the contact email in the System_Setting table with the key `contact_email` and group `contact`.
5. WHEN valid contact information is submitted, THE Settings_Controller SHALL save the support phone in the System_Setting table with the key `support_phone` and group `contact`.
6. THE Admin_Settings_Page SHALL allow contact fields to be left empty without triggering validation errors (nullable fields).

### Requirement 7: Admin Settings Route and Access Control

**User Story:** As an administrator, I want the settings page to be accessible only to authenticated admins, so that unauthorized users cannot modify site configuration.

#### Acceptance Criteria

1. THE Admin_Settings_Page SHALL be accessible at the URL path `/admin/settings` via GET request.
2. THE Settings_Controller update endpoint SHALL be accessible at the URL path `/admin/settings` via PUT request.
3. WHILE an unauthenticated user attempts to access `/admin/settings`, THE application SHALL redirect the user to the admin login page.
4. THE Admin_Sidebar SHALL include a navigation link to the Admin_Settings_Page labeled "Settings" with a gear icon.

### Requirement 8: Site Name Display in Layouts

**User Story:** As a site visitor or user, I want to see the configured site name next to the logo, so that the brand name is always current.

#### Acceptance Criteria

1. WHEN the Homepage_Navbar renders, THE Homepage_Navbar SHALL display the site name from the System_Setting table next to the logo.
2. WHEN the Merchant_Sidebar renders, THE Merchant_Sidebar SHALL display the site name from the System_Setting table next to the logo.
3. WHEN the Admin_Sidebar renders, THE Admin_Sidebar SHALL display the site name from the System_Setting table next to the logo.
4. IF no site name value exists in the System_Setting table, THEN all layouts SHALL display "Bridgenetic" as the default site name.
