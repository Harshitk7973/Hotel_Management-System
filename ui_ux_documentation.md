# UI & UX Design System Documentation

Welcome to the UI and UX Design Specification for **The Grand Antigravity Resort** (hmanagement). This document serves as the guide for the design system tokens, typography hierarchy, grid layouts, micro-interactions, dark mode schemas, and responsive layout patterns implemented throughout the system.

---

## 1. Design Philosophy

Our design system is built upon **Antigravity Glassmorphism** — a modern, sleek interface aesthetic that combines smooth gradients, frosted-glass backdrops, and dynamic micro-animations to create a premium, high-end hospitality console. 

* **Clean Contrast**: Heavy use of custom slate-neutrals and dark accents to make the premium amber gold stand out.
* **Functional Aesthetics**: User interactions are supported by subtle animations (glow, hover, and slide-in transitions) to make the console feel alive and responsive.
* **Information Hierarchy**: Clean grid spacing and visual grouping cards ensure booking agents, receptionists, housekeepers, and managers find exactly what they need instantly.

---

## 2. Color Palette & Theme Tokens

The resort portal supports a dynamic theme system featuring a default light aesthetic with dark overrides for the staff admin dashboards, plus a toggleable global **Dark Mode**.

### Core Colors & Gradients

| Color Token | Hex / Value | Usage |
| :--- | :--- | :--- |
| **Gold Accent** (`--accent-gold`) | `#d6af37` | Buttons, headers, tags, and highlights. Represents luxury and resort prestige. |
| **Gold Hover** (`--accent-gold-hover`) | `#b89025` | Interactive hover states for primary controls. |
| **Deep Blue** (`--primary-blue`) | `#1e3a8a` | Branding accents and core label typography. |
| **Success Emerald** (`--success`) | `#10b981` | Positive status badges, check-in indicators, and paid invoices. |
| **Danger Crimson** (`--danger`) | `#ef4444` | Warnings, cancellations, logout hover states, and critical alerts. |
| **Warning Gold** (`--warning`) | `#f59e0b` | Pending invoices, cooking kitchen orders, and room check-out states. |

```css
/* Custom Premium Gradients */
--gradient-blue: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
--gradient-gold: linear-gradient(135deg, #d6af37 0%, #fbbf24 100%);
```

### Theme Variable Schema

```css
/* Light Mode (Base) */
:root {
    --bg-primary: #f8fafc;
    --bg-secondary: rgba(255, 255, 255, 0.85);
    --bg-tertiary: #0f172a;
    --text-primary: #0f172a;
    --text-muted: #64748b;
    --border-light: rgba(15, 23, 42, 0.08);
    --glass-bg: rgba(255, 255, 255, 0.12);
    --glass-border: rgba(255, 255, 255, 0.2);
}

/* Dark Mode Overrides */
body.dark-mode {
    --bg-primary: #090d16;
    --bg-secondary: rgba(15, 23, 42, 0.45);
    --bg-tertiary: #1e293b;
    --text-primary: #f8fafc;
    --text-muted: #94a3b8;
    --border-light: rgba(255, 255, 255, 0.08);
    --glass-bg: rgba(15, 23, 42, 0.25);
    --glass-border: rgba(255, 255, 255, 0.1);
}
```

---

## 3. Typography System

We utilize a dual-font configuration to separate editorial elements from functional dashboard readouts.

* **Headings**: `'Playfair Display', Georgia, serif`
  * Elegant serif type scale supporting titles, section headers, and promotional content.
  * Styled with `font-weight: 700`, `letter-spacing: 0.5px`, and line heights of `1.3`.
* **Body / Interface**: `'Outfit', sans-serif`
  * Modern, geometric sans-serif ensuring readability in dense schedules, guest profiles, tables, and POS readouts.

### Type Scale

