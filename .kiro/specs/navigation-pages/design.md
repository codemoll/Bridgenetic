# Design Document: Navigation Pages

## Overview

This design covers the implementation of all missing navigation pages (Products, Developers, Pricing, Documentation, Company), the auth layout redesign, and navbar link updates for the Bridgenetic payment platform. The architecture introduces a shared public layout (`layouts.public`) to provide consistent navbar and footer across all informational pages, a `PageController` for serving static content pages, and a redesigned `layouts.auth` that matches the premium dark fintech aesthetic.

### Design Decisions

1. **Shared public layout vs. partials**: A full Blade layout (`layouts.public`) is preferred over `@include` partials because it enforces consistent page structure (head, navbar, content slot, footer, scripts) and reduces duplication across 5+ pages.
2. **Single PageController**: All public informational pages are simple view-returning actions with no business logic, so a single controller keeps the routing clean.
3. **Auth layout in-place replacement**: The existing `layouts.auth` is replaced rather than creating a new file, since all auth views already `@extends('layouts.auth')` — no view changes needed beyond the layout itself.
4. **CDN-only approach preserved**: No build step is introduced. Tailwind CSS, Alpine.js, and Font Awesome continue to load via CDN, matching the existing homepage pattern.

## Architecture

```mermaid
graph TD
    subgraph Routes["routes/web.php"]
        R1[GET /products]
        R2[GET /developers]
        R3[GET /pricing]
        R4[GET /documentation]
        R5[GET /company]
    end

    subgraph Controllers
        PC[PageController]
    end

    subgraph Layouts
        LP[layouts.public]
        LA[layouts.auth]
    end

    subgraph Views
        VP[pages/products]
        VD[pages/developers]
        VPR[pages/pricing]
        VDO[pages/documentation]
        VC[pages/company]
        VAL[auth/login]
        VAR[auth/register]
    end

    subgraph Partials
        PN[partials.navbar]
        PF[partials.footer]
    end

    R1 --> PC
    R2 --> PC
    R3 --> PC
    R4 --> PC
    R5 --> PC

    PC --> VP
    PC --> VD
    PC --> VPR
    PC --> VDO
    PC --> VC

    VP --> LP
    VD --> LP
    VPR --> LP
    VDO --> LP
    VC --> LP

    LP --> PN
    LP --> PF

    VAL --> LA
    VAR --> LA
```

### Request Flow

1. User clicks a navbar link (e.g., `/products`)
2. Laravel router matches the GET route and dispatches to `PageController@products`
3. Controller returns `view('pages.products')` with page-specific meta data
4. The view `@extends('layouts.public')` which includes the navbar partial, yields content, then includes the footer partial
5. The rendered HTML is returned with HTTP 200

## Components and Interfaces

### PageController

**Location**: `app/Http/Controllers/PageController.php`

```php
<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class PageController extends Controller
{
    public function products(): View
    {
        return view('pages.products', [
            'title' => 'Products - Bridgenetic',
            'description' => 'Explore Bridgenetic payment infrastructure products: virtual accounts, payment collection, merchant wallets, settlements, and webhooks.',
        ]);
    }

    public function developers(): View
    {
        return view('pages.developers', [
            'title' => 'Developers - Bridgenetic',
            'description' => 'REST API documentation, SDKs, webhook integration guides, and code examples for Bridgenetic payment APIs.',
        ]);
    }

    public function pricing(): View
    {
        return view('pages.pricing', [
            'title' => 'Pricing - Bridgenetic',
            'description' => 'Simple, transparent pricing for Bridgenetic payment infrastructure. No hidden fees.',
        ]);
    }

    public function documentation(): View
    {
        return view('pages.documentation', [
            'title' => 'Documentation - Bridgenetic',
            'description' => 'Getting started guides, API reference, webhook docs, and SDK documentation for Bridgenetic.',
        ]);
    }

    public function company(): View
    {
        return view('pages.company', [
            'title' => 'Company - Bridgenetic',
            'description' => 'Learn about Bridgenetic\'s mission to modernize payment infrastructure for African businesses.',
        ]);
    }
}
```

