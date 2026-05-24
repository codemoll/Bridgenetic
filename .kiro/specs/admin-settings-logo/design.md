# Design Document: Admin Settings & Dynamic Logo

## Overview

This feature introduces a centralized Admin Settings page and replaces all hardcoded brand elements (SVG bolt icon, "Bridgenetic" text) with dynamic values loaded from the `system_settings` database table. The system uses Laravel's View Composer pattern to share site settings (logo path, site name) with all views, and provides an admin interface for managing branding and contact configuration.

**Key Design Decisions:**
- **View Composer** over a global helper function: cleaner separation, auto-injected into views without manual calls
- **File storage in `public/logos/`**: direct web-accessible path, no symlink needed, simple URL generation
- **SystemSetting model reuse**: leverages existing `get()`/`set()` static methods for clean key-value access
- **No build step**: all assets via CDN (Tailwind, Alpine.js, Font Awesome) — consistent with existing project approach

## Architecture

```mermaid
flowchart TD
    subgraph Database
        SS[system_settings table<br/>key | value | group]
    end

    subgraph ServiceProvider
        VSC[ViewComposer<br/>registered in AppServiceProvider]
    end

    subgraph Views
        HN[Homepage Navbar<br/>partials/navbar.blade.php]
        MS[Merchant Sidebar<br/>layouts/merchant.blade.php]
        AS[Admin Sidebar<br/>layouts/admin.blade.php]
        ASP[Admin Settings Page<br/>admin/settings.blade.php]
    end

    subgraph Controllers
        SC[Admin\SettingsController<br/>index() + update()]
    end

    subgraph Storage
        PL[public/logos/<br/>uploaded logo files]
    end

    SS --> VSC
    VSC -->|shares $siteLogo, $siteName| HN
    VSC -->|shares $siteLogo, $siteName| MS
    VSC -->|shares $siteLogo, $siteName| AS
    SC -->|reads/writes| SS
    SC -->|stores files| PL
    SC -->|renders| ASP
```

## Components and Interfaces

### 1. View Composer (AppServiceProvider)

Registered in `AppServiceProvider::boot()`, shares `$siteLogo` and `$siteName` with all views using the wildcard `*` composer.

```php
// In AppServiceProvider::boot()
View::composer('*', function ($view) {
    $view->with('siteLogo', SystemSetting::get('site_logo', '/logowhite.png'));
    $view->with('siteName', SystemSetting::get('site_name', 'Bridgenetic'));
});
```

**Rationale:** Using `*` ensures every view (navbar partial, merchant layout, admin layout) receives the values without needing to pass them from each controller. The `SystemSetting::get()` method handles the fallback default internally.

### 2. Admin\SettingsController

**Namespace:** `App\Http\Controllers\Admin\SettingsController`

| Method | HTTP | Route | Purpose |
|--------|------|-------|---------|
| `index()` | GET | `/admin/settings` | Display settings form with current values |
| `update(Request $request)` | PUT | `/admin/settings` | Validate and save all settings |

**index() behavior:**
- Loads current values for `site_logo`, `site_name`, `contact_email`, `support_phone` from `SystemSetting`
- Passes them to the view with defaults

**update() behavior:**
- Validates input (site_name required|max:100, contact_email nullable|email, support_phone nullable|max:20, logo nullable|image|mimes:png,jpg,jpeg,svg,webp|max:2048)
- If logo file present: store in `public/logos/` with unique name, delete old custom logo if exists, save path to DB
- Save text fields to DB using `SystemSetting::set()`
- Redirect back with success message

### 3. Route Registration

Added inside the existing `Route::middleware('admin')` group in `routes/web.php`:

```php
Route::get('/settings', [AdminSettingsController::class, 'index'])->name('settings');
Route::put('/settings', [AdminSettingsController::class, 'update'])->name('settings.update');
```

### 4. Admin Settings View

**Path:** `resources/views/admin/settings.blade.php`

Extends `layouts.admin`. Contains a form with:
- Logo preview (current logo displayed as img)
- File input for logo upload
- Text input for site name
- Email input for contact email
- Text input for support phone
- Submit button

### 5. Layout Modifications

**All three layouts** replace the hardcoded logo/name with:

