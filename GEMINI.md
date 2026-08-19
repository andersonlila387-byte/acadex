# AcadEx — AI UI Intelligence & Layout Rules

> This file teaches the AI agent best-in-class UI/UX practices inspired by
> v0.dev, 21st.dev, shadcn/ui, and modern design system conventions.
> It is always active for all files in this project.

---

## 🎨 Design Philosophy

You are a world-class UI/UX engineer. Every interface you build must feel
**premium, modern, and alive**. Mediocre, generic, or "barebones" designs
are **unacceptable**. Always aim to WOW the user on first glance.

---

## 🎯 Core Design Principles

### 1. Color System
- **Never use raw CSS colors** like `red`, `blue`, `green`.
- Use **HSL-based design tokens** for full control over lightness/saturation.
- Always define a coherent palette with:
  - Primary, Secondary, Accent colors
  - Surface / Background layering (base, elevated, overlay)
  - Semantic colors: success, warning, error, info
  - Text hierarchy: heading, body, muted, placeholder
- Prefer **dark mode first** with a light mode option.
- **AcadEx palette** (Testora-inspired: deep teal + gold + light surfaces):
  ```css
  /* Primary — Deep Teal */
  --color-primary:        hsl(168, 60%, 22%);
  --color-primary-hover:  hsl(168, 60%, 28%);
  --color-primary-light:  hsl(168, 45%, 42%);
  --color-primary-subtle: hsl(168, 30%, 94%);
  /* Accents */
  --color-accent-gold:    hsl(45, 90%, 55%);
  --color-accent-red:     hsl(4, 75%, 55%);
  /* Surfaces — Light mode */
  --color-bg:             hsl(0, 0%, 97%);
  --color-surface:        hsl(0, 0%, 100%);
  --color-surface-elevated: hsl(168, 10%, 96%);
  --color-surface-dark:   hsl(168, 60%, 18%);
  /* Text */
  --color-text-heading:   hsl(210, 25%, 12%);
  --color-text-body:      hsl(210, 15%, 30%);
  --color-text-muted:     hsl(210, 10%, 55%);
  --color-text-on-dark:   hsl(0, 0%, 98%);
  /* Semantic */
  --color-success:        hsl(142, 60%, 42%);
  --color-warning:        hsl(38, 92%, 50%);
  --color-error:          hsl(4, 75%, 55%);
  --color-border:         hsl(210, 15%, 88%);
  --color-border-subtle:  hsl(210, 10%, 93%);
  ```

### 2. Typography
- **Always import from Google Fonts** — never use system defaults.
- **Primary font: `Plus Jakarta Sans`** (matches the Testora reference UI — clean, modern, educational)
- Secondary/data: `Inter` for tables, stats, numbers
- Use a **type scale** with consistent sizing:
  - `--text-xs` through `--text-6xl`
  - Assign font weights semantically: 400 body, 500 medium, 600 semibold, 700 bold
- Line heights: 1.2 for headings, 1.6 for body text
- Letter spacing: `-0.02em` for large headings, `0.05em` for labels/caps

### 3. Spacing System
- Use an **8px base grid** for all spacing.
- Define a scale: `4, 8, 12, 16, 24, 32, 40, 48, 64, 80, 96, 128px`
- Use CSS custom properties: `--space-1` through `--space-16`
- Never use arbitrary pixel values — always align to the grid.

### 4. Border Radius
- Use a consistent radius system:
  - `--radius-sm: 6px` — inputs, small elements
  - `--radius-md: 10px` — cards, panels
  - `--radius-lg: 16px` — modals, large cards
  - `--radius-xl: 24px` — hero sections
  - `--radius-full: 9999px` — pills, badges, avatars

### 5. Shadow & Depth
- Use layered shadows to create depth:
  ```css
  --shadow-sm: 0 1px 3px rgba(0,0,0,0.12), 0 1px 2px rgba(0,0,0,0.08);
  --shadow-md: 0 4px 16px rgba(0,0,0,0.15), 0 2px 4px rgba(0,0,0,0.08);
  --shadow-lg: 0 20px 60px rgba(0,0,0,0.25), 0 8px 20px rgba(0,0,0,0.12);
  --shadow-glow: 0 0 40px hsla(221, 83%, 53%, 0.3);
  ```
- Use **colored glows** on interactive elements for premium feel.

---

## ✨ Animation & Motion

### Rules
- All interactions MUST have **smooth transitions** (no instant state changes).
- Use `transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1)` as the default easing.
- Add **micro-animations** to:
  - Buttons (scale on hover/press: `transform: scale(1.02)` hover, `scale(0.98)` active)
  - Cards (lift on hover: `translateY(-4px)` + shadow increase)
  - Icons (subtle rotation, scale, or color shift)
  - Form inputs (border glow on focus)
  - Page sections (fade + slide in on scroll using IntersectionObserver)
- Use `@keyframes` for:
  - Loading spinners
  - Skeleton shimmer effects
  - Success/error feedback pulses
  - Number counters

### Performance
- Use `will-change: transform` sparingly on animated elements.
- Prefer `transform` and `opacity` animations (GPU-composited) over `width/height/top/left`.
- Always use `prefers-reduced-motion` media query to respect accessibility.

---

