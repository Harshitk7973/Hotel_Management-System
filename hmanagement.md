# The Grand Antigravity Resort (hmanagement) - Technical Architecture & Features Analysis

Welcome to the comprehensive system documentation for **The Grand Antigravity Resort** (hmanagement), an enterprise-level hotel booking, guest services, and resort operations platform. 

This project is built using a custom tech stack consisting of **Vanilla PHP** for backend operations, **MySQL** for relational database models, and **Vanilla CSS/JavaScript** with custom interactive components.

---

## 1. Technical Architecture & Security Core

### Tech Stack
* **Backend Engine**: Vanilla PHP (v7.4+ to v8.2+ compatible).
* **Database Driver**: PHP Data Objects (PDO) utilizing prepared statements, param binding, and SQL injection prevention.
* **Frontend Layer**: Vanilla CSS (theme variables, glassmorphism design tokens) and Vanilla JavaScript.
* **Libraries**: Chart.js (reporting widgets), FontAwesome (icons), Google Fonts (Outfit & Playfair Display typography), Leaflet.js (maps integration).

### Security Abstractions
* **SQL Injection**: Prevented globally by parameterizing inputs via PDO statements.
* **Cross-Site Request Forgery (CSRF)**: Managed via cryptographic token generation (`generate_csrf_token()`) and validation across all POST transactions.
* **Session Security**: Session IDs are regenerated upon login (`session_regenerate_id(true)`) to prevent Session Fixation attacks.
* **Role-Based Access Control (RBAC)**: Secure access gating via `requireRole()`, `requireCustomer()`, and admin credential verifications.

---

## 2. Relational Database Design

The system runs on the `hotel_booking` database, consisting of 14 key tables:

```mermaid
erDiagram
    users ||--o{ bookings : "makes"
    users ||--o{ activity_logs : "records"
    users ||--o{ reviews : "writes"
    users ||--o{ wishlist : "adds"
    rooms ||--o{ bookings : "reserved in"
    rooms ||--o{ housekeeping : "cleaned under"
    rooms ||--o{ maintenance_requests : "repaired under"
    rooms ||--o{ reviews : "rated in"
    rooms ||--o{ wishlist : "saved in"
    bookings ||--|| payments : "settled by"
    staff ||--o{ attendance : "clocks in/out"
    staff ||--o{ housekeeping : "assigned to"
```

### Table Schema Summary
1. **`users`**: Registers profiles including contact info, address, role (`admin`, `customer`, `manager`, etc.), and account status (`active`, `suspended`).
2. **`rooms`**: Records room configuration, floor, price, occupancy, amenities, location, rating, and status (`available`, `occupied`, `reserved`, `maintenance`).
3. **`bookings`**: Stores reservation stay dates, guest count, calculated prices, and statuses (`pending`, `confirmed`, `cancelled`, `checked_in`, `checked_out`).
4. **`payments`**: Captures payment amount, gateway method (Credit Card, PayPal, Cash), transaction status, and ledger reference IDs.
5. **`staff`**: Manages employee database directories, departments, shifts, and salaries.
6. **`attendance`**: Tracks daily employee shift logs, clock-in, and clock-out timestamps.
7. **`housekeeping`**: Tracks assigned room cleanings, status (`Pending`, `In Progress`, `Completed`), and QA inspections (`Pending`, `Passed`, `Failed`).
8. **`maintenance_requests`**: Holds room maintenance/repair reports, priorities (`Low`, `Medium`, `High`), and ticket statuses.
9. **`notifications`**: Logs background alerts for checkout reminders, room issues, payments, and new bookings.
10. **`settings`**: Key-value pairs configuration for hotel name, address, contact details, and local currency indicators.
11. **`activity_logs`**: System auditing ledger capturing user IDs, timestamps, actions, and audit logs.
12. **`coupons`**: Discount coupons (`GOLDEN20`, `FLAT50`) supporting percentage or fixed rate cuts and minimum spend thresholds.
13. **`reviews`**: Moderated rating system for customer feedback per room.
14. **`wishlist`**: Simple bookmarking reference linking users and their saved rooms.

---

## 3. Concurrency Protection & Optimization

