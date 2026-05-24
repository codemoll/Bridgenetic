# Implementation Plan: Fintech Homepage

## Overview

Build a premium dark fintech SaaS homepage as a single self-contained Laravel Blade template at `resources/views/home.blade.php`. The page uses Tailwind CSS via CDN, Alpine.js 3.x via CDN, and Font Awesome 6.x via CDN. No new controllers, routes, or backend logic are needed — the existing route already serves this view. All content is static/hardcoded with "Gateway" as the platform name.

## Tasks

- [x] 1. Set up the Blade template foundation with head section and asset loading
  - [x] 1.1 Create `resources/views/home.blade.php` with complete `<head>` section
    - Create the file as a standalone Blade template (no `@extends`)
    - Add `<!DOCTYPE html>`, `<html lang="en">`, viewport meta tag
    - Add `<title>` and `<meta name="description">` tags
    - Add Open Graph meta tags: `og:title`, `og:description`, `og:type`, `og:url`
    - Load Tailwind CSS via CDN script tag (`cdn.tailwindcss.com`)
    - Add inline Tailwind config extending colors with dark-900 through dark-600 and accent purple/blue/cyan
    - Load Alpine.js 3.x via CDN with `defer` attribute
    - Load Font Awesome 6.x via CDN
    - Add `<style>` block with CSS keyframe animations: `gradient-shift` (8s), `float` (6s–12s), `fade-in-up` (400ms), `pulse-glow` (3s)
    - Add `prefers-reduced-motion: reduce` media query disabling all animations and transitions
    - Open `<body>` tag with `x-data="{ mobileMenuOpen: false }"` and dark background class
    - _Requirements: 1.1, 1.2, 1.3, 1.4, 1.5, 1.6, 1.7, 17.4, 17.5_

- [x] 2. Implement Navbar and Hero Section
  - [x] 2.1 Build the sticky navigation bar
    - Create a `<nav>` element with `fixed top-0 w-full z-50` positioning
    - Add Alpine.js scroll detection via `@scroll.window` to toggle `scrolled` state
    - Apply backdrop blur and semi-transparent background when `scrolled` is true
    - Add logo/brand "Gateway" on the left
    - Add horizontal navigation links: Products, Developers, Pricing, Documentation, Company
    - Add Login button (ghost style) and Create Account button (filled/prominent style)
    - Add hamburger menu icon visible below 768px (`md:hidden`)
    - Add mobile menu panel toggled by `mobileMenuOpen` with all nav links and buttons
    - _Requirements: 2.1, 2.2, 2.3, 2.4, 2.5, 2.6, 2.7_

  - [x] 2.2 Build the Hero Section
    - Create section with animated gradient background using `gradient-shift` animation
    - Add two-column layout (text left, mockup right) at tablet+ breakpoints
    - Add headline: "Modern Payment Infrastructure for African Businesses"
    - Add subheadline (under 200 chars) referencing payment collection and virtual accounts
    - Add "Start Building" primary CTA button linking to registration
    - Add "View API Docs" secondary CTA button linking to documentation
    - Add dashboard preview mockup/illustration on the right with descriptive `alt` text
    - Stack content vertically on mobile (text above mockup)
    - _Requirements: 3.1, 3.2, 3.3, 3.4, 3.5, 3.6, 3.7_

- [x] 3. Implement Metrics and Features Grid Sections
  - [x] 3.1 Build the Trusted Metrics Section with animated counters
    - Create section with `x-data="metricsCounter()"` Alpine component
    - Add four metric cards: "₦5B+ Processed", "10K+ Virtual Accounts", "500+ Businesses", "99.9% API Uptime"
    - Use `x-intersect.once` to trigger counter animation when section is 25% visible
    - Animate counters from 0 to target value over 2000ms using `requestAnimationFrame`
    - Arrange in responsive grid: 4 columns desktop, 2 tablet, 1 mobile
    - Skip animation if `prefers-reduced-motion` is enabled (show final values immediately)
    - Define the `metricsCounter()` Alpine function in an inline `<script>` block
    - _Requirements: 4.1, 4.2, 4.3, 4.4_

  - [x] 3.2 Build the Features Grid Section
    - Create section with heading
    - Add 8 glassmorphism cards: Dedicated Virtual Accounts, Real-time Webhooks, Merchant Wallets, Instant Payment Detection, Automated Settlements, REST APIs, Secure Infrastructure, Transaction Monitoring
    - Each card: Font Awesome icon, title, description (10–120 chars)
    - Apply glassmorphism style: semi-transparent bg (`bg-white/5`), `backdrop-blur`, subtle border
    - Add hover/focus effect: scale 1.02–1.05, elevated box-shadow, 200–300ms transition
    - Arrange in responsive grid: 4 columns desktop, 2 tablet, 1 mobile
    - Ensure text contrast meets 4.5:1 against card background
    - _Requirements: 5.1, 5.2, 5.3, 5.4, 5.5_