```css
h1 { font-size: 4.00rem; line-height: 1.1; } /* Hero Banners */
h2 { font-size: 2.50rem; line-height: 1.3; } /* Section Titles */
h3 { font-size: 1.40rem; line-height: 1.3; } /* Cards & Panels */
h4 { font-size: 1.10rem; line-height: 1.3; } /* Subheaders */
p, span, td { font-size: 1.00rem; line-height: 1.6; } /* Standard Body */
small { font-size: 0.85rem; line-height: 1.6; } /* Legend details */
```

---

## 4. Glassmorphism & UI Accents

To give the application an elite, high-end feel, we utilize the CSS `backdrop-filter` property to create translucent glass layers.

```css
/* Core Card Component Styling */
.room-card, .admin-panel-card {
    background-color: var(--card-bg);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border: 1px solid var(--border-light);
    border-radius: var(--border-radius-lg); /* 20px for premium rounded aesthetics */
    box-shadow: 0 4px 30px rgba(0, 0, 0, 0.03);
}
```

* **Frosted-Glass Depth**: Blur level set to `10px` or `20px` to maintain text readability over image layers.
* **Glow Borders**: Subtle white transparency borders (`rgba(255, 255, 255, 0.1)`) prevent visual flat-out.

---

## 5. Layout & Responsive Breakpoints

We enforce a consistent flex-and-grid architecture to support displays ranging from mobile phone browsers to large desk monitors.

### Breakpoints

* **Mobile (`<= 480px`)**: Single column lists, collapsing sidebars, full-width cards.
* **Tablet (`<= 768px`)**: Stacked grid columns, hamburger menus, and condensed table structures.
* **Desktop (`>= 1024px`)**: Dual columns, permanent fixed-left modular sidebars (`260px` width), and scrolling ledger boards.

```css
/* Grid Definitions */
.grid-2 {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 30px;
}
```

---

## 6. Premium Animations & Interactions

Interactivity is enhanced with animations to provide responsive feedback.

### 1. 3D Card Hover Perspective
Cards tilt slightly on hover, mimicking high-performance physical cards.
```css
.room-card {
    perspective: 1000px;
    transform-style: preserve-3d;
    transition: transform 0.6s cubic-bezier(0.165, 0.84, 0.44, 1);
}
.room-card:hover {
    transform: translateY(-12px) rotateX(4deg) rotateY(-2deg);
    border-color: rgba(245, 158, 11, 0.4);
}
```

### 2. Skewed Light Sweep Sweep Sweep (Gold Buttons)
Gives primary actions a dynamic shimmer sweep.
```css
.btn::before {
    content: '';
    position: absolute;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: rgba(255, 255, 255, 0.1);
    transform: translateX(-100%) skewX(-15deg);
    transition: transform 0.6s ease;
}
.btn:hover::before {
    transform: translateX(100%);
}
```

### 3. Dynamic Slide-in Alerts
Notification alerts slide from the right edge with a custom ease curve.
```css
@keyframes slideInRight {
    from {
        transform: translateX(120%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}
```

### 4. Interactive Sidebar Hover
Menu items use smooth transitions for active state swaps.
```css
.admin-sidebar-menu a {
    display: flex;
    align-items: center;
    gap: 12px;
    color: var(--text-muted);
    transition: var(--transition-smooth);
}
.admin-sidebar-menu li.active a,
.admin-sidebar-menu a:hover {
    color: var(--accent-gold);
    background-color: rgba(214, 175, 55, 0.08);
}
```

---

## 7. Accessibility (a11y) & UX Enhancements

* **Sufficient Contrast**: Primary text is kept at a high contrast ratio against backgrounds (`#0f172a` against white or `#f8fafc` against dark slate).
* **Click Targets**: Interactive target dimensions are kept at a minimum of `45px` (e.g., `.btn-icon-only` is `45px x 45px`) to support touchscreen inputs.
* **Visual Status Indicators**: Status representations do not rely solely on color; they use descriptive text badges and clear visual icons (e.g. checkmarks for success, trash bins for removal).