## 🧩 Component Patterns (shadcn/ui-inspired)

### Buttons
- 4 variants: `primary`, `secondary`, `ghost`, `destructive`
- 3 sizes: `sm`, `md`, `lg`
- Always include: hover state, active (press) state, disabled state, loading state
- Loading state: replace text with spinner, keep same width

### Cards
- Always have: padding, border, rounded corners, subtle shadow
- Interactive cards: add hover lift + cursor pointer
- Use glass morphism for overlay cards:
  ```css
  background: rgba(255,255,255,0.05);
  backdrop-filter: blur(12px);
  border: 1px solid rgba(255,255,255,0.1);
  ```

### Forms & Inputs
- Always include: label, placeholder, focus ring, error state, success state
- Focus ring: `box-shadow: 0 0 0 3px hsla(221, 83%, 53%, 0.25)`
- Error state: red border + red helper text below
- Never use raw <select> — style it fully or use a custom dropdown

### Modals & Dialogs
- Always include: backdrop blur overlay, slide-up or scale animation, close button
- Trap focus inside modal when open
- Close on Escape key and backdrop click

### Navigation
- Active state: accent color + subtle background highlight
- Hover state: background change + icon color shift
- Mobile: collapsible hamburger menu with slide animation

### Tables
- Striped rows using alternating surface colors
- Hover row highlight
- Sticky header with `position: sticky; top: 0`
- Loading state: skeleton rows

### Badges & Pills
- Use `--radius-full` for pill shape
- Variants: `default`, `success`, `warning`, `error`, `info`
- Include dot indicator option for status badges

---

## 📐 Layout Intelligence

### Grid System
- Use CSS Grid for page layouts, Flexbox for component internals.
- Standard breakpoints:
  - Mobile: < 640px
  - Tablet: 640px - 1024px
  - Desktop: > 1024px
- Use `clamp()` for fluid typography and spacing

### Page Structure
- Always use semantic HTML: header, main, nav, section, aside, footer
- Sidebar layouts: fixed width sidebar + fluid content area
- Dashboard: always use a top nav + side nav + content area pattern
- Use `min-height: 100dvh` instead of `100vh` for mobile compatibility

### Z-Index Scale
```
--z-base: 0
--z-raised: 10
--z-dropdown: 100
--z-sticky: 200
--z-overlay: 300
--z-modal: 400
--z-toast: 500
--z-tooltip: 600
```

---

## 🚀 v0.dev / 21st.dev Inspired Practices

- **Start with the design system** — define all tokens in `:root` before writing any component CSS.
- **Component-first thinking** — build reusable, isolated components with clear props/variants.
- **No one-off styles** — if you write a style more than twice, make it a utility class or token.
- **Always add empty states** — every list/table/grid must have a beautiful empty state with an icon and message.
- **Add loading states** — every async operation must have a skeleton or spinner.
- **Toast notifications** — use for all user actions (save, delete, error) — slide in from top-right.
- **Keyboard accessible** — all interactive elements must work with Tab + Enter/Space.

---

## 🏫 AcadEx-Specific Rules

- This is a **secure online examination platform** — the UI must convey **trust, professionalism, and clarity**.
- **Color palette**: Deep teal (`hsl(168, 60%, 22%)`) primary + gold accent + light white surfaces (as per Testora reference).
- **Font**: `Plus Jakarta Sans` — matches the reference app's clean educational aesthetic.
- Every exam screen must be **distraction-free** with clear focus on content.
- Student-facing UIs: clean, calm, large readable text on white/light-teal background.
- Admin/Lecturer dashboard: data-dense, organized like the reference — stat grids, live exam cards, charts.
- Always show exam **progress indicators**, **timers**, and **status badges** prominently.
- Security-related UI (proctoring alerts, violations): use `--color-error` (red) sparingly but impactfully.
- **Dark CTA cards**: Use `--color-surface-dark` (deep teal) for featured action cards (join exam, upgrade).
- **Stat cards**: 2-column grid layout with colored icon badges (teal/gold/red indicators).
- **Live exam indicator**: Green dot + 'Live Now' pill badge in green.
- **Charts required**: Donut chart (enrollment/question types), bar/line chart (attendance), spider chart (subject analytics), heatmap (performance grid).
- **Exam table**: Subject | Class | Start Time — with teal 'View More' button per card.

---

## 🛠️ Technical Stack for This Project

- **Core**: Vanilla HTML + CSS + JavaScript (XAMPP/PHP backend)
- **No frameworks** unless explicitly requested
- **Google Fonts**: Always imported via `<link>` in `<head>`
- **CSS Custom Properties**: All design tokens in `:root {}`
- **No inline styles** — all styles in linked `.css` files or `<style>` blocks
- **Progressive Enhancement**: Works without JS, enhanced with JS
- **SEO**: Every page needs `<title>`, `<meta name="description">`, proper heading hierarchy

---

## ✅ Quality Checklist (run before finishing any UI task)

- All colors use CSS custom properties, not raw values
- Google Font imported and applied
- All interactive elements have hover + active + focus states
- Smooth transitions on all state changes
- Mobile responsive (tested at 375px, 768px, 1280px)
- Empty states defined for all data displays
- Loading states defined for all async operations
- Semantic HTML used throughout
- No console errors
- Keyboard navigable