### Route Definitions

**Location**: `routes/web.php` (additions)

```php
use App\Http\Controllers\PageController;

// Public informational pages
Route::get('/products', [PageController::class, 'products'])->name('pages.products');
Route::get('/developers', [PageController::class, 'developers'])->name('pages.developers');
Route::get('/pricing', [PageController::class, 'pricing'])->name('pages.pricing');
Route::get('/documentation', [PageController::class, 'documentation'])->name('pages.documentation');
Route::get('/company', [PageController::class, 'company'])->name('pages.company');
```

### Public Layout

**Location**: `resources/views/layouts/public.blade.php`

Responsibilities:
- HTML document structure with meta tags, CDN links, Tailwind config
- Includes `partials.navbar` (extracted from homepage)
- Yields `content` section for page-specific body
- Includes `partials.footer` (extracted from homepage)
- Loads Alpine.js and Font Awesome via CDN

```php
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Bridgenetic - Modern Payment Infrastructure' }}</title>
    <meta name="description" content="{{ $description ?? '' }}">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS via CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { /* same config as homepage */ }
    </script>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    @stack('styles')
</head>
<body class="bg-dark-950 text-white antialiased font-sans" x-data="{ mobileMenuOpen: false }">
    @include('partials.navbar')

    <main class="pt-[72px]">
        @yield('content')
    </main>

    @include('partials.footer')

    @stack('scripts')
</body>
</html>
```

### Navbar Partial

**Location**: `resources/views/partials/navbar.blade.php`

Extracted from `home.blade.php` lines 224–310. Key changes:
- All `href="#"` links replaced with named routes: `{{ route('pages.products') }}`, etc.
- Login link uses `{{ route('login') }}`
- Register link uses `{{ route('register') }}`
- Active state detection via `request()->routeIs('pages.products')` for highlighting

### Footer Partial

**Location**: `resources/views/partials/footer.blade.php`

Extracted from `home.blade.php` lines 1476–1556. Footer links updated to point to actual routes where applicable (Products → `/products`, Developers → `/developers`, Company → `/company`).

### View File Structure

```
resources/views/
├── layouts/
│   ├── public.blade.php      ← NEW shared layout for informational pages
│   ├── auth.blade.php        ← REDESIGNED with dark theme
│   ├── merchant.blade.php    (unchanged)
│   └── admin.blade.php       (unchanged)
├── partials/
│   ├── navbar.blade.php      ← NEW extracted from homepage
│   └── footer.blade.php      ← NEW extracted from homepage
├── pages/
│   ├── products.blade.php    ← NEW
│   ├── developers.blade.php  ← NEW
│   ├── pricing.blade.php     ← NEW
│   ├── documentation.blade.php ← NEW
│   └── company.blade.php     ← NEW
├── auth/
│   ├── login.blade.php       (form unchanged, inherits new layout styling)
│   ├── register.blade.php    (form unchanged, inherits new layout styling)
│   └── forgot-password.blade.php (form unchanged, inherits new layout styling)
├── home.blade.php            ← MODIFIED to use partials
└── ...
```

### Page Content Sections

Each page view `@extends('layouts.public')` and provides a `@section('content')` block:

| Page | Key Sections |
|------|-------------|
| Products | Hero banner, Virtual Accounts card, Payment Collection card, Merchant Wallets card, Automated Settlements card, Webhooks card, CTA |
| Developers | Hero banner, REST API overview, Authentication section, Webhook integration, Code examples (tabbed PHP/Node/Python), CTA |
| Pricing | Hero banner, Starter/Growth/Enterprise tier cards (reuse homepage pricing structure), Feature comparison, CTA |
| Documentation | Hero banner, Getting Started, API Reference, Webhooks guide, SDKs section, categorized sidebar navigation |
| Company | Hero banner, Mission & Vision, Values grid, Team overview, Contact information, CTA |

## Data Models

