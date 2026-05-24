# Implementation Plan: Admin Settings & Dynamic Logo

## Overview

This plan implements a centralized Admin Settings page for managing site branding (logo, name, contact info) and replaces all hardcoded brand elements across layouts with dynamic values from the `system_settings` table using a View Composer.

## Tasks

- [ ] 1. Register View Composer and create logos directory
  - [ ] 1.1 Register View Composer in AppServiceProvider
    - Add `use Illuminate\Support\Facades\View;` and `use App\Models\SystemSetting;` imports to `app/Providers/AppServiceProvider.php`
    - In the `boot()` method, register a `View::composer('*', ...)` that shares `$siteLogo` (default `/logowhite.png`) and `$siteName` (default `Bridgenetic`) with all views using `SystemSetting::get()`
    - _Requirements: 1.2, 1.3, 2.2, 2.3, 3.2, 3.3, 8.1, 8.2, 8.3, 8.4_

  - [ ] 1.2 Create `public/logos` directory
    - Create the directory `public/logos/` with a `.gitkeep` file so it is tracked in version control
    - _Requirements: 4.4_

- [ ] 2. Create Admin SettingsController
  - [ ] 2.1 Create `app/Http/Controllers/Admin/SettingsController.php`
    - Implement `index()` method: load current values for `site_logo`, `site_name`, `contact_email`, `support_phone` from `SystemSetting::get()` with appropriate defaults, pass to `admin.settings` view
    - Implement `update(Request $request)` method with validation rules: `site_name` required|string|max:100, `contact_email` nullable|email, `support_phone` nullable|string|max:20, `logo` nullable|image|mimes:png,jpg,jpeg,svg,webp|max:2048
    - In `update()`: if logo file is present, generate unique filename (`logo_{timestamp}_{random}.{ext}`), store in `public/logos/`, delete previous custom logo file if it exists and is not the default, save path via `SystemSetting::set('site_logo', $path, 'branding')`
    - Save text fields: `SystemSetting::set('site_name', ..., 'general')`, `SystemSetting::set('contact_email', ..., 'contact')`, `SystemSetting::set('support_phone', ..., 'contact')`
    - Redirect back with success flash message
    - _Requirements: 4.1, 4.2, 4.3, 4.4, 4.5, 4.6, 4.7, 5.1, 5.2, 5.3, 6.1, 6.2, 6.3, 6.4, 6.5, 6.6_

- [ ] 3. Register admin settings routes
  - [ ] 3.1 Add routes in `routes/web.php`
    - Add `use App\Http\Controllers\Admin\SettingsController as AdminSettingsController;` import at top of file
    - Inside the existing `Route::middleware('admin')` group, add: `Route::get('/settings', [AdminSettingsController::class, 'index'])->name('settings');` and `Route::put('/settings', [AdminSettingsController::class, 'update'])->name('settings.update');`
    - _Requirements: 7.1, 7.2, 7.3_

- [ ] 4. Create admin settings view
  - [ ] 4.1 Create `resources/views/admin/settings.blade.php`
    - Extend `layouts.admin`, set title to "Settings"
    - Display current logo preview as `<img>` element
    - Include file input for logo upload (accept image types)
    - Include text input for site name (pre-filled with current value, default "Bridgenetic")
    - Include email input for contact email (pre-filled with current value)
    - Include text input for support phone (pre-filled with current value)
    - Form action to `route('admin.settings.update')` with PUT method and `enctype="multipart/form-data"`
    - Display validation errors using `$errors` bag
    - Style consistently with existing admin views (Tailwind CSS)
    - _Requirements: 4.1, 4.6, 5.1, 5.4, 6.1, 6.6_

- [ ] 5. Checkpoint - Verify controller and routes
  - Ensure all tests pass, ask the user if questions arise.

- [ ] 6. Update layouts to use dynamic logo and site name
  - [ ] 6.1 Update homepage navbar partial (`resources/views/partials/navbar.blade.php`)
    - Replace the hardcoded SVG bolt icon `<div>` and "Bridgenetic" `<span>` in the Logo/Brand section with: `<img src="{{ $siteLogo }}" alt="{{ $siteName }}" class="h-8 w-auto object-contain">` and `<span class="text-[1.25rem] font-bold text-white tracking-tight font-display">{{ $siteName }}</span>`
    - _Requirements: 1.1, 1.2, 1.3, 1.4, 8.1_

  - [ ] 6.2 Update merchant layout (`resources/views/layouts/merchant.blade.php`)
    - In the desktop sidebar logo section, replace the `<div>` with bolt icon and "Bridgenetic" span with: `<img src="{{ $siteLogo }}" alt="{{ $siteName }}" class="h-8 w-auto object-contain">` and `<span class="text-lg font-bold font-display text-white">{{ $siteName }}</span>`
    - Apply the same change in the mobile sidebar logo section
    - _Requirements: 2.1, 2.2, 2.3, 2.4, 8.2_

  - [ ] 6.3 Update admin layout (`resources/views/layouts/admin.blade.php`)
    - Replace `<span class="text-xl font-bold text-white">⚡ Gateway Admin</span>` with: `<img src="{{ $siteLogo }}" alt="{{ $siteName }}" class="h-8 w-auto object-contain">` and `<span class="text-xl font-bold text-white">{{ $siteName }}</span>`
    - Add a "Settings" navigation link in the sidebar nav: `<a href="{{ route('admin.settings') }}" class="flex items-center px-3 py-2 text-sm font-medium rounded-lg {{ request()->routeIs('admin.settings*') ? 'bg-indigo-700 text-white' : 'text-indigo-200 hover:bg-indigo-800' }}"><i class="fas fa-cog w-5 mr-3"></i> Settings</a>`
    - _Requirements: 3.1, 3.2, 3.3, 3.4, 7.4, 8.3_

- [ ] 7. Final checkpoint
  - Ensure all tests pass, ask the user if questions arise.

## Notes

- The `SystemSetting` model already has static `get()` and `set()` methods — no model changes needed
- No property-based tests: this feature is CRUD + file upload with no pure functions requiring universal property validation
- The View Composer uses `'*'` wildcard so all views (including partials) receive `$siteLogo` and `$siteName`
- Default logo fallback is `/logowhite.png` (already exists in `public/`)
- Default site name fallback is "Bridgenetic"
- Old logo cleanup uses `File::delete()` which silently handles missing files

## Task Dependency Graph

```json
{
  "waves": [
    { "id": 0, "tasks": ["1.1", "1.2"] },
    { "id": 1, "tasks": ["2.1", "3.1"] },
    { "id": 2, "tasks": ["4.1"] },
    { "id": 3, "tasks": ["6.1", "6.2", "6.3"] }
  ]
}
```
