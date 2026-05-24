# Design Document: Fintech Homepage

## Overview

This design describes the implementation of a premium dark fintech SaaS homepage for the Gateway payment infrastructure platform. The homepage is a single Laravel Blade template (`resources/views/home.blade.php`) served at the root URL (`/`), presenting the platform as independent banking infrastructure targeting African businesses.

The page is entirely front-end — no new controllers, models, or backend logic are required. The existing route (`Route::get('/', fn() => view('home'))`) already serves this view. The implementation uses:

- **Tailwind CSS** via CDN (consistent with existing layouts)
- **Alpine.js 3.x** via CDN (consistent with the merchant layout)
- **Font Awesome 6.x** via CDN for icons
- **CSS keyframe animations** for gradient backgrounds and floating effects
- **Inline `<style>` blocks** for custom animations not achievable with Tailwind utilities alone

The homepage is a self-contained, standalone Blade template (no `@extends` layout) since it has a unique full-page dark design distinct from the auth and dashboard layouts.

## Architecture

### High-Level Structure

```
┌─────────────────────────────────────────────────┐
│  home.blade.php (single file, ~1500-2000 lines) │
├─────────────────────────────────────────────────┤
│  <head>                                         │
│    - Meta tags (SEO + Open Graph)               │
│    - Tailwind CSS CDN                           │
│    - Tailwind config (custom colors)            │
│    - Alpine.js CDN                              │
│    - Font Awesome CDN                           │
│    - <style> (keyframe animations)              │
│  </head>                                        │
│  <body x-data="homepage()">                     │
│    - Navbar (sticky, Alpine toggle)             │
│    - Hero Section                               │
│    - Metrics Section (Alpine counters)          │
│    - Features Grid                              │
│    - API Infrastructure Section                 │
│    - How It Works Section                       │
│    - Use Cases Section                          │
│    - Developer Experience Section (Alpine tabs) │
│    - API Example Section (Alpine clipboard)     │
│    - Security Section                           │
│    - Testimonials Section (Alpine slider)       │
│    - Pricing Section                            │
│    - FAQ Section (Alpine accordion)             │
│    - CTA Section                                │
│    - Footer                                     │
│  </body>                                        │
└─────────────────────────────────────────────────┘
```

### Design Decisions

1. **Single file approach**: The homepage is one Blade template without partials. This keeps deployment simple, avoids partial-loading complexity, and matches the project's existing pattern where views are self-contained.

2. **No build step**: Tailwind via CDN with inline config, Alpine via CDN. No Vite/Mix compilation needed, consistent with the existing project.

3. **Alpine.js for interactivity**: All interactive behaviors (mobile menu, counters, tabs, accordion, slider, clipboard) are handled by Alpine.js components scoped to their sections.

4. **CSS-only animations**: Gradient backgrounds, floating elements, and scroll-triggered fade-ins use CSS keyframes and Alpine.js `x-intersect` for viewport detection.

5. **Brand independence**: All copy, code examples, and metadata reference "Gateway" as the platform name. No upstream provider names appear anywhere.

## Components and Interfaces

### Alpine.js Component Architecture

The page uses a single root Alpine component on `<body>` for shared state, plus section-level `x-data` scopes for isolated behaviors:

```
body x-data="{ mobileMenuOpen: false }"
├── Navbar: uses mobileMenuOpen, scroll detection via @scroll.window
├── Metrics: x-data="metricsCounter()" with x-intersect
├── Developer Tabs: x-data="{ activeTab: 'php' }"
├── API Example: x-data="clipboardHandler()"
├── Testimonials: x-data="testimonialSlider()"
└── FAQ: x-data="{ openFaq: null }"
```

### Section Components

| Section | Alpine State | Behavior |
|---------|-------------|----------|
| Navbar | `mobileMenuOpen`, `scrolled` | Toggle mobile menu, backdrop blur on scroll |
| Metrics | `counters[]`, `animated` | Animate counters from 0 to target on viewport entry |
| Features Grid | None (CSS only) | Hover scale/shadow via Tailwind classes |
| Developer Experience | `activeTab` | Tab switching with code panel visibility |
| API Example | `copied`, `copyError` | Clipboard API with success/error feedback |
| Testimonials | `current`, `autoplay`, `timer` | Auto-advancing slider with pause on interaction |
| FAQ | `openFaq` | Accordion with single-open behavior |

### Tailwind Configuration

Custom colors extend the default palette to establish the dark fintech aesthetic:

```javascript
tailwind.config = {
    theme: {
        extend: {
            colors: {
                dark: {
                    900: '#0a0a0f',  // deepest background
                    800: '#0d0d1a',  // section alternating bg
                    700: '#111127',  // card backgrounds
                    600: '#1a1a3e',  // elevated surfaces
                },
                accent: {
                    purple: '#8b5cf6',
                    blue: '#3b82f6',
                    cyan: '#06b6d4',
                },
            },
        },
    },
}
```

### CSS Animations (defined in `<style>`)

| Animation | Purpose | Duration |
|-----------|---------|----------|
| `gradient-shift` | Hero and CTA background gradient movement | 8s |
| `float` | Decorative floating card elements | 6s–12s |
| `fade-in-up` | Scroll-triggered section entrance | 400ms |
| `pulse-glow` | Subtle glow on accent elements | 3s |

All animations respect `prefers-reduced-motion: reduce` via a media query that sets `animation: none` and `transition: none`.

## Data Models

This feature has no backend data models. All content is static and hardcoded in the Blade template.

### Static Content Structure