### 1. Pessimistic Row-Level Locking (Double-Booking Protection)
To guarantee data consistency under high concurrent booking traffic, the system implements transactional pessimistic locking:
* **Checkout Lock**: In [booking.php](file:///c:/xampp/htdocs/hmanagement/pages/booking.php), checking out room availability uses `SELECT ... FOR UPDATE` inside a transaction block to lock the specific room row. Concurrent requests for the same room are serialized, preventing overbooking.
* **Admin Manual Booking**: Similarly, staff reservations in [bookings.php](file:///c:/xampp/htdocs/hmanagement/admin/bookings.php) acquire pessimistic locks to ensure no reservation conflicts occur during manual front-desk entry.

### 2. Server-Side Pagination
To optimize page performance and load times, standard pagination controls have been added to major admin directories:
* Limit of **10 items per page** on Rooms, Bookings, Guests, and Financial Financial logs.
* Filter query parameter persistence (search words, filters, sort orders) is fully retained across page changes.

---

## 4. Modernized Forms & UI/UX Design

All customer and admin portal input forms have been updated to present a modern design:

### 1. Premium Input Groups with Icons
Inputs are wrapped in `.input-group` containers with contextual FontAwesome icons:
* **Login/Registration Forms**: Envelope (email), User (name), Phone (telephone), Lock (passwords).
* **Checkout Form**: Credit Card (card number), Calendar (expiration date), Lock (CVV), and Tag (coupon codes).
* **Contact Inquiry Form**: User (name), Envelope (email), Tag (subject), and Pen (message).
* **Admin Settings Panel**: Hotel (resort name), Envelope (concierge email), Phone, Location Map (address), and Coins (currency symbols).

### 2. Compact Control Sizing
Global form control styles in [style.css](file:///c:/xampp/htdocs/hmanagement/assets/css/style.css) have been balanced for a cleaner UI layout:
* Reduced paddings from `12px 18px` to `10px 15px`.
* Adjusted font sizes to a compact `0.9rem`.
* Tightened border-radius to `8px` (`var(--border-radius-sm)`).
* Set explicit `box-sizing: border-box !important` to ensure forms fit perfectly inside narrow sidebars and layout containers without overflowing.

### 3. Password Visibility Toggles
Toggles allow users to show/hide typed input, utilizing a unified global `togglePasswordVisibility()` helper function:
* Included on **Login** and **Register** panels.
* Integrated into the **Profile Settings** forms for Current, New, and Confirm Password fields.
* Integrated into the **Checkout Screen** for CVV credit card inputs.

---

## 5. Notification Dispatch System

The system integrates a dual notification mechanism to handle both guest and administrator alerts:

### 1. Unified Toast Notifications
A reusable client-side toast notification framework has been added to [script.js](file:///c:/xampp/htdocs/hmanagement/assets/js/script.js):
* **Function**: `showToast(message, type)` renders temporary, responsive alerts with smooth exit transitions.
* **Auto-Dismiss & Slide Out**: Alerts slide in from the right and slide/fade out smoothly (`transform: translateX(110%)` and `opacity: 0`) after 4 seconds using a cubic-bezier transition curve.
* **Static Alerts integration**: PHP static session alerts (like login warnings and checkout notifications) utilize the same transition framework via `dismissAlert(this)`.

### 2. Admin System Alerts
* When guests book a room, the checkout handler inserts a notification row in the database.
* Admin dashboards dynamically fetch unread notifications, showing alert indicators on a topbar bell icon.
* The notification dropdown in [dashboard.php](file:///c:/xampp/htdocs/hmanagement/admin/dashboard.php) features theme-adaptive backgrounds (`var(--bg-secondary)`) and legible text colors (`var(--text-primary)`) to resolve contrast issues in both dark and light modes.

---

## 6. Role-Based Permissions Checklist

The administration console handles all hotel operations and supports role-based permissions:

| Feature / Page | Admin / Manager | Receptionist | Accountant | Housekeeper | Maintenance |
| :--- | :---: | :---: | :---: | :---: | :---: |
| **KPI Summaries & Metric Indicators** | ✔ | ✔ | ✔ | ❌ | ❌ |
| **Reservations Roster (Manage Stays)** | ✔ | ✔ | ❌ | ❌ | ❌ |
| **Rooms directory (CRUD & Custom Images)** | ✔ | ✔ | ❌ | View Only | View Only |
| **Guest Accounts (Suspend/Promote Users)** | ✔ | ✔ | ❌ | ❌ | ❌ |
| **Staff Roster Directory (CRUD & Payroll)** | ✔ | ❌ | ❌ | ❌ | ❌ |
| **Housekeeping Schedule Creator** | ✔ | ✔ | ❌ | ❌ | ❌ |
| **Inspect Room Cleans (Pass/Fail QA)** | ✔ | ✔ | ❌ | ❌ | ❌ |
| **Daily Cleaning Tasks (Start/Complete)** | ✔ | ✔ | ❌ | ✔ | ❌ |
| **Submit Maintenance & Repair Tickets** | ✔ | ✔ | ❌ | ✔ | ❌ |
| **Fulfill / Resolve Repair Tickets** | ✔ | ❌ | ❌ | ❌ | ✔ |
| **Financial Ledger Tracker (Payments)** | ✔ | ❌ | ✔ | ❌ | ❌ |
| **Interactive Analytics (Chart.js Reports)** | ✔ | ❌ | ✔ | ❌ | ❌ |
| **Discount Coupon Manager (CRUD)** | ✔ | ❌ | ❌ | ❌ | ❌ |
| **Approve / Reject Guest Reviews** | ✔ | ❌ | ❌ | ❌ | ❌ |
| **System Settings Configuration** | ✔ | ❌ | ❌ | ❌ | ❌ |