- [x] 4. Implement API Infrastructure and How It Works Sections
  - [x] 4.1 Build the API Infrastructure Section
    - Create split layout: text left (~50%), code mockup right (~50%) at desktop
    - Add heading "Built for Developers"
    - Add 3+ bullet points describing API capabilities (RESTful endpoints, webhooks, virtual accounts)
    - Build code editor mockup with title bar (window dots), dark background
    - Show syntax-highlighted JSON for POST `/api/v1/virtual-accounts/create`
    - Display HTTP method and endpoint path above/within the JSON body
    - Apply color differentiation for keys, values, strings using Tailwind text colors
    - Stack vertically on mobile (text above code)
    - _Requirements: 6.1, 6.2, 6.3, 6.4, 6.5_

  - [x] 4.2 Build the How It Works Section
    - Create section with heading
    - Add 4-step vertical timeline: "Integrate API", "Create virtual accounts", "Customers transfer", "Instant notifications"
    - Each step: numbered indicator (1–4), title, description (≤120 chars)
    - Add visual connector line between steps
    - Add fade-in animation on scroll using Alpine `x-intersect` (300–500ms)
    - Single-column vertical layout across all breakpoints
    - _Requirements: 7.1, 7.2, 7.3, 7.4, 7.5_

- [x] 5. Checkpoint - Verify first half renders correctly
  - Ensure all sections render without errors, ask the user if questions arise.

- [x] 6. Implement Use Cases and Developer Experience Sections
  - [x] 6.1 Build the Merchant Use Cases Section
    - Create section with heading indicating supported industries
    - Add 6 use case cards: Betting, VTU, Wallet Apps, Ecommerce, Gaming, Digital Services
    - Each card: Font Awesome icon, label (≤30 chars)
    - Add hover effect: scale transform and elevated shadow (consistent with other cards)
    - Arrange in responsive grid: 3 columns desktop, 2 tablet, 1 mobile
    - _Requirements: 8.1, 8.2, 8.3, 8.4, 8.5_

  - [x] 6.2 Build the Developer Experience Section with tabbed code examples
    - Create section with `x-data="{ activeTab: 'php' }"` Alpine component
    - Add tabs for PHP, Node.js, Python with active tab visually distinguished
    - Default to PHP tab active on initial load
    - Each code panel: virtual account creation API call to `/api/v1/virtual-accounts/create`
    - Include Authorization Bearer token and Content-Type headers in each example
    - Include JSON request body with customer reference, bank code, account name
    - Apply syntax highlighting using Tailwind text color classes
    - Tab switching within 300ms using Alpine `x-show` with transitions
    - _Requirements: 9.1, 9.2, 9.3, 9.4, 9.5_

- [x] 7. Implement API Example and Security Sections
  - [x] 7.1 Build the API Example Section with clipboard functionality
    - Create section with dark terminal-style UI
    - Display curl command targeting `/api/v1/virtual-accounts/create`
    - Show Authorization (Bearer token) and Content-Type headers
    - Show JSON request body and JSON response body for successful creation
    - Add `x-data="clipboardHandler()"` Alpine component
    - Implement copy button using `navigator.clipboard.writeText()` in try/catch
    - On success: show visual confirmation (text/icon change) for 2–3 seconds
    - On failure: show error indicator for 2–3 seconds
    - Define `clipboardHandler()` Alpine function
    - _Requirements: 10.1, 10.2, 10.3, 10.4, 10.5, 10.6_

  - [x] 7.2 Build the Security Section
    - Create section with heading
    - Add 6 security cards: Encrypted Transactions, Secure Webhooks, PCI-ready Infrastructure, Fraud Monitoring, Audit Logs, 99.9% Uptime
    - Each card: Font Awesome icon, title, description (≤80 chars)
    - Add hover effect: scale transform and elevated shadow
    - Arrange in responsive grid: 3 columns desktop, 2 tablet, 1 mobile
    - _Requirements: 11.1, 11.2, 11.3, 11.4_

- [x] 8. Implement Testimonials and Pricing Sections
  - [x] 8.1 Build the Testimonials Section with slider
    - Create section with `x-data="testimonialSlider()"` Alpine component
    - Add 3+ merchant review cards with: quote (≤200 chars), avatar placeholder (initials), name, company, star rating (1–5)
    - Show one card at a time with next/previous navigation arrows
    - Implement wrap-around navigation (last→first, first→last)
    - Auto-advance every 5 seconds using `setInterval`
    - Pause auto-advance for 10 seconds on user interaction with navigation
    - Define `testimonialSlider()` Alpine function with `current`, `autoplay`, `timer` state
    - _Requirements: 12.1, 12.2, 12.3, 12.4, 12.5_

  - [x] 8.2 Build the Pricing Section
    - Create section with heading
    - Add 3 pricing cards in a row: Starter, Growth, Enterprise
    - Each card: plan name, price with currency and billing period, 3+ features list, CTA button linking to registration
    - Visually distinguish Growth card as "Recommended" with badge/label (not color-only)
    - Add hover effect: scale 1.02–1.05, box-shadow change, 200–300ms transition
    - Ensure equal card heights regardless of feature count (flexbox stretch)
    - _Requirements: 13.1, 13.2, 13.3, 13.4, 13.5, 13.6_

