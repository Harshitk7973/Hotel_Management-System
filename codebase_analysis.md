# Codebase & Features Analysis: The Grand Antigravity Resort (hmanagement)

This document provides a comprehensive technical breakdown of **The Grand Antigravity Resort** (hmanagement) web application codebase. The system is designed to handle resort booking, customer account operations, and multi-role administrator/staff consoles.

---

## 1. System Architecture Overview

The application is built upon a native, lightweight web stack focusing on high-speed execution, modular organization, and strict separation of concerns:

- **Backend**: **Vanilla PHP** (v7.4+ to v8.2+ compatible) with a custom structured routing scheme.
- **Database Engine**: **MySQL** relational databases, accessed securely via **PHP Data Objects (PDO)** utilizing prepared statements and parameter binding.
- **Frontend Layer**: Built using clean, modern **Vanilla HTML5**, **Vanilla CSS3** (utilizing variables, transitions, and glassmorphic designs), and modular **Vanilla JavaScript**.
- **Libraries & Integrations**:
  - **Chart.js** (CDN): Powers metric charts on the admin console.
  - **Leaflet.js** (CDN): Embeds interactive global hotel maps.
  - **FontAwesome v6** (CDN): Comprehensive, modern visual iconography.
  - **Google Fonts** (Outfit & Playfair Display): Premium typography styling.

---

## 2. Directory & Component Hierarchy

The codebase is organized in a highly modular structure. Click any file or directory link below to navigate to it:

