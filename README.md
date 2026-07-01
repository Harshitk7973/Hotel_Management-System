# The Grand Antigravity Resort - Hotel Booking System

A premium, visually stunning, and responsive Hotel Booking System built using **Vanilla PHP**, **MySQL**, and custom **Vanilla CSS** styles.

## Features

- **Guest Portal**: Browse luxury stays, filter options by date, occupants, categories, or price; reserve and simulate complete credit card/PayPal checkouts with printable tickets.
- **Customer Dashboard**: Review upcoming schedules, check previous stays logs, cancel bookings before check-in starts, and manage account details.
- **Admin Management System**: Complete rooms CRUD dashboard with custom image uploads, modify booking confirmations, manage registered user permissions (suspend/activate/promote), review payment transactions, and monitor automated revenue statistics reports.
- **Design Excellence**: Customized gold and deep slate HSL palettes, smooth micro-animations, glassmorphic layout wrappers, responsive hamburger submenus, and mobile-friendly grids.

---

## Directory Setup

```text
hotel-booking-system/
│
├── assets/
│   ├── css/
│   │   ├── style.css       (Global variable design system, resets, layouts, components)
│   │   ├── responsive.css  (Mobile & Tablet layout configurations)
│   │   ├── admin.css       (Sidebar admin dashboards, metric summary layouts, modals)
│   │   └── booking.css     (Checkouts layout, payment selections, printable tickets)
│   │
│   ├── js/
│   │   ├── script.js       (Header scrolling effects, mobile menu toggle triggers)
│   │   ├── validation.js   (Custom client-side email, password regex form validators)
│   │   ├── booking.js      (Checkout price calculator based on nights selection)
│   │   └── admin.js        (Admin CRUD pop-up dialog controllers)
│   │
│   └── images/             (High-quality visual assets)
│
├── config/
│   ├── db.php              (PDO database connection initializer)
│   └── config.php          (Session starting, global constants and dynamic base URLs)
│
├── includes/
│   ├── header.php          (SEO meta properties, fonts, CSS loaders)
│   ├── footer.php          (Footer templates, quick links, javascript files loader)
│   ├── navbar.php          (User state sensitive navigation menus)
│   ├── functions.php       (Shared helper libraries, SQL availability checks)
│   └── auth.php            (Admin & Customer route middleware protectors)
│
├── auth/
│   ├── login.php           (Secure bcrypt verification logins)
│   ├── register.php        (Customer registration handlers)
│   ├── logout.php          (Session deletion scripts)
│   └── forgot-password.php (Simulated account restoration flows)
│
├── user/
│   ├── dashboard.php       (Active schedules review summaries)
│   ├── profile.php         (Modify credentials configurations)
│   ├── my-bookings.php     (Cancellation triggers and active schedules)
│   └── booking-history.php (Past booking history reports logs)
│
├── admin/
│   ├── dashboard.php       (Key performance indicator panels)
│   ├── rooms.php           (CRUD configuration logs)
│   ├── bookings.php        (Status modification check panels)
│   ├── customers.php       (Suspension & promote controllers)
│   ├── payments.php        (Ledger review trackers)
│   ├── reports.php         (Revenue analytics CSS bars)
│   └── settings.php        (Currency & address updates)
│
├── uploads/                (Folder for uploaded room custom images)
├── database/
│   └── hotel.sql           (MySQL database definitions & initial seeds)
│
├── index.php               (Resort landing hero page)
└── README.md
```

---

## Getting Started

### 1. Database Setup
1. Open XAMPP and start the **Apache** and **MySQL** modules.
2. Open phpMyAdmin (`http://localhost/phpmyadmin/`).
3. Click the **Import** tab.
4. Select the database SQL schema file located at `database/hotel.sql` and run import. This creates the database `hotel_booking` and populates initial values.

### 2. Configure Database Credentials
By default, the application is pre-configured to connect to `localhost` using user `root` with no password. If your local installation is configured differently, adjust variables in `config/db.php`:
```php
define('DB_HOST', 'your_host');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
define('DB_NAME', 'hotel_booking');
```

### 3. Open the Project
Copy the project folder to your local server directory (e.g., `C:/xampp/htdocs/hmanagement/`). Open your web browser and navigate to:
```text
http://localhost/hmanagement/
```

---

## Log In Credentials

You can use the following default seeded credentials to test the portals:

### Customer Portal
- **Email**: `customer@hotel.com`
- **Password**: `customer123`

### Administrator Console
- **Email**: `admin@hotel.com`
- **Password**: `admin123`
