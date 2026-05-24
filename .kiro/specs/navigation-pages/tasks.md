# Implementation Plan: Navigation Pages

## Overview

Implement all missing navigation pages (Products, Developers, Pricing, Documentation, Company), redesign the auth layout and auth views with the dark fintech theme, extract shared navbar/footer partials, and wire up all navbar links. The implementation uses Laravel controllers, Blade templates, Tailwind CSS via CDN, Alpine.js, and Font Awesome — no build step required.

## Tasks

- [x] 1. Create PageController and register routes
  - [x] 1.1 Create `app/Http/Controllers/PageController.php` with methods for products, developers, pricing, documentation, and company
    - Each method returns a view with `title` and `description` variables
    - _Requirements: 10.3_
  - [x] 1.2 Register GET routes in `routes/web.php` for `/products`, `/developers`, `/pricing`, `/documentation`, `/company`
    - Use named routes: `pages.products`, `pages.developers`, `pages.pricing`, `pages.documentation`, `pages.company`
    - Import `PageController` at the top of the routes file
    - _Requirements: 10.1, 10.2_

- [x] 2. Create shared layout and partials
  - [x] 2.1 Extract navbar from `resources/views/home.blade.php` into `resources/views/partials/navbar.blade.php`
    - Replace all `href="#"` navigation links with named route helpers (`route('pages.products')`, etc.)
    - Login link uses `{{ route('login') }}`, Register uses `{{ route('register') }}`
    - Add active state detection using `request()->routeIs()`
    - _Requirements: 9.1, 9.2, 9.3, 9.4_
  - [x] 2.2 Extract footer from `resources/views/home.blade.php` into `resources/views/partials/footer.blade.php`
    - Update footer links to point to actual routes where pages exist
    - _Requirements: 1.4, 2.5, 3.6, 4.5, 5.4_
  - [x] 2.3 Create `resources/views/layouts/public.blade.php` shared layout
    - Include HTML document structure, meta tags, CDN links (Tailwind, Alpine.js, Font Awesome, Google Fonts)
    - Copy Tailwind config from homepage
    - Include `partials.navbar` and `partials.footer`
    - Yield `content` section between navbar and footer
    - Add `@stack('styles')` and `@stack('scripts')` for page-specific assets
    - _Requirements: 1.4, 2.5, 3.6, 4.5, 5.4_

- [x] 3. Create content pages
  - [x] 3.1 Create `resources/views/pages/products.blade.php`
    - Extend `layouts.public`
    - Include hero banner, sections for virtual accounts, payment collection, merchant wallets, automated settlements, webhooks, and a CTA
    - Apply dark theme with glassmorphism cards, gradient accents, Inter/Space Grotesk typography
    - _Requirements: 1.1, 1.2_
  - [x] 3.2 Create `resources/views/pages/developers.blade.php`
    - Extend `layouts.public`
    - Include hero banner, REST API overview, authentication section, webhook integration, and tabbed code examples (PHP/Node/Python)
    - At least one code snippet demonstrating API usage
    - Apply dark theme styling
    - _Requirements: 2.1, 2.2, 2.4_
  - [x] 3.3 Create `resources/views/pages/pricing.blade.php`
    - Extend `layouts.public`
    - Include hero banner, at least two pricing tiers (Starter/Growth/Enterprise) with feature comparisons
    - Include CTA linking to registration page
    - Apply dark theme styling
    - _Requirements: 3.1, 3.2, 3.4, 3.5_
  - [x] 3.4 Create `resources/views/pages/documentation.blade.php`
    - Extend `layouts.public`
    - Include hero banner, categorized sections (Getting Started, API Reference, Webhooks, SDKs)
    - Organize content with clear headings and navigable categories
    - Apply dark theme styling
    - _Requirements: 4.1, 4.2, 4.4_
  - [x] 3.5 Create `resources/views/pages/company.blade.php`
    - Extend `layouts.public`
    - Include hero banner, mission & vision, values grid, team overview, contact information, and CTA
    - Apply dark theme styling
    - _Requirements: 5.1, 5.2_

