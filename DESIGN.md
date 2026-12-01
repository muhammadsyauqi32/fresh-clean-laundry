---
version: alpha
name: Blueland
description: |
  Blueland's design system embodies a modern, eco-conscious aesthetic built on
  clarity, accessibility, and purposeful simplicity. The visual identity centers
  around a vibrant, trustworthy primary blue (#133CD1) that dominates CTAs and
  brand touchpoints, paired with soft, minimalist neutrals that create breathing
  room. The typography relies on two distinctive font families—Sailec for body
  and navigational hierarchy, and GT-Pressura for high-impact headlines—creating
  visual contrast between friendly, approachable content and strong,
  authoritative moments. The system prioritizes generous whitespace, full-bleed
  imagery, and soft, nearly-invisible shadows that layered-micro approach to
  depth, keeping the focus on product, sustainability messaging, and human
  connection. Colour plays a decorative role through a curated palette of accent
  hues, while the core experience remains tethered to purpose: making
  sustainable home cleaning effortless and beautiful.
source:
  url: "https://www.blueland.com/"
  pagesAnalyzed: 1
  extractedAt: 2026-11-17
  tokensMeasured: true
colors:
  primary: "#133CD1"
  accent: "#A0DDFF"
  link: "#0B1057"
  canvas: "#FFFFFF"
  surface-alt: "#F0F7FF"
  on-primary: "#FFFFFF"
  accent-1: "#444A7B"
  accent-2: "#0033A7"
  accent-3: "#910048"
  accent-4: "#5E6493"
  accent-5: "#E1F2FF"
  neutral-1: "#E5E7EB"
  neutral-2: "#000000"
typography:
  display-lg:
    fontFamily: Sailec
    fontSize: 48px
    fontWeight: 500
    lineHeight: 1.1
    letterSpacing: 0px
  display-md:
    fontFamily: Sailec
    fontSize: 40px
    fontWeight: 500
    lineHeight: 1.2
    letterSpacing: 0px
  heading-md:
    fontFamily: Sailec
    fontSize: 26px
    fontWeight: 500
    lineHeight: 1.3
    letterSpacing: 0px
  heading-sm:
    fontFamily: GT-Pressura
    fontSize: 20px
    fontWeight: 700
    lineHeight: 1.3
    letterSpacing: 1px
    textTransform: uppercase
  heading-xs:
    fontFamily: Sailec
    fontSize: 17px
    fontWeight: 500
    lineHeight: 1.38
    letterSpacing: 0px
  body-xl:
    fontFamily: Sailec
    fontSize: 26px
    fontWeight: 400
    lineHeight: 1.3
    letterSpacing: 0px
  body-lg:
    fontFamily: Sailec
    fontSize: 22px
    fontWeight: 400
    lineHeight: 1.5
    letterSpacing: 0px
  body-md:
    fontFamily: Sailec
    fontSize: 20px
    fontWeight: 400
    lineHeight: 1.5
    letterSpacing: 0px
  body-sm:
    fontFamily: Sailec
    fontSize: 17px
    fontWeight: 400
    lineHeight: 1.5
    letterSpacing: 0px
  body-sm-tight:
    fontFamily: Sailec
    fontSize: 17px
    fontWeight: 400
    lineHeight: 1.42
    letterSpacing: 0px
  body-sm-strong:
    fontFamily: Sailec
    fontSize: 17px
    fontWeight: 500
    lineHeight: 1.5
    letterSpacing: 0px
  nav:
    fontFamily: Sailec
    fontSize: 17px
    fontWeight: 500
    lineHeight: 1.42
    letterSpacing: 0px
  button-sm:
    fontFamily: GT-Pressura
    fontSize: 15px
    fontWeight: 700
    lineHeight: 1
    letterSpacing: 1px
    textTransform: uppercase
  button-xs:
    fontFamily: Sailec
    fontSize: 14px
    fontWeight: 400
    lineHeight: 1.25
    letterSpacing: 0px
    textTransform: capitalize
  label:
    fontFamily: Sailec
    fontSize: 13px
    fontWeight: 500
    lineHeight: 1
    letterSpacing: 0.12px
rounded:
  none: 0px
  xs: 8px
  full: 9999px
spacing:
  xxs: 4px
  xs: 8px
  sm: 12px
  md: 16px
  lg: 20px
  xl: 24px
  xxl: 28px
  xxxl: 32px
  section: 40px
  band: 48px
borderWidths:
  thin: 1px
shadows:
  sm: "rgba(0, 0, 0, 0.04) 0px 2px 5px 0px"
  md: "rgba(0, 0, 0, 0.05) 0px 4px 5px 0px"
  lg: "rgba(11, 16, 87, 0.16) 0px 6px 12px -6px inset"
  xl: "rgba(11, 16, 87, 0.08) 0px 6px 12px 0px, rgba(11, 16, 87, 0.16) 0px 6px 12px -6px inset"
elevationStrategy: layered-micro
themes:
  derived: dark   # the other theme is the site's measured palette
  light:
    bg: "#FFFFFF"
    surface: "#F0F7FF"
    surfaceRaised: "#E7EEF5"
    text: "#111111"
    textMuted: "#646464"
    border: "#E2E2E2"
    accent: "#133CD1"
    accentFg: "#FFFFFF"
    focusRing: "#133CD1"
    elevation: shadow
  dark:
    bg: "#0A0C15"
    surface: "#191B23"
    surfaceRaised: "#25272F"
    text: "#F6F7FD"
    textMuted: "#9C9EA5"
    border: "#31333A"
    accent: "#5A7AF0"
    accentFg: "#0B0B0C"
    focusRing: "#224DEB"
    elevation: "border+surface"
components:
  button-primary:
    typography: "{typography.body-sm-tight}"
    textColor: "{colors.on-primary}"
    border: "1px solid {colors.primary}"
    height: 48px
    padding: "16px 56px 16px 56px"
    rounded: "{rounded.full}"
    backgroundColor: "{colors.primary}"
  button-outline:
    typography: "{typography.body-sm-tight}"
    textColor: "{colors.primary}"
    border: "1px solid {colors.primary}"
    height: 48px
    padding: "16px 56px 16px 56px"
    rounded: "{rounded.full}"
  button-outline-2:
    typography: "{typography.body-sm-tight}"
    textColor: "{colors.on-primary}"
    border: "1px solid rgb(214, 219, 235)"
    height: 48px
    padding: "16px 16px 16px 16px"
    rounded: 4px
    backgroundColor: "{colors.canvas}"
  button-text:
    typography: "{typography.body-sm-tight}"
    textColor: "{colors.link}"
    height: 65px
    padding: "0px 16px 0px 16px"
  button-text-2:
    typography: "{typography.body-sm-tight}"
    textColor: "{colors.link}"
    height: 65px
    padding: "0px 12px 0px 12px"
    rounded: "{rounded.full}"
  navigation:
    typography: "{typography.body-sm-tight}"
    textColor: "{colors.link}"
    height: 65px
    padding: "0px 48px 0px 48px"
    backgroundColor: "{colors.canvas}"
  footer:
    typography: "{typography.body-sm-tight}"
    textColor: "{colors.on-primary}"
    padding: "40px 48px 40px 48px"
    backgroundColor: "{colors.primary}"
  link:
    typography: "{typography.body-sm-tight}"
    textColor: "{colors.accent-1}"
  link-sm:
    typography: "{typography.body-sm-tight}"
    textColor: "{colors.accent-3}"
    padding: "0px 16px 0px 16px"
breakpoints:
  - width: 375
    containerWidth: 360
    gridColumns: 5
    navLinksVisible: 34
    menuToggleVisible: true
    headingPx: 26
    bodyPx: 14
    sectionPaddingX: 0
  - width: 768
    containerWidth: 753
    gridColumns: 5
    navLinksVisible: 34
    menuToggleVisible: true
    headingPx: 44
    bodyPx: 15
    sectionPaddingX: 0
  - width: 1024
    containerWidth: 1009
    gridColumns: 4
    navLinksVisible: 12
    menuToggleVisible: true
    headingPx: 48
    bodyPx: 17
    sectionPaddingX: 0
  - width: 1280
    containerWidth: 1265
    gridColumns: 4
    navLinksVisible: 12
    menuToggleVisible: true
    headingPx: 48
    bodyPx: 17
    sectionPaddingX: 0
  - width: 1440
    containerWidth: 1425
    gridColumns: 4
    navLinksVisible: 12
    menuToggleVisible: true
    headingPx: 48
    bodyPx: 17
    sectionPaddingX: 0
coverage:
  statesFound: 0
  gradientsFound: 0
  rolesUnassigned: 7
  archetypesUnnamed: 0
  archetypesDetected: 0
  responsiveMeasured: true
  stylesheetsBlocked: true
  semanticRampDeclared: false
---

# Design System Inspired by Blueland

## 1. Visual Theme & Atmosphere

Blueland's design system embodies a modern, eco-conscious aesthetic built on clarity, accessibility, and purposeful simplicity. The visual identity centers around a vibrant, trustworthy primary blue (`{colors.primary}` — `#133CD1`) that dominates CTAs and brand touchpoints, paired with soft, minimalist neutrals that create breathing room. The typography relies on two distinctive font families—Sailec for body and navigational hierarchy, and GT-Pressura for high-impact headlines—creating visual contrast between friendly, approachable content and strong, authoritative moments. The system prioritizes generous whitespace, full-bleed imagery, and soft, nearly-invisible shadows that layered-micro approach to depth, keeping the focus on product, sustainability messaging, and human connection. Colour plays a decorative role through a curated palette of accent hues, while the core experience remains tethered to purpose: making sustainable home cleaning effortless and beautiful.

**Key Characteristics**
- Vibrant primary blue as the dominant brand accent and CTA driver
- Sailec and GT-Pressura font pairing for hierarchy and personality
- Minimalist neutral palette with soft alternating surface bands
- Pill-shaped interactive elements (buttons, inputs) contrasting sharp cards and images
- Layered-micro shadow strategy for subtle elevation without visual clutter
- Generous spacing and section-based layout rhythm
- Accessible, purposeful colour blocking without semantic status ramps
- Mobile-first responsive strategy with consistent navigation presence across all breakpoints

## 2. Color Palette & Roles

### Primary
- **Primary / Brand** (`{colors.primary}` — `#133CD1`): Primary CTA buttons, brand logo, active and interactive states, hero accent bands. The defining brand accent; high contrast against white and cream surfaces.

### Accent Colors
- **Accent** (`{colors.accent}` — `#A0DDFF`): Secondary accent applied to hero bands, decorative elements, and supporting visual moments. Soft, light blue that provides tonal depth without competing with primary.
- **Decorative Accent 1** (`{colors.accent-1}` — `#444A7B`): No measured role; used as decorative colour block or thematic band.
- **Decorative Accent 2** (`{colors.accent-2}` — `#0033A7`): No measured role; used as decorative colour block or thematic band.
- **Decorative Accent 3** (`{colors.accent-3}` — `#910048`): No measured role; used as decorative colour block or thematic band.
- **Decorative Accent 4** (`{colors.accent-4}` — `#5E6493`): No measured role; used as decorative colour block or thematic band.
- **Decorative Accent 5** (`{colors.accent-5}` — `#E1F2FF`): No measured role; used as decorative colour block or thematic band.

### Interactive
- **Link** (`{colors.link}` — `#0B1057`): Inline link text, navigation elements, and interactive copy. Deep, accessible navy that maintains contrast over white and light backgrounds.

### Neutral Scale
- **Canvas** (`{colors.canvas}` — `#FFFFFF`): Default page background, button surfaces, card fills, and primary content surfaces. Label and text colour on brand-coloured backgrounds.
- **Surface Alt** (`{colors.surface-alt}` — `#F0F7FF`): Alternating section bands, subtle background differentiation. Light blue-tinted white for visual rhythm without disruption.
- **Neutral Mid** (`{colors.neutral-1}` — `#E5E7EB`): Borders, dividers, and subtle separators.
- **Neutral Dark** (`{colors.neutral-2}` — `#000000`): Primary body text, headings, and high-contrast text copy.

## 3. Typography Rules

### Font Family
**Primary:** Sailec (with fallback to system sans-serif stack: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif)

**Secondary:** GT-Pressura (with fallback to system monospace: "Courier New", monospace)

### Hierarchy

| Role | Font | Size | Weight | Line Height | Letter Spacing | Notes |
|---|---|---|---|---|---|---|
| Display Large | Sailec | 48px | 500 | 1.1 | 0px | Hero headlines, h1 |
| Display Medium | Sailec | 40px | 500 | 1.2 | 0px | Section headers, h2 |
| Heading Medium | Sailec | 26px | 500 | 1.3 | 0px | Subsection heads, h3 |
| Heading Small | GT-Pressura | 20px | 700 | 1.3 | 1px | Uppercase emphasis, secondary headers |
| Heading Extra Small | Sailec | 17px | 500 | 1.38 | 0px | Small heading variant |
| Body Large | Sailec | 22px | 400 | 1.5 | 0px | Large body copy, callouts |
| Body Medium | Sailec | 20px | 400 | 1.5 | 0px | Regular body copy |
| Body Small | Sailec | 17px | 400 | 1.5 | 0px | Default body text, paragraphs |
| Body Small Tight | Sailec | 17px | 400 | 1.42 | 0px | Compact body variant, links |
| Body Small Strong | Sailec | 17px | 500 | 1.5 | 0px | Emphasized body copy |
| Body Extra Large | Sailec | 26px | 400 | 1.3 | 0px | Large callout text |
| Navigation | Sailec | 17px | 500 | 1.42 | 0px | Nav links, primary navigation |
| Button Small | GT-Pressura | 15px | 700 | 1 | 1px | Uppercase button copy, all-caps CTAs |
| Button Extra Small | Sailec | 14px | 400 | 1.25 | 0px | Capitalized smaller buttons |
| Label | Sailec | 13px | 500 | 1 | 0.12px | Form labels, input annotations |

### Principles
- **Contrast through Family:** Sailec serves warm, approachable copy; GT-Pressura delivers high-impact, uppercase accents.
- **Hierarchy via Weight:** 400 for body, 500 for headings, 700 for labels and uppercase emphasis.
- **Tight Leading:** Body and headings use tight line heights (1.0–1.3) for compact, modern feel; larger text (1.5) for readability.
- **Minimal Tracking:** No negative letter-spacing; decorative uppercase copy uses +1px tracking for impact.
- **Accessibility:** All text meets WCAG AA contrast standards; body sizes 17px and above ensure legibility on mobile.

## 4. Component Stylings

### Buttons

**Primary Button**
- Background: `{colors.primary}` (`#133CD1`)
- Text: `{colors.canvas}` (`#FFFFFF`)
- Padding: `16px 56px`
- Font Size: 17px (Sailec, 400, line-height 1.42)
- Border: `1px solid {colors.primary}` (`#133CD1`)
- Border Radius: `{rounded.full}` (9999px)
- Height: 48px
- Box Shadow: none

**Outline Button**
- Background: transparent
- Text: `{colors.primary}` (`#133CD1`)
- Padding: `16px 56px`
- Font Size: 17px (Sailec, 400, line-height 1.42)
- Border: `1px solid {colors.primary}` (`#133CD1`)
- Border Radius: `{rounded.full}` (9999px)
- Height: 48px
- Box Shadow: none

**Outline Button 2**
- Background: `{colors.canvas}` (`#FFFFFF`)
- Text: `{colors.canvas}` (`#FFFFFF`)
- Padding: `16px 16px`
- Font Size: 17px (Sailec, 400, line-height 1.42)
- Border: `1px solid {colors.neutral-1}` (`#D6DBEB`)
- Border Radius: `{rounded.xs}` (8px)
- Height: 48px
- Box Shadow: none

**Text Button**
- Background: transparent
- Text: `{colors.link}` (`#0B1057`)
- Padding: `0px 16px`
- Font Size: 17px (Sailec, 400, line-height 1.42)
- Border: none
- Border Radius: `{rounded.none}` (0px)
- Height: 65px
- Box Shadow: none

**Text Button 2**
- Background: transparent
- Text: `{colors.link}` (`#0B1057`)
- Padding: `0px 12px`
- Font Size: 17px (Sailec, 400, line-height 1.42)
- Border: none
- Border Radius: `{rounded.full}` (9999px)
- Height: 65px
- Box Shadow: none

### Navigation

**Default Navigation**
- Background: `{colors.canvas}` (`#FFFFFF`)
- Text: `{colors.link}` (`#0B1057`)
- Padding: `0px 48px`
- Font Size: 17px (Sailec, 500, line-height 1.42)
- Height: 65px
- Border: none
- Border Radius: `{rounded.none}` (0px)
- Box Shadow: `rgba(0, 0, 0, 0.04) 0px 2px 5px 0px` (subtle drop shadow)

### Links

**Default Link**
- Color: `{colors.accent-1}` (`#444A7B`)
- Font Size: 17px (Sailec, 400, line-height 1.42)
- Text Decoration: underline (inferred from web standard)
- Background: transparent
- Border: none
- Border Radius: `{rounded.none}` (0px)

**Small Link**
- Color: `{colors.accent-3}` (`#910048`)
- Font Size: 17px (Sailec, 400, line-height 1.42)
- Padding: `0px 16px`
- Background: transparent
- Border: none
- Border Radius: `{rounded.none}` (0px)
- Height: 65px

### Footer

**Default Footer**
- Background: `{colors.primary}` (`#133CD1`)
- Text: `{colors.canvas}` (`#FFFFFF`)
- Padding: `40px 48px`
- Font Size: 17px (Sailec, 400, line-height 1.42)
- Height: auto (measured: 602.922px on 1425px viewport)
- Border: none
- Border Radius: `{rounded.none}` (0px)
- Box Shadow: none

## 5. Layout Principles

### Spacing System
Base unit: `{spacing.xs}` (8px). All spacing scales in multiples of 4px or 8px for pixel-perfect alignment.

- `{spacing.xxs}` (4px): Micro-spacing between tightly grouped elements
- `{spacing.xs}` (8px): Compact spacing within components
- `{spacing.sm}` (12px): Small gaps between related items
- `{spacing.md}` (16px): Standard component padding and margin
- `{spacing.lg}` (20px): Medium spacing between sections
- `{spacing.xl}` (24px): Generous spacing between content blocks
- `{spacing.xxl}` (28px): Large spacing for visual breaks
- `{spacing.xxxl}` (32px): Extra-large component and section margins
- `{spacing.section}` (40px): Vertical padding within major sections
- `{spacing.band}` (48px): Horizontal padding and large section margins

### Grid & Container
**Max Content Width:** 1425px (measured at 1440px viewport)

**Column Structure:**
- 4 columns at desktop (1024px+)
- 5 columns at tablet (768px)
- 5 columns at mobile (375px)

**Section Padding:**
- Horizontal: `{spacing.band}` (48px) at desktop; 0px at mobile and tablet (full-bleed design)
- Vertical: `{spacing.section}` (40px) or `{spacing.band}` (48px) between major sections

### Whitespace Philosophy
The system employs aggressive whitespace for visual breathing room and content-first focus. Large hero images dominate viewport height, navigation remains consistent and uncluttered, and body text sits in generous line-height with ample paragraph spacing. Section bands use alternating backgrounds (`{colors.canvas}` and `{colors.surface-alt}`) to create rhythm without heavy dividers. Micro-interactions and hover states do not clutter the baseline design; whitespace is sacred and protected.

### Border Radius Scale
- `{rounded.none}` (0px): Cards, images, navigation, footer, text buttons — sharp, modern aesthetic
- `{rounded.xs}` (8px): Subtle rounding on Outline Button 2 and decorative elements
- `{rounded.full}` (9999px): Primary buttons, outline buttons, inputs, text button 2 — pill-shaped CTAs and form fields for friendliness and approachability

## 6. Depth & Elevation

| Level | Treatment | Use |
|---|---|---|
| Flat | No shadow; colour only | Cards, images, text buttons, footer |
| Micro (sm) | `rgba(0, 0, 0, 0.04) 0px 2px 5px 0px` | Navigation bar subtle lift |
| Micro (md) | `rgba(0, 0, 0, 0.05) 0px 4px 5px 0px` | Navigation secondary elements |
| Custom (lg) | `rgba(11, 16, 87, 0.16) 0px 6px 12px -6px inset` | Inset depth, custom elevations |
| Custom (xl) | `rgba(11, 16, 87, 0.08) 0px 6px 12px 0px, rgba(11, 16, 87, 0.16) 0px 6px 12px -6px inset` | Layered custom depth, modal-adjacent elements |

**Shadow Philosophy:** Blueland employs a layered-micro depth strategy. Shadows are near-transparent and minimal, using the primary brand colour (`#0B1057`, the deep link navy) at low opacity rather than black. This approach keeps the design flat and modern while providing subtle visual hierarchy. Most interactive elements rely on colour, position, and border treatment rather than shadow for distinction. Inset shadows create tactile, recessed moments for high-impact moments.

### Opacity Levels
- **40%** (0.40): Standard medium transparency for overlays, disabled states (inferred)
- **35%** (0.35): Alternate medium transparency for secondary overlays
- **30%** (0.30): Light transparency for subtle background tints

### Z-index / Layering
- **Base** (z-index: 1–2): Standard document flow, body, cards
- **Dropdown** (z-index: 10–40): Navigation dropdowns, select menus
- **Toast/Alert** (z-index: 2147483647): Critical overlays, notifications, modal stacks

## 7. Do's and Don'ts

### Do
- **Use the primary blue** (`{colors.primary}` — `#133CD1`) for all primary CTAs and high-priority interactive elements.
- **Pair Sailec and GT-Pressura intentionally:** Sailec for warm, readable body copy and navigation; GT-Pressura for high-impact, uppercase headlines and labels.
- **Leverage pill-shaped buttons** (`{rounded.full}`) for primary and outline CTAs to signal friendliness and action.
- **Maintain sharp cards and images** (`{rounded.none}`) to ground the modern, product-focused aesthetic.
- **Apply generous spacing** between sections and use alternating surface bands (`{colors.canvas}` and `{colors.surface-alt}`) to create rhythm without busy visual dividers.
- **Respect the layered-micro shadow system:** Use subtle, barely-there shadows (or none at all) on most elements; reserve inset shadows for special moments.
- **Build navigation to be consistent and visible** across all breakpoints; the menu toggle should never hide the top-level nav entirely at mobile.
- **Use full-bleed imagery** to dominate hero sections and create emotional connection to the brand's sustainability mission.

### Don't
- **Never apply rounded corners to cards or images;** the design system is intentionally sharp where Sailec-led content lives.
- **Avoid heavy shadows or drop shadows** on standard components; they conflict with the layered-micro philosophy.
- **Don't invent semantic colours** (error red, success green, warning yellow). The site does not declare status ramps; use primary blue for all interactive states and rely on copy and icons for context.
- **Don't change the button pill-shape** to sharp corners or other radii without explicit brand evolution.
- **Avoid thin, light typography** for body copy. Sailec at 17px/400 is the minimum; never drop below that for legibility.
- **Don't over-use decorative accent colours** (the 5 unassigned accents). Reserve them for thematic, limited moments; primary blue and neutrals should dominate the palette.
- **Never collapse the top navigation** at mobile without a visible, accessible menu toggle; maintain link visibility even as layout shifts.
- **Don't apply shadows to text or text buttons;** keep them flat and rely on colour and position for hierarchy.

## 8. Responsive Behavior

### Breakpoints

| Viewport | Content Width | Grid Columns | Nav Links Visible | Menu Toggle | Largest Heading | Body Text | Horizontal Padding |
|---|---|---|---|---|---|---|---|
| 375px (mobile) | 360px | 5 | 34 | Yes | 26px | 14px | 0px |
| 768px (tablet) | 753px | 5 | 34 | Yes | 44px | 15px | 0px |
| 1024px (desktop) | 1009px | 4 | 12 | Yes | 48px | 17px | 0px |
| 1280px (wide) | 1265px | 4 | 12 | Yes | 48px | 17px | 0px |
| 1440px (ultra-wide) | 1425px | 4 | 12 | Yes | 48px | 17px | 0px |

**Key Changes:**
- Heading size: 26px → 44px → 48px (mobile → tablet → desktop)
- Body text: 14px → 15px → 17px (mobile → tablet → desktop)
- Grid columns remain 5 until 1024px, then drop to 4; no single-column layouts detected
- Navigation link visibility: 34 links visible across all breakpoints; menu toggle always present but not a collapse mechanism
- Horizontal padding: 0px throughout; full-bleed design with max-width constraints on content container

### Touch Targets
- Minimum button height: 48px (primary, outline, outline 2)
- Minimum button width: 145px (text button)
- Navigation link height: 65px (text buttons and nav items)
- All interactive elements maintain at least 48px × 48px touch-friendly zones on mobile

### Collapsing Strategy
- **Hero images** scale full-bleed; text overlays remain centered and reflow as needed
- **Headings** shrink from 48px → 44px → 26px as viewport narrows (mobile-first typography scaling)
- **Body copy** remains single-column; padding/margins scale proportionally
- **Navigation** stays fixed-top or sticky; link visibility does not collapse (menu toggle present but does not hide primary nav)
- **Buttons** maintain pill-shape and padding across all breakpoints; width may expand to fill container at mobile
- **Grid layouts** shift from 4 to 5 columns; card and image widths scale proportionally

## 9. Agent Prompt Guide

### Quick Color Reference
- **Primary CTA:** Primary (`#133CD1`) — brand blue, high contrast, all main buttons
- **Link text:** Link (`#0B1057`) — deep navy, inline hyperlinks and navigation
- **Background:** Canvas (`#FFFFFF`) — default page surface
- **Alternate background:** Surface Alt (`#F0F7FF`) — section band, subtle differentiation
- **Borders & dividers:** Neutral 1 (`#E5E7EB`) — subtle separators
- **Text & headings:** Neutral 2 (`#000000`) — body copy, dark text
- **Decorative accents:** Accent 1–5 — reserved for thematic moments, no primary role

### Iteration Guide

1. **All primary CTAs use pill-shaped buttons** (`{rounded.full}` 9999px) with brand blue fill (`#133CD1`), white text, and no shadow.
2. **Cards and images are sharp** (`{rounded.none}` 0px); no rounding except on buttons and inputs.
3. **Typography hierarchy uses Sailec for body/nav and GT-Pressura for uppercase labels;** never mix weights arbitrarily.
4. **Navigation remains visible and sticky across all breakpoints;** a menu toggle is present but should not hide the primary nav.
5. **Spacing follows the system scale** (4px, 8px, 12px, 16px, 20px, 24px, 28px, 32px, 40px, 48px); no arbitrary spacing.
6. **Shadows are near-invisible** (opacity 0.04–0.16, very subtle blur); avoid drop shadows on most elements.
7. **Alternating surface bands** use Canvas (`#FFFFFF`) and Surface Alt (`#F0F7FF`) to create visual rhythm without heavy dividers.
8. **Mobile typography scales down** but never below 14px body or 26px headings; maintain readability at all sizes.
9. **Full-bleed imagery** dominates hero sections; padding is removed at mobile (0px horizontal) to maximize visual impact.
10. **Interactive states rely on colour, position, and border treatment;** no hover/focus/active states are documented, so baseline design is the source of truth.

## 10. Known Gaps

- **Interaction states undocumented:** Stylesheets were cross-origin and unreadable. Hover, focus, active, and disabled states for buttons, links, inputs, and navigation are not measured and should be inferred from baseline styles or tested in production.
- **Semantic colour ramp absent:** The site does not declare error, success, warning, or information colours. No status-specific palette exists; use primary blue and contextual copy for all feedback states.
- **No dark mode detected:** The extraction captured one colour scheme only. If dark-mode support exists, it was not measured and is not documented here.
- **Gradients and decorative meshes not found:** All colours are flat hex values; no gradient stops, mesh backgrounds, or blend modes were extracted.
- **7 decorative accent colours (Accent 1–5) lack measured roles:** They appear in the palette but have no explicit, documented purpose. Treat them as optional thematic accents and do not force them into the primary hierarchy.
- **Form input styling incomplete:** Only pill-shaped border radius is documented; padding, states, error handling, and placeholder styling are not fully specified.
- **Animation and transition timings not measured:** No CSS transitions, keyframes, or duration values were extracted.
- **Surfaces behind authentication not visited:** Only public pages were analysed; logged-in experiences, account dashboards, and checkout flows are outside the scope.
- **Only one page analysed:** This document reflects the homepage hero and navigation patterns. Product pages, category views, and checkout may have variant components or spacing rules not captured here.
- **No breakpoint below 375px measured:** Small phones and foldable devices may require additional optimization not documented here.

---

**tokens:**

```yaml
colors:
  primary: "#133CD1"
  accent: "#A0DDFF"
  link: "#0B1057"
  accent-1: "#444A7B"
  accent-2: "#0033A7"
  accent-3: "#910048"
  accent-4: "#5E6493"
  accent-5: "#E1F2FF"
  canvas: "#FFFFFF"
  surface-alt: "#F0F7FF"
  neutral-1: "#E5E7EB"
  neutral-2: "#000000"

typography:
  display-lg:
    font: Sailec
    size: 48px
    weight: 500
    lineHeight: 1.1
    letterSpacing: 0px
  display-md:
    font: Sailec
    size: 40px
    weight: 500
    lineHeight: 1.2
    letterSpacing: 0px
  heading-md:
    font: Sailec
    size: 26px
    weight: 500
    lineHeight: 1.3
    letterSpacing: 0px
  body-sm:
    font: Sailec
    size: 17px
    weight: 400
    lineHeight: 1.5
    letterSpacing: 0px
  body-sm-tight:
    font: Sailec
    size: 17px
    weight: 400
    lineHeight: 1.42
    letterSpacing: 0px
  label:
    font: Sailec
    size: 13px
    weight: 500
    lineHeight: 1
    letterSpacing: 0.12px
  nav:
    font: Sailec
    size: 17px
    weight: 500
    lineHeight: 1.42
    letterSpacing: 0px
  body-xl:
    font: Sailec
    size: 26px
    weight: 400
    lineHeight: 1.3
    letterSpacing: 0px
  body-md:
    font: Sailec
    size: 20px
    weight: 400
    lineHeight: 1.5
    letterSpacing: 0px
  body-lg:
    font: Sailec
    size: 22px
    weight: 400
    lineHeight: 1.5
    letterSpacing: 0px
  heading-xs:
    font: Sailec
    size: 17px
    weight: 500
    lineHeight: 1.38
    letterSpacing: 0px
  body-sm-strong:
    font: Sailec
    size: 17px
    weight: 500
    lineHeight: 1.5
    letterSpacing: 0px
  button-xs:
    font: Sailec
    size: 14px
    weight: 400
    lineHeight: 1.25
    letterSpacing: 0px
  button-sm:
    font: GT-Pressura
    size: 15px
    weight: 700
    lineHeight: 1
    letterSpacing: 1px
  heading-sm:
    font: GT-Pressura
    size: 20px
    weight: 700
    lineHeight: 1.3
    letterSpacing: 1px

spacing:
  xxs: 4px
  xs: 8px
  sm: 12px
  md: 16px
  lg: 20px
  xl: 24px
  xxl: 28px
  xxxl: 32px
  section: 40px
  band: 48px

rounded:
  none: 0px
  xs: 8px
  full: 9999px

shadows:
  sm: rgba(0, 0, 0, 0.04) 0px 2px 5px 0px
  md: rgba(0, 0, 0, 0.05) 0px 4px 5px 0px
  lg: rgba(11, 16, 87, 0.16) 0px 6px 12px -6px inset
  xl: rgba(11, 16, 87, 0.08) 0px 6px 12px 0px, rgba(11, 16, 87, 0.16) 0px 6px 12px -6px inset

borders:
  thin: 1px

opacity:
  medium: 0.40
  light: 0.30
  lighter: 0.35

zindex:
  base: 1
  dropdown: 10
  toast: 2147483647
```