- [hmanagement/](file:///c:/xampp/htdocs/hmanagement) (Root Workspace)
  - [index.php](file:///c:/xampp/htdocs/hmanagement/index.php) - The public landing page showcasing featured rooms, seasonal offers, guest reviews, newsletter subscriptions, and Leaflet map branches.
  - [manifest.json](file:///c:/xampp/htdocs/hmanagement/manifest.json) & [sw.js](file:///c:/xampp/htdocs/hmanagement/sw.js) - Service worker and web manifest files supporting Progressive Web App (PWA) installation.
  - [config/](file:///c:/xampp/htdocs/hmanagement/config) (Configuration Suite)
    - [db.php](file:///c:/xampp/htdocs/hmanagement/config/db.php) - Establishes the database PDO connection. Includes automated database creation and schema import if the database is missing.
    - [config.php](file:///c:/xampp/htdocs/hmanagement/config/config.php) - Controls error reporting levels, handles session startup, and defines constants (e.g. `BASE_URL`, `HOTEL_NAME`, `CURRENCY`) dynamically.
    - [migrate.php](file:///c:/xampp/htdocs/hmanagement/config/migrate.php) - Developer migration scripting for schema updates.
  - [database/](file:///c:/xampp/htdocs/hmanagement/database) (Database Schema)
    - [hotel.sql](file:///c:/xampp/htdocs/hmanagement/database/hotel.sql) - Schema script setting up all 14 tables, triggers, indexes, and seeded data.
  - [includes/](file:///c:/xampp/htdocs/hmanagement/includes) (Shared Layouts & Middlewares)
    - [header.php](file:///c:/xampp/htdocs/hmanagement/includes/header.php) - Sets up HTML heads, SEO metadata, fonts, styles, and script links.
    - [footer.php](file:///c:/xampp/htdocs/hmanagement/includes/footer.php) - Contains footer structures, site map menus, and loads core JavaScript files.
    - [navbar.php](file:///c:/xampp/htdocs/hmanagement/includes/navbar.php) - High-performance navigation bar with dynamic guest/staff states.
    - [functions.php](file:///c:/xampp/htdocs/hmanagement/includes/functions.php) - Helper utilities: input validation sanitizers, custom date formattings, availability checks, and CSRF token handling.
    - [auth.php](file:///c:/xampp/htdocs/hmanagement/includes/auth.php) - Route authorization protection middleware and activity auditing trackers.
  - [auth/](file:///c:/xampp/htdocs/hmanagement/auth) (Access Gateways)
    - [login.php](file:///c:/xampp/htdocs/hmanagement/auth/login.php) - Secure authentication using bcrypt verification and session hijacking preventions.
    - [register.php](file:///c:/xampp/htdocs/hmanagement/auth/register.php) - Handles guest account registration with verification constraints.
    - [forgot-password.php](file:///c:/xampp/htdocs/hmanagement/auth/forgot-password.php) - Flow for resetting account passwords.
    - [logout.php](file:///c:/xampp/htdocs/hmanagement/auth/logout.php) - Unsets session variables, destroys session tokens, and cleans memory states.
  - [pages/](file:///c:/xampp/htdocs/hmanagement/pages) (Public Pages)
    - [rooms.php](file:///c:/xampp/htdocs/hmanagement/pages/rooms.php) - Searchable room listings with advanced occupancy and rating filtering filters.
    - [room-details.php](file:///c:/xampp/htdocs/hmanagement/pages/room-details.php) - Deep descriptions, user reviews, and room booking setups.
    - [booking.php](file:///c:/xampp/htdocs/hmanagement/pages/booking.php) - Transactional checkout page handling pricing, card simulators, coupon codes, and pessimistic double-booking locks.
    - [about.php](file:///c:/xampp/htdocs/hmanagement/pages/about.php) - Explains the brand story, team details, and customer benefits.
    - [contact.php](file:///c:/xampp/htdocs/hmanagement/pages/contact.php) - Direct enquiry form mailing.
    - [gallery.php](file:///c:/xampp/htdocs/hmanagement/pages/gallery.php) - High-definition slideshow displaying rooms, amenities, and resort features.
  - [user/](file:///c:/xampp/htdocs/hmanagement/user) (Guest Portals)
    - [dashboard.php](file:///c:/xampp/htdocs/hmanagement/user/dashboard.php) - Highlights upcoming stays, notifications, and profile status.
    - [my-bookings.php](file:///c:/xampp/htdocs/hmanagement/user/my-bookings.php) - Allows reservations monitoring and cancellation triggers.
    - [booking-history.php](file:///c:/xampp/htdocs/hmanagement/user/booking-history.php) - Archive logs containing past checked-out stays.
    - [profile.php](file:///c:/xampp/htdocs/hmanagement/user/profile.php) - Allows guests to update contact details and secure passwords.
    - [wishlist.php](file:///c:/xampp/htdocs/hmanagement/user/wishlist.php) - Saved items bookmarks dashboard.
    - [toggle-wishlist.php](file:///c:/xampp/htdocs/hmanagement/user/toggle-wishlist.php) - AJAX endpoint handling wishlist additions/removals.
  - [admin/](file:///c:/xampp/htdocs/hmanagement/admin) (Management Systems)
    - [dashboard.php](file:///c:/xampp/htdocs/hmanagement/admin/dashboard.php) - Features Chart.js statistics, shift attendance, cleaning queues, and notifications dropdowns.
    - [rooms.php](file:///c:/xampp/htdocs/hmanagement/admin/rooms.php) - Room CRUD manager featuring file uploads and status controls.
    - [bookings.php](file:///c:/xampp/htdocs/hmanagement/admin/bookings.php) - Lists reservations and manages check-in / check-out statuses.
    - [customers.php](file:///c:/xampp/htdocs/hmanagement/admin/customers.php) - Admin tool to manage account status (suspend, activate) and permissions.
    - [guest_profile.php](file:///c:/xampp/htdocs/hmanagement/admin/guest_profile.php) - Renders extensive profiles, booking history, and active logs for individual guests.
    - [staff.php](file:///c:/xampp/htdocs/hmanagement/admin/staff.php) - Registers employees, manages shift configurations, and processes payroll.
    - [housekeeping.php](file:///c:/xampp/htdocs/hmanagement/admin/housekeeping.php) - Tracks cleaning schedules, QA checks, and maintenance reports.
    - [payments.php](file:///c:/xampp/htdocs/hmanagement/admin/payments.php) - General ledger monitoring completed stay payments.
    - [invoice.php](file:///c:/xampp/htdocs/hmanagement/admin/invoice.php) - Renders formal invoices with check-in, check-out, coupons, and tax calculations.
    - [reports.php](file:///c:/xampp/htdocs/hmanagement/admin/reports.php) - Visualizes revenue indicators, occupancy progress, and charts.
    - [export_reports.php](file:///c:/xampp/htdocs/hmanagement/admin/export_reports.php) - Exports accounting logs to CSV format.
    - [coupons.php](file:///c:/xampp/htdocs/hmanagement/admin/coupons.php) - Coupon configurations CRUD dashboard.
    - [reviews.php](file:///c:/xampp/htdocs/hmanagement/admin/reviews.php) - Guest review moderation interface.
    - [settings.php](file:///c:/xampp/htdocs/hmanagement/admin/settings.php) - Modifies configurations for address metadata, currency symbols, and hotel contacts.
    - [access_denied.php](file:///c:/xampp/htdocs/hmanagement/admin/access_denied.php) - Access restriction fallback screen.
  - [assets/](file:///c:/xampp/htdocs/hmanagement/assets) (Resources Suite)
    - **CSS**:
      - [style.css](file:///c:/xampp/htdocs/hmanagement/assets/css/style.css) - Base styles, layout grid variables, form controllers, and component designs.
      - [responsive.css](file:///c:/xampp/htdocs/hmanagement/assets/css/responsive.css) - Grid configurations for tablets and mobile devices.
      - [admin.css](file:///c:/xampp/htdocs/hmanagement/assets/css/admin.css) - Visual elements for dashboards, sidebar widgets, and charts.
      - [booking.css](file:///c:/xampp/htdocs/hmanagement/assets/css/booking.css) - Ticket styling layouts and checkout cards.
    - **JS**:
      - [script.js](file:///c:/xampp/htdocs/hmanagement/assets/js/script.js) - Header animations, hamburger toggles, and toast alerts.
      - [theme.js](file:///c:/xampp/htdocs/hmanagement/assets/js/theme.js) - LocalStorage-persisted light / dark mode switcher.
      - [currency.js](file:///c:/xampp/htdocs/hmanagement/assets/js/currency.js) - Client-side currency conversion calculations supporting USD, EUR, and GBP.
      - [translation.js](file:///c:/xampp/htdocs/hmanagement/assets/js/translation.js) - Renders translations for English, Spanish, and French utilizing client-side language maps.
      - [wishlist.js](file:///c:/xampp/htdocs/hmanagement/assets/js/wishlist.js) - Asynchronous triggers adding/removing favorite suites.
      - [validation.js](file:///c:/xampp/htdocs/hmanagement/assets/js/validation.js) - Client-side form validators using regex patterns.
      - [booking.js](file:///c:/xampp/htdocs/hmanagement/assets/js/booking.js) - Computes check-in nights and dynamic checkout sums.
      - [admin.js](file:///c:/xampp/htdocs/hmanagement/assets/js/admin.js) - Interactive modals and popups handling.
      - [chat.js](file:///c:/xampp/htdocs/hmanagement/assets/js/chat.js) - Controls client-side chat panels.

---

## 3. Relational Database Design

The database contains 14 tables linking guest records, operational settings, staff schedules, and financial transactions. 

### Database Schema Map

```mermaid
erDiagram
    users ||--o{ bookings : "creates"
    users ||--o{ activity_logs : "triggers"
    users ||--o{ reviews : "authors"
    users ||--o{ wishlist : "bookmarks"
    rooms ||--o{ bookings : "allocated_in"
    rooms ||--o{ housekeeping : "cleaned_under"
    rooms ||--o{ maintenance_requests : "requires"
    rooms ||--o{ reviews : "rated_in"
    rooms ||--o{ wishlist : "saved_in"
    bookings ||--|| payments : "settles_via"
    bookings ||--|| invoice : "generates"
    staff ||--o{ attendance : "logs_shifts"
    staff ||--o{ housekeeping : "conducts"
```

### Table Breakdown

1. **`users`**: Customer and employee credential storage. Fields: `id`, `name`, `email`, `password` (bcrypt), `phone`, `role` (`admin`, `manager`, `receptionist`, `housekeeper`, `accountant`, `maintenance`, `customer`), `status` (`active`, `suspended`), `created_at`.
2. **`rooms`**: Storage for stay units. Fields: `id`, `room_number`, `type` (`Single`, `Double`, `Deluxe`, `Suite`), `price_per_night`, `max_occupancy`, `amenities`, `location` (tower/branch details), `rating` (0.0 to 5.0), `status` (`available`, `occupied`, `reserved`, `maintenance`), `image_path`, `description`, `created_at`.
3. **`bookings`**: Active stay configurations. Fields: `id`, `user_id`, `room_id`, `check_in_date`, `check_out_date`, `total_price`, `guests_count`, `status` (`pending`, `confirmed`, `checked_in`, `checked_out`, `cancelled`), `created_at`.
4. **`payments`**: Payment ledger records. Fields: `id`, `booking_id`, `amount`, `payment_method` (`Credit Card`, `PayPal`, `Cash`), `payment_status` (`pending`, `completed`, `failed`, `refunded`), `transaction_id`, `created_at`.
5. **`staff`**: Staff profile directories. Fields: `id`, `name`, `email`, `phone`, `department`, `position`, `salary`, `shift_schedule`, `hire_date`, `status` (`Active`, `On Leave`, `Terminated`).
6. **`attendance`**: Daily shift logs for staff. Fields: `id`, `staff_id`, `date`, `status` (`Present`, `Absent`, `Late`), `clock_in`, `clock_out`.
7. **`housekeeping`**: Room cleaning schedules. Fields: `id`, `room_id`, `staff_id` (housekeeper link), `cleaning_date`, `status` (`Pending`, `In Progress`, `Completed`), `qa_status` (`Pending`, `Passed`, `Failed`), `inspected_by` (manager ID link).
8. **`maintenance_requests`**: Facility repair tickets. Fields: `id`, `room_id`, `reported_by`, `description`, `priority` (`Low`, `Medium`, `High`), `status` (`Pending`, `In Progress`, `Resolved`), `reported_date`, `resolved_date`.
9. **`notifications`**: Global message queues. Fields: `id`, `message`, `is_read`, `created_at`.
10. **`settings`**: Dynamic key-value pairs for hotel configurations (address, currency formats, hotel contacts).
11. **`activity_logs`**: System auditing logs tracking user actions. Fields: `id`, `user_id`, `action`, `details`, `created_at`.
12. **`coupons`**: Discount coupons. Fields: `id`, `code`, `discount_type` (`percentage`, `flat`), `discount_value`, `min_spend`, `expiry_date`, `status` (`active`, `inactive`).
13. **`reviews`**: Moderated guest reviews. Fields: `id`, `user_id`, `room_id`, `rating`, `comment`, `status` (`pending`, `approved`, `rejected`), `created_at`.
14. **`wishlist`**: Room bookmarks. Fields: `id`, `user_id`, `room_id`, `created_at`.

---

## 4. Key Core Features & Flow Mechanics

### 1. Unified Authentication & Security Framework
- **Role-Based Access Control (RBAC)**: Custom middlewares enforce access control. Using `requireRole(['allowed_roles'])`, route authorization is restricted based on session variables.
- **SQL Injection Defenses**: The PDO connector disabled emulated prepares (`PDO::ATTR_EMULATE_PREPARES => false`) to enforce strict server-side prepared statements globally.
- **CSRF Mitigations**: Forms contain token-verification check scripts via `generate_csrf_token()` and validation via `verify_csrf_token()`.
- **Session Protections**: To prevent session fixation exploits, user log-ins execute `session_regenerate_id(true)`.

### 2. Multi-Language & Multi-Currency Portals
- **Theme Toggler**: [theme.js](file:///c:/xampp/htdocs/hmanagement/assets/js/theme.js) switches styles between light and dark modes, persisting choices in `localStorage` and respecting system preferences.
- **Dynamic Translation Mapping**: Elements containing `data-translate` attributes are updated dynamically by [translation.js](file:///c:/xampp/htdocs/hmanagement/assets/js/translation.js) based on language mappings for English, Spanish, and French.
- **Currency Converter**: [currency.js](file:///c:/xampp/htdocs/hmanagement/assets/js/currency.js) applies exchange rates dynamically across elements with `data-price` attributes (supporting USD, EUR, GBP) without requiring full page reloads.

### 3. Booking Engine & Pessimistic Locking
- **Overlap Verification**: The stay availability checker uses overlap validation queries: `check_in_date < new_checkout AND check_out_date > new_checkin` on active bookings.
- **Pessimistic Row-Level Locking**: In [booking.php](file:///c:/xampp/htdocs/hmanagement/pages/booking.php), the checkout flow uses `SELECT ... FOR UPDATE` inside a database transaction to lock the room's record. This prevents double-booking under high concurrent traffic.

### 4. Admin Reporting & Staff Auditing
- **Visual Analytics**: Interactive panels on the admin dashboard display live metrics generated using Chart.js.
- **Shift Attendance**: Staff profiles can clock-in and clock-out via AJAX POSTs.
- **Housekeeping & QA Auditing**: Tasks transition from `Pending` -> `In Progress` -> `Completed` and require manager QA approval (`Passed`/`Failed`).
- **Maintenance Tickets**: Repairs are logged and tracked from `Pending` -> `In Progress` -> `Resolved`.

---

## 5. UI/UX Design System

The application utilizes custom **Vanilla CSS** styles located in [style.css](file:///c:/xampp/htdocs/hmanagement/assets/css/style.css) (fully documented in [ui_ux_documentation.md](file:///c:/xampp/htdocs/hmanagement/ui_ux_documentation.md)):

- **Premium Color Palette**: Curated slate colors mixed with warm metallic gold gradients (`--accent-gold: #c5a880`) and frosted glass surfaces.
- **Glassmorphism**: Modals, forms, and cards leverage transparent background properties (`rgba(255, 255, 255, 0.05)`) with backdrop filters (`backdrop-filter: blur(10px)`).
- **Responsive Layout**: Designed using CSS Flexbox and Grid, paired with media queries in [responsive.css](file:///c:/xampp/htdocs/hmanagement/assets/css/responsive.css) for compatibility with mobile screens, tablets, and desktop displays.
- **Interactive Map**: An embedded Leaflet map dynamically marks global resort branches using custom coordinates on the landing page.

---

## 6. Recommendations & Next Steps

1. **Database Query Caching**: Add caching layers (such as Redis or Memcached) to cache room records, settings, and featured room selections to reduce database queries.
2. **REST API Restructuring**: Transition form action handlers into a structured REST API (`/api/bookings`, `/api/wishlist`, `/api/auth`) to decouple frontend layout scripts from PHP business logic.
3. **Automated Testing Suite**: Introduce unit tests (e.g. PHPUnit) for core logic functions like currency conversion calculations and booking availability overlap checks.