- [x] 4. Checkpoint - Verify routes and pages render
  - Ensure all tests pass, ask the user if questions arise.

- [x] 5. Redesign auth layout and views
  - [x] 5.1 Redesign `resources/views/layouts/auth.blade.php` with dark theme
    - Replace "Gateway" branding with "Bridgenetic" brand name and logo
    - Apply deep navy background (`bg-dark-950`), purple/blue gradient blur orbs
    - Glassmorphism card container (`bg-white/[0.03] backdrop-blur-xl border border-white/[0.08]`)
    - Add CDN links for Tailwind (with custom config), Alpine.js, Font Awesome, Google Fonts (Inter + Space Grotesk)
    - _Requirements: 6.1, 6.2, 6.3, 6.4_
  - [x] 5.2 Update `resources/views/auth/login.blade.php` with dark-themed form styling
    - Dark input backgrounds (`bg-dark-800 border-white/10 text-white`)
    - Gradient submit button (`bg-gradient-to-r from-accent-purple to-accent-blue`)
    - Dark-themed error messages (`bg-red-500/10 border-red-500/20 text-red-400`)
    - Links styled with `text-accent-purple hover:text-accent-blue`
    - Include link to Register and Forgot Password pages
    - _Requirements: 7.1, 7.2, 7.3, 7.4, 7.5_
  - [x] 5.3 Update `resources/views/auth/register.blade.php` with dark-themed form styling
    - Same dark input styling, gradient button, and error message styling as login
    - Include link to Login page
    - _Requirements: 8.1, 8.2, 8.3, 8.4, 8.5_

- [x] 6. Update homepage navbar links
  - [x] 6.1 Update `resources/views/home.blade.php` navbar links from `href="#"` to actual route URLs
    - Replace inline navbar HTML with `@include('partials.navbar')` or update href values directly
    - Ensure both desktop and mobile menu links point to `/products`, `/developers`, `/pricing`, `/documentation`, `/company`
    - Login link points to `/login`, Create Account points to `/register`
    - _Requirements: 9.1, 9.2, 9.3, 9.4_
  - [x] 6.2 Update `resources/views/home.blade.php` footer links to use actual route URLs
    - Replace inline footer HTML with `@include('partials.footer')` or update href values directly
    - _Requirements: 1.4, 2.5, 3.6, 4.5, 5.4_

- [x] 7. Write feature tests
  - [x] 7.1 Create `tests/Feature/PageRoutesTest.php`
    - Test each navigation route returns HTTP 200 and renders the correct view
    - Test login and register pages display "Bridgenetic" branding
    - Test homepage navbar contains correct link URLs
    - _Requirements: 10.2, 6.2, 9.1_

- [x] 8. Final checkpoint - Ensure all tests pass
  - Ensure all tests pass, ask the user if questions arise.

## Notes

- Tasks marked with `*` are optional and can be skipped for faster MVP
- Each task references specific requirements for traceability
- Checkpoints ensure incremental validation
- No property-based tests are included because this feature is entirely UI rendering and route configuration with no business logic or data transformations
- The homepage remains standalone (does not extend `layouts.public`) due to its unique hero sections and animations
- Auth views inherit dark styling from the redesigned layout; form element classes are updated in-place

## Task Dependency Graph

```json
{
  "waves": [
    { "id": 0, "tasks": ["1.1", "1.2"] },
    { "id": 1, "tasks": ["2.1", "2.2"] },
    { "id": 2, "tasks": ["2.3"] },
    { "id": 3, "tasks": ["3.1", "3.2", "3.3", "3.4", "3.5"] },
    { "id": 4, "tasks": ["5.1"] },
    { "id": 5, "tasks": ["5.2", "5.3", "6.1", "6.2"] },
    { "id": 6, "tasks": ["7.1"] }
  ]
}
```