- [x] 9. Implement FAQ, CTA, and Footer Sections
  - [x] 9.1 Build the FAQ Section with accordion
    - Create section with `x-data="{ openFaq: null }"` Alpine component
    - Add 6 FAQ items: "How do virtual accounts work?", "How fast are deposits detected?", "Do you provide APIs?", "How are withdrawals processed?", "Is there sandbox access?", "How secure is the platform?"
    - Each item: clickable question with chevron/plus-minus toggle indicator
    - On click: expand answer, collapse previously open panel (single-open behavior)
    - Add `aria-expanded` and `aria-controls` attributes for accessibility
    - Animate expand/collapse with 200–300ms transition
    - _Requirements: 14.1, 14.2, 14.3, 14.4_

  - [x] 9.2 Build the CTA Section
    - Create section with glowing gradient background using CSS keyframe animation
    - Add heading: "Start Building with Modern Payment Infrastructure"
    - Add primary "Create Merchant Account" button linking to registration
    - Add secondary "View Documentation" button linking to API docs
    - Center all content horizontally and vertically
    - _Requirements: 15.1, 15.2, 15.3, 15.4_

  - [x] 9.3 Build the Footer
    - Create footer with 4 link columns: Products, Developers, Company, Legal (3–8 links each)
    - Add copyright notice: "© {{ date('Y') }} Gateway. All rights reserved."
    - Add social media icons (Twitter/X, LinkedIn, GitHub) opening in new tabs (`target="_blank" rel="noopener"`)
    - Responsive layout: 4 columns at 1024px+, 2 columns 768–1023px, 1 column below 768px
    - Ensure link text minimum 14px, tap targets minimum 44×44px
    - _Requirements: 16.1, 16.2, 16.3, 16.4, 16.5, 16.6_

- [x] 10. Add scroll animations and final polish
  - [x] 10.1 Add scroll-triggered fade-in animations to all sections
    - Add `x-intersect` directives to each section for viewport detection (20% threshold)
    - Apply fade-in-up transition (opacity 0→1, translateY 20px→0) over 300–500ms
    - Add floating card decorative elements with CSS `float` animation (5–15s cycles)
    - Ensure animations don't cause layout shifts
    - Verify `prefers-reduced-motion` media query disables all motion
    - _Requirements: 17.1, 17.2, 17.3, 17.4, 17.5, 17.6_

  - [x] 10.2 Verify brand independence and final review
    - Search entire template for prohibited strings: "FossaPay", "Fossa Pay", "StroWallet", "Strowallet"
    - Verify all code examples use "Gateway" domain and branding
    - Verify all API endpoints reference platform's own paths
    - Verify no provider names in comments, meta tags, alt text, or data attributes
    - _Requirements: 18.1, 18.2, 18.3, 18.4_

- [x] 11. Final checkpoint - Ensure page renders completely
  - Ensure all tests pass, ask the user if questions arise.

## Notes

- This is a single-file implementation (~1500–2000 lines) — all tasks modify `resources/views/home.blade.php`
- No backend changes needed; the existing route `Route::get('/', fn() => view('home'))` serves the view
- All content is static/hardcoded — no database queries or API calls
- Property-based testing does not apply (UI rendering with static content)
- Use "Gateway" as the platform name throughout — never reference FossaPay or StroWallet
- Tailwind CDN with inline config means no build step is required
- Alpine.js components are defined inline via `<script>` blocks at the bottom of the file
- Each task builds incrementally on the previous — the file grows section by section

## Task Dependency Graph

```json
{
  "waves": [
    { "id": 0, "tasks": ["1.1"] },
    { "id": 1, "tasks": ["2.1", "2.2"] },
    { "id": 2, "tasks": ["3.1", "3.2"] },
    { "id": 3, "tasks": ["4.1", "4.2"] },
    { "id": 4, "tasks": ["6.1", "6.2"] },
    { "id": 5, "tasks": ["7.1", "7.2"] },
    { "id": 6, "tasks": ["8.1", "8.2"] },
    { "id": 7, "tasks": ["9.1", "9.2", "9.3"] },
    { "id": 8, "tasks": ["10.1", "10.2"] }
  ]
}
```