No new database models are required. This feature is entirely view-layer and routing. The `PageController` passes only static view data (title, description strings).

### Auth Layout Redesign

**Location**: `resources/views/layouts/auth.blade.php` (in-place replacement)

The redesigned layout replaces the current light-themed layout with:

```php
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') - Bridgenetic</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS via CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                        display: ['Space Grotesk', 'Inter', 'sans-serif'],
                    },
                    colors: {
                        dark: { 950: '#050816', 900: '#0B1020', 800: '#0d1225', 700: '#111827' },
                        accent: { purple: '#5B5FF5', blue: '#3B82F6' },
                    },
                },
            },
        }
    </script>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="h-full bg-dark-950 font-sans antialiased">
    <!-- Background effects -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
        <div class="absolute top-0 left-1/4 w-[600px] h-[600px] bg-accent-purple/[0.07] rounded-full blur-[120px]"></div>
        <div class="absolute bottom-0 right-1/4 w-[400px] h-[400px] bg-accent-blue/[0.05] rounded-full blur-[100px]"></div>
    </div>

    <div class="relative flex min-h-full items-center justify-center px-4 py-12">
        <div class="w-full max-w-md">
            <!-- Brand -->
            <div class="text-center mb-8">
                <a href="/" class="inline-flex items-center gap-2.5">
                    <div class="w-9 h-9 bg-gradient-to-br from-accent-purple to-accent-blue rounded-lg flex items-center justify-center shadow-lg shadow-accent-purple/20">
                        <svg class="w-4.5 h-4.5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                            <path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </div>
                    <span class="text-xl font-bold text-white font-display">Bridgenetic</span>
                </a>
                <p class="mt-2 text-gray-400 text-sm">Modern Payment Infrastructure</p>
            </div>

            <!-- Glassmorphism card -->
            <div class="bg-white/[0.03] backdrop-blur-xl border border-white/[0.08] rounded-2xl shadow-2xl p-8">
                @yield('content')
            </div>
        </div>
    </div>
</body>
</html>
```