**Metrics Data:**
```
[
    { label: "Processed", value: "5B+", prefix: "₦", target: 5 },
    { label: "Virtual Accounts", value: "10K+", target: 10000 },
    { label: "Businesses", value: "500+", target: 500 },
    { label: "API Uptime", value: "99.9%", target: 99.9 }
]
```

**Features (8 items):**
Each has: `icon` (Font Awesome class), `title` (string), `description` (10–120 chars)

**Pricing Tiers (3 items):**
Each has: `name`, `price`, `period`, `features[]`, `cta_text`, `recommended` (boolean)

**FAQ Items (6 items):**
Each has: `question` (string), `answer` (string)

**Testimonials (3+ items):**
Each has: `quote` (max 200 chars), `name`, `company`, `rating` (1–5), `avatar_initials`

### Code Examples (Developer Experience Section)

Three language examples (PHP, Node.js, Python) demonstrating a POST to `/api/v1/virtual-accounts/create` with:
- Authorization: Bearer token header
- Content-Type: application/json header
- JSON body with customer reference, bank code, and account name

## Correctness Properties

*A property is a characteristic or behavior that should hold true across all valid executions of a system — essentially, a formal statement about what the system should do. Properties serve as the bridge between human-readable specifications and machine-verifiable correctness guarantees.*

This feature is a UI rendering and layout implementation — a single Blade template with static content, CSS styling, and Alpine.js interactivity. Property-based testing does not apply here because:

- There are no pure functions or data transformations with meaningful input variation
- Content is entirely static (hardcoded in the template)
- Behavior depends on browser rendering (CSS, DOM) rather than testable logic
- Interactive elements (Alpine.js components) are UI state toggles, not algorithmic operations

### Property 1: Brand independence — no provider names in rendered output

*For any* rendered state of the homepage (initial load, after interactions, at any viewport size), the complete HTML source SHALL NOT contain the strings "FossaPay", "Fossa Pay", "StroWallet", or "Strowallet" in any text content, attributes, comments, or metadata.

**Validates: Requirements 18.1, 18.2, 18.3, 18.4**

> Note: While this is expressed as a universal property, it is best validated via an automated HTML scan (example-based test) rather than property-based testing, since the input space (page states) is finite and small.

## Error Handling

### CDN Failure Graceful Degradation

- **Tailwind CSS failure**: HTML renders with browser defaults. Content remains readable due to semantic HTML structure. No layout-breaking inline styles are used.
- **Alpine.js failure**: Interactive elements (mobile menu, tabs, accordion, slider) become static. All content is visible in the DOM — Alpine only toggles visibility. The `x-cloak` directive is used sparingly so content doesn't disappear if Alpine fails to initialize.
- **Font Awesome failure**: Icon elements render as empty `<i>` tags. Text labels remain visible since icons are decorative, not informational.

### Clipboard API Failure

The API Example section's copy button uses `navigator.clipboard.writeText()` wrapped in a try/catch. On failure (e.g., insecure context, permission denied), the button shows an error state for 2–3 seconds via Alpine reactive state.

### Accessibility Fallbacks

- `prefers-reduced-motion: reduce` disables all CSS animations and transitions
- All images have descriptive `alt` text
- Interactive elements are keyboard-accessible (buttons, links, focusable cards)
- Color contrast meets WCAG 4.5:1 minimum for text on dark backgrounds
- FAQ accordion uses `aria-expanded` and `aria-controls` attributes

## Testing Strategy

### Why Property-Based Testing Does Not Apply

This feature is a **UI rendering and layout** implementation — a single Blade template with static content, CSS styling, and Alpine.js interactivity. There are no pure functions, data transformations, parsers, or business logic to test with property-based testing. The feature:

- Produces HTML output that is best validated visually or via snapshot tests
- Has no input space to generate (content is static)
- Relies on browser rendering behavior (CSS, DOM) not testable via PBT

### Recommended Testing Approach

**1. Manual Visual Testing**
- Verify all 15 sections render correctly at mobile (375px), tablet (768px), and desktop (1280px) breakpoints
- Verify dark theme color consistency across sections
- Verify animations play smoothly and respect `prefers-reduced-motion`

**2. Browser-Based Integration Tests (Laravel Dusk or Playwright)**
- Verify the homepage loads at `/` with HTTP 200
- Verify meta tags are present in the rendered HTML
- Verify navbar scroll behavior (backdrop blur appears on scroll)
- Verify mobile menu toggle opens/closes
- Verify FAQ accordion expands/collapses correctly
- Verify tab switching in Developer Experience section
- Verify clipboard copy button feedback
- Verify testimonial slider navigation and auto-advance
- Verify no provider names ("FossaPay", "StroWallet") appear in rendered HTML

**3. Accessibility Testing**
- Run axe-core or Lighthouse accessibility audit
- Verify keyboard navigation through all interactive elements
- Verify screen reader announces FAQ state changes
- Verify color contrast ratios meet 4.5:1 minimum

**4. Performance Testing**
- Lighthouse performance score target: 90+
- Verify no layout shifts (CLS < 0.1)
- Verify animations run at 60fps (no jank)

**5. Brand Compliance Check**
- Automated grep/search of rendered HTML source for prohibited provider names
- Verify all API examples use platform domain, not third-party domains

### Test Priority

| Priority | Test Area | Method |
|----------|-----------|--------|
| High | Brand independence (no provider names) | Automated HTML scan |
| High | Page loads without errors | HTTP integration test |
| High | Responsive layout at 3 breakpoints | Manual + screenshot comparison |
| Medium | Alpine.js interactions (menu, tabs, FAQ) | Browser automation |
| Medium | Accessibility compliance | Lighthouse + manual |
| Low | Animation smoothness | Manual visual inspection |
| Low | CDN failure graceful degradation | Manual with network throttling |
