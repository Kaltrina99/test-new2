# BML Cars — Dealership Marketplace

A full-featured car dealership platform built with PHP 8.2, MySQL, and vanilla JavaScript. Customers can browse, save, and track discounted listings. Admins manage inventory, pricing, contracts, and user accounts from a single dashboard.

---

## Table of Contents

- [Project Structure](#project-structure)
- [Features](#features)
- [Database Schema](#database-schema)
- [Installation](#installation)
- [Usage](#usage)
- [Pages & Endpoints](#pages--endpoints)
- [Security](#security)

---

## Project Structure

```
bml-cars/
├── index.php                  # Public landing / login gate
├── login_register.php         # Login and registration handler
├── logout.php                 # Session destroy
├── user_page.php              # User car browse & favorites
├── car_details.php            # Single car detail view
├── admin_page.php             # Admin dashboard (tabs)
├── ct_editor.php              # Hidden contract template editor (Ctrl+Shift+K)
├── generate_contract.php      # Contract download endpoint
├── stop_impersonate.php       # End admin impersonation session
├── toggle_favorite.php        # AJAX favorite toggle
├── favorite.php               # Favorite redirect helper
├── get_car_data.php           # JSON — car data for charts
├── get_price_history.php      # JSON — price history
├── get_discount_trends.php    # JSON — discount trends
├── get_top_discounted.php     # JSON — top discounted cars
├── auth.php                   # isAdmin() helper
├── config.php                 # Environment-based DB configuration
├── create_admin.php           # CLI-only first-admin setup
├── test_connection.php        # Connection diagnostics
│
├── js/
│   ├── script.js              # Index / landing page JS
│   ├── user_page.js           # User browse page JS
│   ├── admin_page.js          # Admin dashboard JS
│   └── car_details.js        # Car details JS
│
├── css/
│   ├── style.css              # Landing page styles
│   ├── user_page.css          # User page styles
│   ├── admin_page.css         # Admin dashboard styles
│   └── car_details.css       # Car details styles
│
├── components/
│   ├── admin_navbar.php
│   ├── admin_tabs.php
│   ├── admin_alerts.php
│   ├── admin_tab_dashboard.php
│   ├── admin_tab_cars.php
│   ├── admin_tab_pricing.php
│   ├── admin_tab_users.php
│   ├── admin_tab_actions.php
│   ├── admin_modals.php
│   ├── details_navbar.php
│   ├── user_navbar.php
│   └── notification_dropdown.php
│
├── includes/
│   ├── generate_contract.php  # generateContract() function
│   └── notification_service.php
│
├── assets/                    # Static assets (logo, icons)
├── uploads/                   # Car images (writable)
├── final_schema.sql           # Full database schema and contract defaults
└── alter_cars_table.sql       # Legacy migration reference
```

---

## Features

### Users
- Register / login with hashed passwords
- Browse cars with search, price filter, fuel/status filter, and sort
- Save favorites — persistent per account
- View full car details with image gallery, specs, and price history chart
- Receive in-app notifications when a favorited car is discounted or sold
- Compare up to 3 cars side-by-side

### Admin Dashboard (tabs)
| Tab | What it does |
|---|---|
| **Dashboard** | Stats cards, daily view chart, top viewed/favorited lists, Excel export |
| **Manage Cars** | Add, edit, delete cars; multi-image upload; mark as sold (auto-generates contract) |
| **Price History** | Full audit log of every price change; revert any change |
| **Users** | List all accounts with avatar initials; edit name/email/role/password; activate/deactivate; impersonate |
| **Actions Needed** | Listings older than 100 days flagged for review |

### Contract System
- Selling a car auto-generates a `.doc` contract for download
- Contract content (seller info, payment terms, legal clauses) is fully editable via the hidden editor at `ct_editor.php` (access: **Ctrl + Shift + K** on any admin page)
- Content stored in the `contract_settings` DB table — no code changes needed to update wording

### Admin Impersonation
- Admin can browse the site as any active non-admin user
- A purple banner appears at the top with a "Return to Admin" button
- Session is fully restored on exit — no data is changed

---

## Database Schema

### Tables

#### `users`
| Column | Type | Notes |
|---|---|---|
| id | INT UNSIGNED PK | Auto-increment |
| name | VARCHAR(120) | |
| email | VARCHAR(190) UNIQUE | Primary login identifier |
| password | VARCHAR(255) | `password_hash()` bcrypt |
| role | ENUM('user','admin') | Default `user` |
| is_active | TINYINT(1) | 1 = active, 0 = deactivated |
| created_at | TIMESTAMP | |

#### `cars`
| Column | Type | Notes |
|---|---|---|
| id | INT UNSIGNED PK | |
| name | VARCHAR(160) | |
| model | VARCHAR(160) | |
| year | INT | |
| price | DECIMAL(12,2) | Current sale price |
| description | TEXT | |
| fuel_type | VARCHAR(50) | Default `Gasoline` |
| mileage | INT UNSIGNED | km |
| transmission | ENUM | Manual / Automatic / Semi-Automatic |
| color | VARCHAR(60) | |
| status | ENUM | active / sold / inactive |
| sold_date | DATETIME | Set when marked sold |
| view_count | INT UNSIGNED | |
| favorite_count | INT UNSIGNED | |
| created_at / updated_at | TIMESTAMP | |

#### `car_images`
One-to-many with `cars`. Stores filenames relative to `uploads/`.

#### `favorites`
Junction table — `user_email` + `car_id`, unique constraint.

#### `price_history`
Full audit log — old/new price, discount amount/%, changed_by, change_type (`discount` / `revert` / `manual`).

#### `car_views`
Per-IP view tracking with timestamp (used for daily view chart).

#### `user_notifications`
Per-user, per-car, per-type (`discount` / `sold` / `general`). Unique constraint prevents duplicates.

#### `admin_notifications`
System-level alerts (e.g. stale listings).

#### `contract_settings`
Key-value store for editable contract template fields:

| Key | Description |
|---|---|
| seller_name | Company name shown in contract header |
| seller_address | Address line |
| seller_phone | Contact phone |
| seller_email | Contact email |
| payment_terms | Section 3 payment paragraph |
| section_condition | Section 4 — vehicle condition clause |
| section_transfer | Section 5 — ownership transfer clause |
| section_delivery | Section 6 — delivery conditions (one per line → bullet list) |
| section_governing | Section 7 — governing law |
| section_important | Important notice box |
| footer_note | Contract footer text |

---

## Installation

### Requirements
- PHP 8.0+
- MySQL 8.0+
- Apache (XAMPP recommended on Windows)

### Steps

1. **Copy files** to `C:\xampp\htdocs\bml-cars\` (or your web root)

2. **Import the schema**
   ```sql
   SOURCE final_schema.sql;
   ```
   This creates the database, tables, and default contract settings. It does not create an administrator account.

3. **Configure the database** using environment variables. `config.php` keeps local defaults for development; set these variables in the web server environment for deployment:
   - `BML_DB_HOST`
   - `BML_DB_USER`
   - `BML_DB_PASSWORD`
   - `BML_DB_NAME`

   Do not commit production credentials to the repository.

4. **Create the first administrator** from a terminal, not through the web server. Set `BML_ADMIN_EMAIL`, `BML_ADMIN_PASSWORD`, and optionally `BML_ADMIN_NAME` in the environment, using a unique password of at least 12 characters, then run:
   ```powershell
   php .\create_admin.php
   ```
   The command refuses to overwrite an existing account and never displays the password.

5. **Make `uploads/` writable** by the web server user.

---

## Usage

### Regular users
1. Register at `index.php` or `login_register.php`
2. Browse cars, use filters, click any car to open details
3. Save favorites with the ❤️ button
4. Receive notifications in the bell dropdown when saved cars are discounted

### Admins
1. Login — redirects to `admin_page.php`
2. **Add cars**: Cars tab → Add New Car
3. **Edit / discount**: click Edit on any car, change the price
4. **Mark as sold**: Sold button → fill buyer details → contract downloads automatically
5. **Manage users**: Users tab — edit, deactivate, or impersonate any account
6. **Edit contract wording**: press **Ctrl + Shift + K** anywhere in the admin panel

---

## Pages & Endpoints

| File | Method | Purpose |
|---|---|---|
| `index.php` | GET | Public landing / login gate |
| `login.php` | POST | Authenticate user |
| `login_register.php` | GET/POST | Registration form |
| `logout.php` | GET | Destroy session |
| `user_page.php` | GET | Browse listings (requires login) |
| `car_details.php` | GET `?id=` | Single car detail |
| `admin_page.php` | GET/POST | Admin dashboard |
| `ct_editor.php` | GET/POST | Contract template editor (admin only) |
| `generate_contract.php` | GET | Stream contract `.doc` download (admin only) |
| `stop_impersonate.php` | GET | Restore admin session |
| `toggle_favorite.php` | POST | Add / remove favorite (JSON response) |
| `get_car_data.php` | GET | JSON — car stats |
| `get_price_history.php` | GET | JSON — price history for a car |
| `get_discount_trends.php` | GET | JSON — discount trend chart data |
| `get_top_discounted.php` | GET | JSON — top discounted listings |

---

## Security

- **Passwords**: `password_hash()` / `password_verify()` (bcrypt)
- **SQL injection**: MySQLi prepared statements throughout
- **XSS**: `htmlspecialchars()` on all user-supplied output
- **Access control**: Every admin endpoint checks `$_SESSION['role'] === 'admin'` and redirects otherwise
- **File uploads**: Extension whitelist (jpg/jpeg/png/webp/gif), random filename, stored outside web root logic
- **Impersonation safety**: Admin session backed up in `$_SESSION['_admin_backup']` — original credentials never lost

---

*BML Cars — Built with PHP, MySQL & vanilla JS*