Key design changes:
- Background: `bg-dark-950` (#050816) with purple/blue gradient blur orbs
- Card: glassmorphism (`bg-white/[0.03] backdrop-blur-xl border border-white/[0.08]`)
- Brand: Bridgenetic logo + name replacing "⚡ Gateway"
- Fonts: Inter + Space Grotesk via Google Fonts CDN
- Form inputs: dark backgrounds, subtle borders, light text (handled in auth views)
- Buttons: purple-to-blue gradient matching homepage CTA

### Auth View Styling Updates

The `login.blade.php` and `register.blade.php` views need their form element classes updated:
- Labels: `text-gray-300` instead of `text-gray-700`
- Inputs: `bg-dark-800 border-white/10 text-white placeholder-gray-500 focus:ring-accent-purple/50 focus:border-accent-purple/50`
- Buttons: `bg-gradient-to-r from-accent-purple to-accent-blue hover:shadow-lg hover:shadow-accent-purple/30`
- Links: `text-accent-purple hover:text-accent-blue` instead of `text-blue-600`
- Error messages: `bg-red-500/10 border-red-500/20 text-red-400`

### Homepage Modification Strategy

The `home.blade.php` file remains standalone (does not use `layouts.public`) because it has unique hero sections, animations, and inline scripts. Changes:

1. **Navbar links**: Replace all `href="#"` with actual route URLs
2. **Footer links**: Replace `href="#"` with route URLs where pages exist
3. **Optionally**: Replace inline navbar/footer HTML with `@include('partials.navbar')` and `@include('partials.footer')` for DRY maintenance (recommended but not required for MVP)

## Error Handling

| Scenario | Handling |
|----------|----------|
| Non-existent route (e.g., `/productss`) | Laravel's default 404 handler returns a 404 page |
| Controller method throws exception | Laravel's exception handler renders 500 error page |
| Auth login failure | Existing `AuthController` redirects back with validation errors; new layout styles the error message with dark theme |
| Auth registration validation failure | Same redirect-back pattern; error messages styled with `bg-red-500/10 border-red-500/20 text-red-400` |

No custom error handling is needed beyond what Laravel provides. The existing `app/Exceptions/Handler.php` handles all HTTP exceptions.

## Correctness Properties

This feature is entirely UI rendering and route configuration — no business logic, data transformations, or algorithmic operations exist. Property-based testing is not applicable because:

- Pages are static HTML rendered by Blade templates with no dynamic input processing
- Route handlers are simple `return view(...)` calls with hardcoded strings
- The auth redesign is purely visual (CSS/HTML changes) with no logic changes
- No input space exists to generate test cases from

### Property 1: Route availability — all navigation routes return HTTP 200

*For any* registered navigation route (`/products`, `/developers`, `/pricing`, `/documentation`, `/company`), a GET request SHALL return an HTTP 200 response with the corresponding Blade view rendered.

**Validates: Requirements 1.1, 2.1, 3.1, 4.1, 5.1, 10.2**

> Note: This is best validated via example-based HTTP feature tests rather than PBT.

### Property 2: Brand consistency — no legacy branding in rendered output

*For any* page rendered by the Navigation_System or Auth_Layout, the HTML output SHALL NOT contain the string "Gateway" and SHALL contain the string "Bridgenetic".

**Validates: Requirements 6.2**

> Note: Best validated via automated HTML scan (example-based test).

## Testing Strategy

### Approach

Since this feature is entirely UI rendering and route configuration (no business logic, no data transformations, no algorithms), **property-based testing is not applicable**. The testing strategy uses:

1. **Feature/HTTP tests** — verify routes return HTTP 200 and render the correct views
2. **Manual visual testing** — verify dark theme consistency, responsive layout, glassmorphism effects

### Why PBT Does Not Apply

- Pages are static HTML rendered by Blade templates with no dynamic input processing
- No data transformations, parsing, or serialization logic exists
- Route handlers are simple `return view(...)` calls with hardcoded strings
- The auth redesign is purely visual (CSS/HTML changes) with no logic changes

### Test Cases

```php
// tests/Feature/PageRoutesTest.php

public function test_products_page_returns_200(): void
{
    $this->get('/products')->assertStatus(200)->assertViewIs('pages.products');
}

public function test_developers_page_returns_200(): void
{
    $this->get('/developers')->assertStatus(200)->assertViewIs('pages.developers');
}

public function test_pricing_page_returns_200(): void
{
    $this->get('/pricing')->assertStatus(200)->assertViewIs('pages.pricing');
}

public function test_documentation_page_returns_200(): void
{
    $this->get('/documentation')->assertStatus(200)->assertViewIs('pages.documentation');
}

public function test_company_page_returns_200(): void
{
    $this->get('/company')->assertStatus(200)->assertViewIs('pages.company');
}

public function test_login_page_displays_bridgenetic_branding(): void
{
    $this->get('/login')->assertStatus(200)->assertSee('Bridgenetic');
}

public function test_register_page_displays_bridgenetic_branding(): void
{
    $this->get('/register')->assertStatus(200)->assertSee('Bridgenetic');
}

public function test_homepage_navbar_contains_correct_links(): void
{
    $this->get('/')->assertStatus(200)
        ->assertSee('/products')
        ->assertSee('/developers')
        ->assertSee('/pricing')
        ->assertSee('/documentation')
        ->assertSee('/company');
}
```

### Manual Testing Checklist

- [ ] Each page renders with dark navy background (#050816)
- [ ] Navbar is fixed, glassmorphism effect visible on scroll
- [ ] All navbar links navigate to correct pages
- [ ] Mobile menu opens/closes and contains correct links
- [ ] Footer displays on all pages with correct links
- [ ] Auth pages show Bridgenetic branding (not "Gateway")
- [ ] Auth form inputs have dark styling
- [ ] Auth buttons use purple-to-blue gradient
- [ ] Login error messages display with dark-themed styling
- [ ] Pages are responsive at mobile/tablet/desktop breakpoints
