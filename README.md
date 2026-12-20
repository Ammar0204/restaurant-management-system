# Spice Garden — Restaurant Management System

A full-stack, responsive **Restaurant Management System** built from scratch with **Core PHP 8+**, **MySQL / MariaDB (PDO)**, **HTML5**, **CSS3**, and **Vanilla JavaScript** — designed as a Web Development Internship portfolio project in Sri Lanka.

![PHP 8+](https://img.shields.io/badge/PHP-8%2B%20Core-245B43?style=flat-square&logo=php&logoColor=white)
![MySQL / MariaDB](https://img.shields.io/badge/MySQL-MariaDB%20PDO-E5A04B?style=flat-square&logo=mysql&logoColor=20251F)
![HTML5 & CSS3](https://img.shields.io/badge/Frontend-HTML5%20%7C%20CSS3%20%7C%20JS-245B43?style=flat-square)
![XAMPP Ready](https://img.shields.io/badge/Local%20Stack-XAMPP%20Windows-194230?style=flat-square)

---

## 1. Project Introduction

**Spice Garden** is a complete online food ordering storefront and restaurant operations dashboard built without heavy backend or frontend frameworks. Customers can browse dishes priced in Sri Lankan Rupees (**LKR**), filter and sort the menu, manage a real-time shopping cart, register/sign in securely, place Cash-on-Delivery orders, and track preparation and delivery status live. Restaurant administrators manage the entire menu, categories, image uploads, customer accounts, contact messages, and order lifecycle from a dedicated Admin Panel.

## 2. Project Objectives

- Demonstrate solid mastery of **Core PHP 8+**, relational **MySQL database design**, and **PDO prepared statements**.
- Apply real-world **web application security** (CSRF tokens, `password_hash()` / `password_verify()`, XSS escaping, hardened sessions, RBAC, transaction-safe checkout, and strict image upload validation).
- Deliver a polished, mobile-responsive **hospitality UI/UX** using a Forest Green (`#245B43`), Cream (`#F7F5EF`), White (`#FFFFFF`), and Warm Gold (`#E5A04B`) brand system.
- Maintain clean, modular, beginner-readable architecture suitable for technical interviews.

---

## 3. Features

### Customer Website
- **Homepage:** Brand hero banner, popular categories with live dish counts, chef's featured dishes from MySQL, special offers, restaurant story, customer testimonials, and contact details.
- **Food Menu:** Live search by dish name/description, category filter pills & dropdown, price sorting (Low → High, High → Low, Name A–Z), LKR pricing, availability indicators, and AJAX Add-to-Cart.
- **Food Details:** Full dish imagery, description, preparation time, vegetarian/availability badges, quantity selector, and related dishes.
- **Shopping Cart:** Interactive AJAX quantity updates (`+` / `-`), remove & clear confirmation dialogs, live navbar badge, free-delivery threshold progress, and **server-side price validation** directly from MySQL.
- **Customer Authentication:** Registration with server-side validation, duplicate email protection, `password_hash()`, secure login with `password_verify()` and `session_regenerate_id(true)`, and CSRF-protected logout.
- **Checkout & Order Confirmation:** Protected checkout form, atomic PDO transaction creating `orders`, `order_items` (with snapshotted historical prices), and `payments` (`Cash on Delivery` — clearly recorded as `unpaid` until collected), generating unique order numbers (`SG-YYYYMMDD-XXXX`).
- **Customer Dashboard & Order Tracking:** Account summary tiles, profile editing, password change, filterable order history, and a visual 6-stage tracking stepper (`Pending → Confirmed → Preparing → Ready → Out for Delivery → Delivered`, plus `Cancelled`). Strict ownership checks prevent viewing other customers' orders.
- **About & Contact Pages:** Restaurant story plus a CSRF-protected Contact Us form saved directly to MySQL (`contact_messages`).

### Admin Panel (`/admin/`)
- **Secure Admin Login:** Separate session namespace, `password_verify()`, session regeneration, and Role-Based Access Control (`super_admin`, `manager`, `staff`).
- **Admin Dashboard:** 6 live KPI cards (Total Revenue, Total Orders, Total Customers, Total Food Items, Pending Orders, Completed Orders), daily & monthly sales summaries, Chart.js **7-Day Revenue Trend** and **Order Status Distribution** charts, plus recent orders & customers tables.
- **Food Management (CRUD):** Add, edit, delete, search/filter dishes, quick toggle availability, and upload food images validated by real MIME type (`finfo`), image integrity (`getimagesize`), 2 MB size cap, safe random filename, and upload-directory `.htaccess` script execution blocking.
- **Category Management (CRUD):** Add, edit, list categories with dish counts, and **prevent deletion** of any category still referenced by menu items.
- **Order Management:** Search by order number/customer/phone, filter by status, inspect full line items & delivery details, update order status across all 7 statuses, cancel orders, and mark Cash-on-Delivery payments as `Paid`, `Unpaid`, or `Refunded`.
- **Customer Management & Inbox:** Search registered customers, inspect customer profiles & lifetime order history, activate/suspend accounts, and review incoming Contact Us messages.

---

## 4. Technology Stack

| Layer | Technology |
| :--- | :--- |
| **Frontend** | HTML5, CSS3 (Custom Properties, Grid, Flexbox), Vanilla JavaScript (ES6+, Fetch API) |
| **Icons & Charts** | Font Awesome 6 Free, Chart.js 4 (Admin Dashboard) |
| **Backend** | Core PHP 8+ (Strict Types, Native Sessions, `finfo`, `password_hash`) |
| **Database** | MySQL / MariaDB via PHP PDO (Prepared Statements & Transactions) |
| **Local Server** | XAMPP (Apache + MariaDB + PHP 8+) on Windows 10/11 |
| **Version Control** | Git & GitHub |

---

## 5. Screenshots

> Capture screenshots of your running local XAMPP instance and place them in `screenshots/` to display them here on GitHub!

| Customer Homepage | Food Menu & Filters |
| :---: | :---: |
| ![Homepage](screenshots/homepage.png) | ![Food Menu](screenshots/menu.png) |

| Shopping Cart & Checkout | Admin Dashboard & Charts |
| :---: | :---: |
| ![Cart & Checkout](screenshots/checkout.png) | ![Admin Dashboard](screenshots/admin-dashboard.png) |

---

## 6. Database Structure (`restaurant_db`)

The normalized schema lives in [`database/database.sql`](database/database.sql) using `InnoDB` and `utf8mb4_unicode_ci`:

1. **`admins`** — Admin accounts (`username`, `email`, `password_hash`, `role`, `is_active`, `last_login_at`).
2. **`customers`** — Customer profiles (`full_name`, unique `email`, `phone`, `password_hash`, `address`, `city`, `is_active`).
3. **`categories`** — Menu categories (`name`, `slug`, `description`, `display_order`, `is_active`).
4. **`menu_items`** — Dishes linked via `category_id` (`ON DELETE RESTRICT`) with `DECIMAL(10,2)` LKR prices, image path, prep time, and availability flags.
5. **`orders`** — Customer order headers (`order_number`, `customer_id`, delivery fields, server-calculated totals, 7-state `status` enum).
6. **`order_items`** — Order line items linking `orders` (`ON DELETE CASCADE`) and `menu_items` (`ON DELETE SET NULL`), snapshotting `item_name` and `unit_price` at purchase time.
7. **`payments`** — Payment tracking per order (`cash_on_delivery`, `unpaid`/`paid`/`refunded`, `amount`, `paid_at`).
8. **`contact_messages`** — Inquiries submitted through `contact.php`.

---

## 7. Installation & Running with XAMPP (Windows 10/11)

### Step 1: Install XAMPP
1. Download **XAMPP for Windows (PHP 8.2+)** from [apachefriends.org](https://www.apachefriends.org).
2. Install to `C:\xampp` and open **XAMPP Control Panel**.
3. Click **Start** next to **Apache** and **MySQL**.

### Step 2: Clone or Link the Project into `htdocs`
- **Option A (Clone directly into `htdocs`):**
  ```powershell
  cd C:\xampp\htdocs
  git clone https://github.com/Ammar0204/restaurant-management-system.git
  ```
- **Option B (Keep your repo on `D:\` using a Windows Directory Junction):**
  Open Command Prompt **as Administrator** and run:
  ```cmd
  mklink /J "C:\xampp\htdocs\restaurant-management-system" "D:\restaurant-management-system\restaurant-management-system"
  ```

### Step 3: Configure Local Database Credentials (Never Committed to Git)
1. Copy `config/config.local.example.php` and rename the copy to `config/config.local.php`.
2. Edit `config/config.local.php` with your MySQL settings (for default XAMPP: host `127.0.0.1`, database `restaurant_db`, user `root`, password `''`).
3. `config/config.local.php` is listed in `.gitignore`, so your credentials will never be pushed to GitHub.

### Step 4: Import the MySQL Database
1. Open [http://localhost/phpmyadmin](http://localhost/phpmyadmin).
2. Click the **Import** tab → **Choose File** → select `database/database.sql`.
3. Click **Import** at the bottom.
4. Confirm the `restaurant_db` database appears with all **8 tables** and **10 seeded Sri Lankan food items**.

### Step 5: Open the Website
Visit:
- **Customer Website:** [http://localhost/restaurant-management-system/](http://localhost/restaurant-management-system/)
- **Admin Panel:** [http://localhost/restaurant-management-system/admin/](http://localhost/restaurant-management-system/admin/)

---

## 8. Secure First-Time Admin Setup

For security, **no plain-text admin password is stored in `database.sql` or GitHub**.

1. Visit [http://localhost/restaurant-management-system/admin/setup-admin.php](http://localhost/restaurant-management-system/admin/setup-admin.php) from your local computer (`localhost` only).
2. Enter your full name, admin username, email, and a strong password (8+ characters).
3. Submit the form — PHP hashes your password with `password_hash()` and stores your `super_admin` account.
4. **Important:** Immediately **delete `admin/setup-admin.php`** after creating your administrator account. (The script also automatically locks itself once an admin exists.)
5. Sign in at [http://localhost/restaurant-management-system/admin/login.php](http://localhost/restaurant-management-system/admin/login.php).

---

## 9. Customer Usage Guide

1. Browse featured dishes on the Homepage or open **Food Menu** to search, filter by category, and sort by LKR price.
2. Click any dish to view **Food Details**, pick a quantity, and click **Add to Cart**.
3. Open **Cart** to adjust quantities or remove items, then click **Proceed to Checkout**.
4. Register a new account (or sign in), confirm your Colombo delivery address, and place your **Cash on Delivery** order.
5. Visit **My Dashboard → My Orders** to watch live order status updates made from the Admin Panel.

---

## 10. Security Highlights

- **SQL Injection Prevention:** 100% PDO native prepared statements (`ATTR_EMULATE_PREPARES => false`).
- **Password Security:** `password_hash(..., PASSWORD_DEFAULT)` and `password_verify()`.
- **CSRF Protection:** Per-session 256-bit tokens verified with `hash_equals()` on all state-changing forms and AJAX cart calls.
- **XSS Prevention:** All dynamic HTML output escaped via `e()` (`htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`).
- **Session Hardening:** `HttpOnly`, `SameSite=Lax`, `use_strict_mode=1`, separate customer/admin session keys, and `session_regenerate_id(true)` after login.
- **Server-Side Checkout Integrity:** Prices and totals are recalculated from MySQL inside a database transaction (`beginTransaction` / `commit` / `rollBack`).
- **Upload Defense-in-Depth:** Real MIME inspection (`finfo`), `getimagesize()` check, 2 MB limit, randomized filenames, and `uploads/food/.htaccess` disabling PHP execution.
- **Access Control:** Protected `config/`, `includes/`, and `database/` via `.htaccess`, RBAC admin guards, and strict customer ownership checks on order tracking.

---

## 11. Future Improvements

- Online payment gateway integration (PayHere Sri Lanka sandbox/live).
- Table reservation & dine-in QR menu module.
- Email/SMS order status notifications and printable PDF invoices.
- Promo codes / discount coupons and loyalty points.
- Kitchen Display Screen (KDS) auto-refresh view.

---

## 12. Developer Information

- **Developer:** Ammar (`@Ammar0204`)
- **GitHub Repository:** `https://github.com/Ammar0204/restaurant-management-system`
- **Purpose:** Web Development Internship Portfolio Project (Sri Lanka)