```blade
<img src="{{ $siteLogo }}" alt="{{ $siteName }}" class="h-8 w-auto object-contain">
<span class="...">{{ $siteName }}</span>
```

**Admin layout sidebar** gets a new "Settings" nav link:
```blade
<a href="{{ route('admin.settings') }}" class="...">
    <i class="fas fa-cog w-5 mr-3"></i> Settings
</a>
```

## Data Models

### SystemSetting (existing model — no changes needed)

| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| key | string | Setting identifier (e.g., `site_logo`, `site_name`) |
| value | text | Setting value (file path, string, etc.) |
| group | string | Logical grouping (`branding`, `general`, `contact`) |
| created_at | timestamp | |
| updated_at | timestamp | |

**Settings used by this feature:**

| Key | Group | Default | Description |
|-----|-------|---------|-------------|
| `site_logo` | branding | `/logowhite.png` | Path to logo image |
| `site_name` | general | `Bridgenetic` | Brand name displayed in layouts |
| `contact_email` | contact | `null` | Admin contact email |
| `support_phone` | contact | `null` | Support phone number |

### File Storage

- **Upload directory:** `public/logos/`
- **Naming convention:** `logo_{timestamp}_{random}.{extension}` (ensures uniqueness)
- **Stored value in DB:** `/logos/logo_1234567890_abc123.png` (web-accessible relative path)
- **Old file cleanup:** When a new logo is uploaded, the previous custom file (if not the default) is deleted via `File::delete()`

## Error Handling

| Scenario | Handling |
|----------|----------|
| Invalid file type uploaded | Laravel validation returns error, form redisplayed with `$errors` |
| File exceeds 2MB | Laravel validation returns error |
| Empty site name submitted | Laravel validation returns `required` error |
| Invalid email format | Laravel validation returns `email` error |
| File system write failure | Exception caught, error flash message, no DB update |
| Missing `system_settings` table | Application error — handled by migration prerequisite |
| Old logo file already deleted | `File::delete()` silently handles missing files |
| Unauthenticated access | `admin` middleware redirects to login |

## Testing Strategy

**Property-based testing is NOT applicable** for this feature because:
- The feature is primarily CRUD operations (read/write settings to DB)
- File upload handling is side-effect-based I/O
- View rendering tests are specific example checks
- There are no pure functions with universal properties across a wide input space

**Testing approach: Example-based unit tests + Feature (integration) tests**

### Feature Tests (HTTP tests)

1. **Admin Settings Access**
   - Authenticated admin can access GET `/admin/settings` (200)
   - Unauthenticated user is redirected to admin login
   - Settings form displays current values from DB
   - Settings form shows defaults when no DB values exist

2. **Settings Update — Logo Upload**
   - Valid PNG/JPG/JPEG/SVG/WEBP file uploads successfully
   - File stored in `public/logos/` directory
   - DB updated with correct path, key=`site_logo`, group=`branding`
   - Invalid file type (e.g., .txt) returns validation error
   - File exceeding 2MB returns validation error
   - Previous custom logo file is deleted on new upload

3. **Settings Update — Text Fields**
   - Valid site name saves to DB (key=`site_name`, group=`general`)
   - Empty site name returns validation error
   - Site name exceeding 100 chars returns validation error
   - Valid email saves to DB (key=`contact_email`, group=`contact`)
   - Invalid email format returns validation error
   - Valid phone saves to DB (key=`support_phone`, group=`contact`)
   - Phone exceeding 20 chars returns validation error
   - Nullable fields (email, phone) can be submitted empty

4. **View Composer Integration**
   - All layouts receive `$siteLogo` and `$siteName` variables
   - Custom logo path from DB is used when present
   - Default `/logowhite.png` is used when no custom logo exists
   - Default "Bridgenetic" is used when no site name exists

### Unit Tests

1. **SystemSetting::get()** — returns value when key exists, returns default when key missing
2. **SystemSetting::set()** — creates new record, updates existing record

### Manual Testing Checklist

- Upload logo and verify it appears in all three layouts (homepage, merchant, admin)
- Verify old logo file is removed from disk after new upload
- Verify default logo shows when no custom logo is set
- Verify site name change reflects across all layouts
- Verify admin middleware blocks unauthenticated access
