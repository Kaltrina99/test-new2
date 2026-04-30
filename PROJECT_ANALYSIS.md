# 🚗 Car Marketplace Platform - Complete Project Analysis

**Project Type**: Full-Stack Web Application  
**Technology Stack**: PHP 7+ | MySQL 5.7+ | HTML5 | CSS3 | JavaScript (Vanilla)  
**Database**: MySQL (`users_db`)  
**Architecture**: MVC-like with AJAX Backend Integration  
**Last Updated**: 2026

---

## 📋 Table of Contents

1. [Project Overview](#project-overview)
2. [Database Schema](#database-schema)
3. [Application Architecture](#application-architecture)
4. [Core Business Logic](#core-business-logic)
5. [User Roles & Permissions](#user-roles--permissions)
6. [Feature Breakdown](#feature-breakdown)
7. [File Structure & Responsibilities](#file-structure--responsibilities)
8. [API Endpoints & AJAX Handlers](#api-endpoints--ajax-handlers)
9. [Data Flow](#data-flow)
10. [Security Implementation](#security-implementation)
11. [Key Algorithms](#key-algorithms)
12. [Deployment Information](#deployment-information)

---

## 🎯 Project Overview

### Purpose
A modern, full-featured car marketplace platform that enables users to browse, favorite, and track discounted cars while providing administrators with comprehensive management tools and analytics.

### Core Business Model
- **B2C Marketplace**: Buyers browse and purchase cars from listings
- **Inventory Management**: Admins manage car catalog with real-time pricing
- **Price Tracking**: Automated price history and discount notifications
- **User Engagement**: Favorites system with personalized notifications
- **Sales Tracking**: Contract generation and order management

### Key Objectives
1. Provide users with a transparent car shopping experience
2. Enable admins to manage inventory efficiently
3. Track price trends and discount effectiveness
4. Generate personalized notifications for user engagement
5. Maintain complete audit trail of all transactions and price changes

### Target Users
- **End Users**: Individual car buyers looking for deals
- **Admins**: Dealership managers and sellers
- **Analysts**: Management reviewing market trends

### Technology Rationale
- **PHP**: Server-side logic and session management
- **MySQL**: Relational data with complex queries
- **Vanilla JavaScript**: Lightweight, no external dependencies
- **AJAX**: Real-time updates without page reload
- **Bootstrap (assumed)**: Responsive UI framework

---

## 🗄️ Database Schema

### Database Connection
```
Database Name: users_db
Host: localhost
User: root
Password: (empty)
Charset: utf8mb4
```

### Tables Overview

#### 1. **users** - User Account Management
```sql
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL (hashed with PASSWORD_DEFAULT),
    role ENUM('user', 'admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```
**Purpose**: Store user accounts and authentication credentials  
**Relationships**: Referenced by `favorites`, `user_notifications`  
**Key Business Rules**:
- Email must be unique
- Passwords are hashed using PHP's `PASSWORD_DEFAULT` (bcrypt)
- Role determines access level (user vs admin)
- All new registrations default to 'user' role

---

#### 2. **cars** - Vehicle Inventory
```sql
CREATE TABLE cars (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    model VARCHAR(255),
    year INT,
    price DECIMAL(10, 2) NOT NULL,
    fuel_type VARCHAR(50) DEFAULT 'Gasoline',
    description TEXT,
    status ENUM('active', 'sold', 'inactive') DEFAULT 'active',
    favorite_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    sold_date DATETIME DEFAULT NULL
);
```
**Purpose**: Store vehicle inventory and metadata  
**Relationships**: Referenced by `car_images`, `price_history`, `favorites`  
**Key Fields**:
- `name`: Vehicle display name (e.g., "2022 Toyota Camry")
- `model`: Vehicle model (e.g., "Camry")
- `year`: Manufacturing year
- `price`: Current price (DECIMAL for financial accuracy)
- `fuel_type`: Fuel type for filtering
- `status`: Inventory status tracking
- `favorite_count`: Denormalized count for performance
- `sold_date`: Timestamp when car was marked as sold

**Key Business Rules**:
- Status determines visibility in listings
- Favorite count updated atomically with favorites table
- Price in `cars` table is current price (historical prices in `price_history`)

---

#### 3. **car_images** - Vehicle Photo Gallery
```sql
CREATE TABLE car_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    car_id INT NOT NULL,
    image VARCHAR(255) NOT NULL (filename),
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (car_id) REFERENCES cars(id) ON DELETE CASCADE
);
```
**Purpose**: Store multiple images per vehicle for gallery display  
**Relationships**: Belongs to `cars` table  
**Key Features**:
- One-to-Many relationship with cars
- Files stored in `/uploads/` directory
- Display order for gallery sequencing
- CASCADE delete ensures cleanup when car is deleted

**Storage Location**: `/uploads/` directory  
**File Types Supported**: PNG, JPG, JPEG, GIF, WebP (assumed)

---

#### 4. **price_history** - Price Change Audit Trail
```sql
CREATE TABLE price_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    car_id INT NOT NULL,
    old_price DECIMAL(10, 2) NOT NULL,
    new_price DECIMAL(10, 2) NOT NULL,
    discount_amount DECIMAL(10, 2) GENERATED AS (old_price - new_price) STORED,
    discount_percentage INT GENERATED AS (ROUND(((old_price - new_price) / old_price) * 100)) STORED,
    changed_by VARCHAR(255), -- Admin email who made the change
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (car_id) REFERENCES cars(id) ON DELETE CASCADE,
    INDEX idx_car_id (car_id),
    INDEX idx_changed_at (changed_at)
);
```
**Purpose**: Maintain complete audit trail of all price changes  
**Relationships**: Belongs to `cars` table  
**Generated Columns** (MySQL 5.7+):
- `discount_amount`: Automatically calculated
- `discount_percentage`: Percentage off automatically calculated

**Key Business Rules**:
- **Historical Data**: Every price change is recorded
- **Audit Trail**: Tracks who changed prices and when
- **Discount Calculation**: Real-time calculation prevents manual entry errors
- **Notifications**: Used to trigger discount alerts to users

**Query Performance**:
- Indexed on `car_id` for fast lookups
- Indexed on `changed_at` for time-range queries

---

#### 5. **favorites** - User Favorite Cars
```sql
CREATE TABLE favorites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_email VARCHAR(255) NOT NULL,
    car_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_favorite (user_email, car_id),
    FOREIGN KEY (car_id) REFERENCES cars(id) ON DELETE CASCADE,
    INDEX idx_user_email (user_email)
);
```
**Purpose**: Track user-specific favorite cars  
**Relationships**: Links users to cars (Many-to-Many)  
**Key Features**:
- UNIQUE constraint prevents duplicate favorites per user
- Linked via email instead of user ID for flexibility
- Indexed on email for fast user lookups

**Key Business Logic**:
- When added: Increment `cars.favorite_count`
- When removed: Decrement `cars.favorite_count`
- Used to generate personalized notifications
- Provides data for user dashboard

---

#### 6. **user_notifications** - Notification Read Status
```sql
CREATE TABLE user_notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_email VARCHAR(255) NOT NULL,
    car_id INT NOT NULL,
    notification_type ENUM('discount', 'sold', 'status_change') DEFAULT 'discount',
    is_read BOOLEAN DEFAULT 0,
    read_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_notification (user_email, car_id, notification_type),
    INDEX idx_user_email (user_email),
    INDEX idx_is_read (is_read)
);
```
**Purpose**: Track notification read/unread status per user  
**Relationships**: User-specific notification tracking  
**Notification Types**:
- `discount`: Price reduction on favorited car
- `sold`: Favorited car marked as sold
- `status_change`: Car status changed

**Key Features**:
- UNIQUE constraint prevents duplicate notification records
- `read_at` timestamp tracks when user viewed notification
- Used to calculate unread notification count

---

## 🏗️ Application Architecture

### System Architecture Diagram
```
┌─────────────────────────────────────────────────────────────┐
│                      CLIENT LAYER                            │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐      │
│  │  Login Form  │  │  Home Page   │  │  Admin Panel │      │
│  │ (HTML/CSS)   │  │ (Responsive) │  │ (Dashboard)  │      │
│  └──────┬───────┘  └──────┬───────┘  └──────┬───────┘      │
│         │                 │                 │               │
│         └─────────────────┼─────────────────┘               │
│                           │                                  │
│         ┌─────────────────▼────────────────┐               │
│         │  AJAX Handler (JavaScript)      │               │
│         │ • Favorite Toggle                │               │
│         │ • Notifications Fetch            │               │
│         │ • Real-time Updates              │               │
│         └──────────────┬────────────────────┘               │
└────────────────────────┼──────────────────────────────────┘
                         │
        ┌────────────────▼────────────────┐
        │   HTTP / JSON REQUESTS          │
        │   (POST, GET, AJAX)             │
        └────────────────┬────────────────┘
                         │
┌────────────────────────▼──────────────────────────────────┐
│              SERVER LAYER (PHP)                           │
│  ┌──────────────────────────────────────────────────┐   │
│  │  HTTP Routing & Request Handling                │   │
│  │  • session_start()                              │   │
│  │  • Authentication checks                        │   │
│  │  • Role-based access control                    │   │
│  └───┬──────────────────────────────────────────────┘   │
│      │                                                    │
│  ┌───▼──────────────────────────────────────────────┐   │
│  │  Business Logic Layer                           │   │
│  │  • User Authentication                          │   │
│  │  • Favorite Management                          │   │
│  │  • Price Change Logic                           │   │
│  │  • Notification Generation                      │   │
│  │  • Contract Generation                          │   │
│  └───┬──────────────────────────────────────────────┘   │
│      │                                                    │
│  ┌───▼──────────────────────────────────────────────┐   │
│  │  Data Access Layer (mysqli)                     │   │
│  │  • Query execution                              │   │
│  │  • Data validation                              │   │
│  │  • Transaction handling                         │   │
│  └──────────────────────────────────────────────────┘   │
└────────────────────────┬──────────────────────────────────┘
                         │
        ┌────────────────▼────────────────┐
        │   MySQL Queries / CRUD Ops     │
        └────────────────┬────────────────┘
                         │
┌────────────────────────▼──────────────────────────────────┐
│              DATABASE LAYER (MySQL)                       │
│  ┌──────────────────────────────────────────────────┐   │
│  │  users | cars | car_images                      │   │
│  │  price_history | favorites | user_notifications│   │
│  └──────────────────────────────────────────────────┘   │
│                                                           │
│  ┌──────────────────────────────────────────────────┐   │
│  │  Data Persistence & Indexing                    │   │
│  │  • Primary Keys                                 │   │
│  │  • Foreign Keys                                 │   │
│  │  • Indexes for Performance                      │   │
│  └──────────────────────────────────────────────────┘   │
└───────────────────────────────────────────────────────────┘
```

### Design Patterns Used

1. **MVC-like Pattern**: Separation of concerns
   - View: HTML/CSS templates in PHP files
   - Controller: PHP request handlers
   - Model: Database operations

2. **Singleton Pattern**: Database connection
   - Single `$conn` instance created in `config.php`
   - Required in all files needing database access

3. **Observer Pattern**: Notification system
   - Price changes trigger notifications
   - Favorites system observes car status changes

4. **Factory Pattern**: Dynamic content generation
   - Car listings generated dynamically from database
   - Images loaded and arranged on-the-fly

5. **Strategy Pattern**: Role-based access
   - Different UI/features for 'user' vs 'admin' roles
   - Conditional rendering based on `$_SESSION['role']`

### Request Flow
```
1. User Action (Click, Form Submit)
   ↓
2. JavaScript Event Handler
   ↓
3. AJAX Request to PHP Endpoint
   ↓
4. PHP File (e.g., toggle_favorite.php)
   - Check Authentication
   - Validate Input
   - Execute Business Logic
   - Query Database
   ↓
5. JSON Response
   ↓
6. JavaScript Process Response
   ↓
7. DOM Update / UI Feedback
```

---

## 💼 Core Business Logic

### 1. Authentication System

#### Registration Process
```php
File: login_register.php (POST: register)

Flow:
1. User submits form with name, email, password
2. Validate email not already registered
3. Hash password using PASSWORD_DEFAULT (bcrypt)
4. Set default role = 'user' (security measure)
5. Insert into users table
6. Redirect to login form

Security:
- Password hashing: PASSWORD_DEFAULT (auto bcrypt)
- Email uniqueness enforced at DB level
- New users always 'user' role (can't register as admin)
- SQL Injection vulnerable: uses real_escape_string (should use prepared statements)
```

#### Login Process
```php
File: login_register.php (POST: login)

Flow:
1. User submits email and password
2. Query users table by email
3. If found: verify password using password_verify()
4. If verified: set session variables
   - $_SESSION['name'] = user name
   - $_SESSION['email'] = user email
   - $_SESSION['role'] = user role
5. Redirect based on role:
   - admin → admin_page.php
   - user → index.php

Session Variables Available:
- $_SESSION['email']: User email (primary identifier)
- $_SESSION['name']: Display name
- $_SESSION['role']: 'user' or 'admin'
- $_SESSION['active_form']: Current active form ('login' or 'register')
```

#### Logout Process
```php
File: logout.php

Flow:
1. Destroy all session data
2. Redirect to index.php
```

#### Authorization Check
```php
File: auth.php

Functions:
- isAdmin(): Returns true if role === 'admin'
- Must be included in protected pages
- Used to guard admin_page.php access

Check Implementation:
if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}
```

---

### 2. Car Management System

#### Car Listing (Read)
```php
File: index.php

Logic:
1. Load all cars from cars table with status='active'
2. For each car:
   - Fetch images from car_images table
   - Get latest price from price_history
   - Calculate current discount percentage
   - Check if user has favorited
3. Display in grid/list format with filters

Optimization:
- Price history indexed by car_id
- Favorite count denormalized in cars table
- Images ordered by display_order
```

#### Car Details (Read)
```php
File: car_details.php, get_car_data.php (AJAX)

Logic:
1. Get car_id from URL/request
2. Query cars table for vehicle details
3. Get all car_images (full gallery)
4. Get price_history for price trend
5. Get original price (max old_price from history)
6. Calculate discount metrics:
   - Current discount percentage
   - Price reduction amount
   - Discount trend (last 7 days)
7. Return JSON with car data and images

Response Format:
{
    success: true,
    car: { id, name, model, year, price, fuel_type, ... },
    images: [ { id, image, ... }, ... ]
}
```

#### Car Creation (Create) - Admin Only
```php
File: admin_page.php (POST: add_car)

Logic:
1. Check admin role
2. Validate input:
   - name, model, year, price, fuel_type, description
3. Insert into cars table
4. Handle image uploads:
   - Save to /uploads/ directory
   - Insert records into car_images table
5. Create initial price_history record
6. Display success message

Image Handling:
- Multiple file uploads supported
- Files stored with filename
- Order preserved via display_order field
- Physical files in /uploads/ directory
```

#### Car Update (Update) - Admin Only
```php
File: admin_page.php (POST: edit_car)

Logic:
1. Check admin role
2. Get existing car data
3. Update fields:
   - name, model, year, price, fuel_type, description, status
4. If price changed:
   - Create price_history record
   - Calculate discount_percentage
   - Store old_price and new_price
   - Trigger notifications to users with favorites
5. Handle image updates:
   - Add new images to car_images
   - Delete removed images
   - Update display order
6. Update timestamp

Price Change Handling:
- Automatic price_history entry on any price update
- Discount percentage calculated automatically
- Triggers notifications for favorited cars
```

#### Car Deletion (Delete) - Admin Only
```php
File: admin_page.php (POST: delete_car)

Logic:
1. Check admin role
2. Get car_id
3. Delete car_images (CASCADE delete via FK)
4. Delete price_history (CASCADE delete via FK)
5. Delete favorite entries
6. Delete car from cars table
7. Clean up uploaded image files

Cascade Behavior:
- Images deleted from filesystem
- Related records cleaned up
- Notifications cleared for users
```

---

### 3. Favorites System

#### Toggle Favorite (AJAX)
```php
File: toggle_favorite.php (POST: AJAX)

Logic:
1. Check user authentication
2. Get car_id and user_email
3. Query favorites table:
   - If exists: DELETE favorite, decrement favorite_count
   - If not exists: INSERT favorite, increment favorite_count
4. Return JSON response

Response Format:
{
    success: true,
    is_favorited: boolean,
    message: "Added/Removed from favorites",
    favorite_count: integer,
    button_text: "❤️ Remove/🤍 Add to Favorites",
    button_class: "primary/outline"
}

Key Features:
- Per-user favorites (stored by email)
- Favorite count maintained as denormalized field
- Atomic operations (count updated with favorite)
- Real-time UI feedback
```

#### View Favorites (User Dashboard)
```php
File: user_page.php

Logic:
1. Get user's email from session
2. Query favorites table for all car_ids
3. For each favorite:
   - Get car details
   - Get current images
   - Get latest price
   - Check for notifications
4. Display only favorited cars
5. Show unread notification count
6. Allow batch mark as read

Notification Integration:
- Check for price discounts on favorites
- Check for sold status changes
- 7-day window for recent notifications
- Unread status tracked in user_notifications table
```

---

### 4. Price History & Discount System

#### Price Change Flow
```php
File: admin_page.php (UPDATE price)

Trigger: When admin updates car price

Logic:
1. Get car_id and new price
2. Get current price from cars table (old_price)
3. Create price_history record:
   - car_id
   - old_price (from cars table)
   - new_price (new value)
   - discount_amount = old_price - new_price (GENERATED)
   - discount_percentage = ((old - new) / old) * 100 (GENERATED)
   - changed_by = $_SESSION['email']
   - changed_at = NOW()
4. Update cars table with new price
5. Trigger notifications system
6. Update admin dashboard

Generated Fields:
- Database automatically calculates discount metrics
- Prevents manual calculation errors
- Ensures consistency across queries
```

#### Discount Calculation
```sql
-- Real-time calculation in queries
ROUND(((old_price - new_price) / old_price) * 100) as discount_percentage

Example:
- old_price = $50,000
- new_price = $40,000
- discount_percentage = ((50000 - 40000) / 50000) * 100 = 20%

Original Price Logic:
- Get MAX(old_price) from price_history for the car
- This represents the highest price ever
- Used for "original price" display to customers
```

#### Price History Query
```php
File: get_price_history.php (AJAX)

Logic:
1. Get car_id from request
2. Query price_history ordered DESC by changed_at
3. Return all historical prices with timestamps

Response Format:
[
    { id, car_id, old_price, new_price, discount_percentage, changed_at },
    ...
]

Used for:
- Price trend charts/graphs
- Showing customer historical prices
- Admin audit trail
```

#### Top Discounted Cars
```php
File: get_top_discounted.php (AJAX)

Logic:
1. Query price_history for discount_percentage > 0
2. Join with cars table
3. Order by discount_percentage DESC
4. Limit to top 5
5. Return names and discount percentages

Query:
SELECT DISTINCT c.name, ph.discount_percentage
FROM price_history ph
JOIN cars c ON ph.car_id = c.id
WHERE ph.discount_percentage > 0
ORDER BY ph.discount_percentage DESC
LIMIT 5

Used for:
- Dashboard widget showing top deals
- Marketing/promotional display
```

#### Discount Trends
```php
File: get_discount_trends.php (AJAX)

Logic:
1. Query price_history for last 7 days
2. Group by DATE
3. Count discount occurrences
4. Calculate average discount percentage
5. Return trend data for charting

Query:
SELECT DATE(changed_at) as date,
       COUNT(*) as discount_count,
       AVG(discount_percentage) as avg_discount
FROM price_history
WHERE discount_amount > 0 AND changed_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
GROUP BY DATE(changed_at)

Response Format:
{
    dates: ["2026-04-10", "2026-04-11", ...],
    discount_counts: [3, 5, 2, ...],
    avg_discounts: [15.2, 12.8, 18.5, ...]
}

Used for:
- Analytics dashboard
- Trend visualization
- Business intelligence
```

---

### 5. Notification System

#### Notification Generation (Automatic)
```php
File: index.php, user_page.php

Trigger Points:
1. Price discount on favorited car
2. Favorited car marked as sold
3. Status change on favorited car

Discount Notification Logic:
```php
SELECT DISTINCT c.id, c.name, ph.old_price, ph.new_price,
       ROUND(((ph.old_price - ph.new_price) / ph.old_price) * 100) as discount_percentage
FROM price_history ph
JOIN cars c ON ph.car_id = c.id
WHERE ph.car_id IN ($user_fav_ids)
AND ph.new_price < ph.old_price
AND ph.changed_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
```

Sold Notification Logic:
```php
SELECT id, name, status, updated_at
FROM cars
WHERE id IN ($user_fav_ids)
AND status = 'sold'
AND updated_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
```

Notification Structure:
```php
[
    'id' => car_id,
    'name' => car_name,
    'type' => 'discount' | 'sold' | 'status_change',
    'message' => notification text,
    'date' => timestamp,
    'is_read' => boolean
]
```

#### Read Status Tracking
```php
File: user_page.php (POST: mark_read, mark_all_read)

Logic:
1. Track in user_notifications table
2. Each user-car-type combination tracked separately
3. UNIQUE constraint prevents duplicates
4. ON DUPLICATE KEY UPDATE allows state updates
5. read_at timestamp recorded

Query:
INSERT INTO user_notifications 
  (user_email, car_id, notification_type, is_read)
VALUES ('email@example.com', 123, 'discount', 1)
ON DUPLICATE KEY UPDATE is_read=1, read_at=NOW()

Unread Count Calculation:
Count where is_read = 0 for current user
```

#### Notification Display
```php
File: index.php, user_page.php

Display Rules:
1. Show unread count in header/badge
2. Display last 7 days of notifications
3. Mark as read on click
4. Sort by date descending
5. Show appropriate emoji/icons:
   - 🎉 Discount
   - 🔴 Sold
   - 📢 Status change

Unread Badge:
- Updates via AJAX
- Shows count of unread notifications
- Hides if count = 0
```

---

### 6. Contract Generation System

#### Word Document Contract
```php
File: admin_page.php

Function: generateContract($car, $customer_name, $customer_email, $customer_phone, $conn)

Features:
1. Professional document generation
2. Unique contract number: BML-YYYY-00000 (id padded)
3. Vehicle details table with specs
4. Customer information
5. Price breakdown:
   - Original price
   - Discount percentage
   - Final sale price
6. Terms and conditions
7. Signature fields
8. Footer with legal notice

Contract Data Included:
- Vehicle: name, model, year, fuel type
- Price: original, discount %, final price
- Customer: name, email, phone
- Date: contract generation date
- Contract ID: unique identifier

Output:
- HTML document
- Formatted for printing
- Professional styling with tables
- Ready for export to PDF

Usage:
- Shown to user when marking car as sold
- Downloadable for record keeping
- Proof of transaction
```

#### Contract Number Generation
```
Format: BML-YYYY-00000
Example: BML-2026-00123

Components:
- BML: Brand/Company prefix
- YYYY: Current year
- 00000: Car ID (5 digits, zero-padded)

Advantages:
- Human-readable
- Sortable by date
- Links to specific car
- Prevents duplicates (ID unique)
```

---

## 👥 User Roles & Permissions

### Role: USER
**Default role for all new registrations**

#### Permissions
- ✅ View active cars in marketplace
- ✅ View car details and price history
- ✅ Add/remove cars from favorites
- ✅ View personal favorites dashboard
- ✅ Receive discount notifications
- ✅ View price trends
- ✅ Mark notifications as read
- ❌ Create/edit/delete cars
- ❌ Access admin panel
- ❌ View admin analytics
- ❌ Generate contracts
- ❌ Manage other users

#### Associated Data
- Session: `$_SESSION['role'] == 'user'`
- Favorites: Personal list via `user_email`
- Notifications: Personal notifications via `user_email`

#### Key Features
1. **Marketplace Access**
   - Browse all active cars
   - Filter by fuel type, year, price range
   - Search by name/model

2. **Favorites Management**
   - Mark cars as favorite
   - View favorite-only listings
   - Get notifications on favorites

3. **Notifications**
   - Real-time discount alerts
   - Sold status notifications
   - 7-day rolling notification window
   - Read/unread status tracking

4. **Dashboard (user_page.php)**
   - View all favorited cars
   - See pending notifications
   - Track notification history
   - Mark as read individually or batch

---

### Role: ADMIN
**Manually assigned in database**

#### Permissions
- ✅ All USER permissions
- ✅ Create new car listings
- ✅ Edit car details
- ✅ Update car prices
- ✅ Delete cars
- ✅ Upload/manage car images
- ✅ Mark cars as sold/active/inactive
- ✅ Generate sales contracts
- ✅ View analytics dashboard
- ✅ View discount trends
- ✅ View top discounted cars
- ✅ Manage price history

#### Associated Data
- Session: `$_SESSION['role'] == 'admin'`
- Can create price_history records
- tracked_by: own email in price_history

#### Key Features
1. **Car Management (admin_page.php)**
   - Complete CRUD operations
   - Bulk operations
   - Image gallery management
   - Status workflow management

2. **Price Management**
   - Update prices with automatic history tracking
   - View price change audit trail
   - Analyze discount effectiveness
   - Set promotional discounts

3. **Analytics**
   - Top discounted cars widget
   - 7-day discount trends
   - Favorite count tracking
   - Sales conversion metrics

4. **Contract Management**
   - Generate professional contracts
   - Print/save contracts
   - Include customer information
   - Track sales agreements

#### Admin Panel Structure
- **Cars Tab**: CRUD for inventory
- **Analytics Tab**: Dashboard and charts
- **Settings Tab**: System configuration
- **Reports Tab**: Sales and trends

---

## ✨ Feature Breakdown

### 1. **Authentication & Authorization**
- Login/Register system
- Session-based auth
- Role-based access control (RBAC)
- Password hashing (bcrypt)
- Automatic redirect based on role

### 2. **Car Marketplace**
- Browse all active cars
- Detailed car information
- Multiple images per car
- Price display with history
- Real-time discount calculation
- Search and filtering

### 3. **Favorites System**
- Mark cars as favorite
- Per-user favorite tracking
- Favorite count display
- Favorite-specific dashboard
- Favorites used for notifications

### 4. **Price Tracking & History**
- Complete audit trail of all price changes
- Automatic discount calculation
- Historical price display
- Price trend visualization
- Original price tracking

### 5. **Notification System**
- Real-time discount alerts
- Sold status notifications
- 7-day notification window
- Read/unread status
- Unread count badge
- Batch read operations

### 6. **Admin Dashboard**
- Inventory management (CRUD)
- Image gallery management
- Price change tracking
- Analytics and trends
- Contract generation

### 7. **Analytics & Reporting**
- Top discounted cars
- 7-day discount trends
- Average discount metrics
- Discount count tracking
- Chart visualization

### 8. **Document Generation**
- Professional sales contracts
- Unique contract numbering
- Customer information integration
- Price breakdown details
- Legal terms and conditions
- Print-ready formatting

---

## 📁 File Structure & Responsibilities

### Core Application Files

#### **config.php**
```
Purpose: Database connection configuration
Type: Configuration/Utility
Dependencies: None
Used By: All PHP files

Functionality:
- MySQL connection: localhost, root, users_db
- Error handling for connection failures
- Character set: utf8mb4
- Creates global $conn variable
```

#### **auth.php**
```
Purpose: Authentication utility functions
Type: Utility
Dependencies: Session must be started first

Functions:
- isAdmin(): Check if user is admin

Usage:
require_once 'auth.php';
if (!isAdmin()) { /* deny access */ }
```

#### **login_register.php**
```
Purpose: User registration and login
Type: View/Controller
File Type: PHP with HTML form
Uses: POST requests

Features:
- Registration form (name, email, password)
- Login form (email, password)
- Form validation
- Error/success messages
- Active form state tracking

Form Handling:
- POST 'register': New user signup
- POST 'login': User authentication
```

#### **logout.php**
```
Purpose: Session termination
Type: Controller
Dependencies: Session started

Functionality:
- Destroy session data
- Redirect to index

Flow:
session_destroy() → header("Location: index.php")
```

#### **index.php**
```
Purpose: Main marketplace listing page
Type: View
Features:
- Display all active cars
- Show prices and discount info
- Favorite toggle buttons
- Notifications display
- User authentication check
- Search/filter functionality (assumed)
```

#### **user_page.php**
```
Purpose: User dashboard - favorite cars
Type: View
Features:
- List user's favorite cars
- Show discount notifications
- Display sold notifications
- Mark notifications as read
- Unread count badge
- Batch operations

Session Required: user or admin role
```

#### **admin_page.php**
```
Purpose: Admin management interface
Type: View/Controller
Size: Large (500+ lines)
Features:
- Car CRUD operations
- Image upload and management
- Price management with history
- Analytics display
- Contract generation
- Column alteration for schema updates

Admin Checks: Verified at top of file
Tab System: cars, analytics, settings (assumed)

Dynamic Schema Updates:
- Adds fuel_type column if missing
- Adds sold_date column if missing
```

#### **car_details.php**
```
Purpose: Individual car detail page
Type: View
Features:
- Full car specifications
- Complete image gallery
- Price history timeline
- Original vs current price
- Favorite button
- Related cars (assumed)
```

### API/AJAX Endpoint Files

#### **get_car_data.php**
```
Purpose: AJAX endpoint for car data
Type: API Endpoint
Returns: JSON
Method: GET

Parameters:
- id (int): car_id

Response:
{
    success: bool,
    car: {...},
    images: [...]
}
```

#### **toggle_favorite.php**
```
Purpose: AJAX favorite toggle
Type: API Endpoint
Returns: JSON
Method: POST
Auth Required: Yes (user email)

Parameters:
- car_id (int): car to favorite

Response:
{
    success: bool,
    is_favorited: bool,
    favorite_count: int,
    button_text: string,
    button_class: string
}
```

#### **get_price_history.php**
```
Purpose: AJAX price history retrieval
Type: API Endpoint
Returns: JSON
Method: GET

Parameters:
- car_id (int): car to get history for

Response: Array of price_history records
[
    { id, car_id, old_price, new_price, discount_percentage, changed_at },
    ...
]
```

#### **get_discount_trends.php**
```
Purpose: AJAX 7-day discount analytics
Type: API Endpoint
Returns: JSON
Method: GET
No Parameters

Response:
{
    dates: [...],
    discount_counts: [...],
    avg_discounts: [...]
}
```

#### **get_top_discounted.php**
```
Purpose: AJAX top 5 discounted cars
Type: API Endpoint
Returns: JSON
Method: GET
No Parameters

Response:
{
    names: [...],
    discounts: [...]
}
```

#### **favorite.php** & **toggle_favorite.php**
```
Purpose: Favorite management (alternative endpoints?)
Type: API Endpoint
Returns: JSON

Note: May be redundant if toggle_favorite.php handles all
```

### Static Assets

#### **style.css**
```
Purpose: Main stylesheet
Type: CSS
Applies To: All pages
Likely Contains:
- Layout and grid
- Colors and typography
- Responsive design
- Component styling
```

#### **script.js**
```
Purpose: Frontend JavaScript
Type: JavaScript
Applies To: All pages
Likely Contains:
- AJAX calls
- Event handlers
- DOM manipulation
- Form validation
- Favorite toggle
- Notification handling
```

#### **admin_page.css**
```
Purpose: Admin-specific styles
Type: CSS
Applies To: admin_page.php
Likely Contains:
- Dashboard layout
- Table styling
- Form styles
- Chart containers
```

#### **admin_page.js**
```
Purpose: Admin page JavaScript
Type: JavaScript
Applies To: admin_page.php
Likely Contains:
- CRUD operations via AJAX
- Image upload handling
- Form submission
- Tab switching
- Analytics updates
```

#### **user_page.css**
```
Purpose: User dashboard styles
Type: CSS
Applies To: user_page.php
Likely Contains:
- Dashboard layout
- Notification styling
- Favorite card styling
- Responsive design
```

#### **user_page.js**
```
Purpose: User page JavaScript
Type: JavaScript
Applies To: user_page.php
Likely Contains:
- Mark notification as read
- Batch operations
- Real-time updates
- Dynamic filtering
```

#### **car_details.css**
```
Purpose: Car detail page styles
Type: CSS
Applies To: car_details.php
Likely Contains:
- Image gallery layout
- Price history chart
- Details section styling
- Specification table
```

#### **car_details.js**
```
Purpose: Car detail page JavaScript
Type: JavaScript
Applies To: car_details.php
Likely Contains:
- Image gallery navigation
- Price chart rendering
- Favorite toggle
- Zoom functionality (assumed)
```

### Directories

#### **/uploads/**
```
Purpose: Car image storage
Type: File system directory
Security: Should restrict file types
Content: User-uploaded car images
Naming: Assumed timestamp or hash-based names
```

#### **/assets/**
```
Purpose: Static assets
Type: Directory
Likely Contains:
- Icons
- Logos
- Default images
- UI graphics
```

---

## 📡 API Endpoints & AJAX Handlers

### Endpoint Summary

| File | Method | Auth | Purpose | Response |
|------|--------|------|---------|----------|
| `get_car_data.php` | GET | No | Get car details & images | JSON car object |
| `toggle_favorite.php` | POST | Yes | Add/remove favorite | JSON status |
| `get_price_history.php` | GET | No | Get price change history | JSON array |
| `get_discount_trends.php` | GET | No | Get 7-day trends | JSON trends |
| `get_top_discounted.php` | GET | No | Get top 5 discounted | JSON names/discounts |
| `login_register.php` | POST | No | Login/Register | Redirect |
| `logout.php` | GET | Yes | Logout | Redirect |

### AJAX Request Examples

#### Toggle Favorite
```javascript
// JavaScript
fetch('toggle_favorite.php', {
    method: 'POST',
    body: new FormData().append('car_id', 123),
    credentials: 'include'
})
.then(r => r.json())
.then(data => {
    // Update UI with data.is_favorited, data.button_text
})

// PHP Response
{
    "success": true,
    "is_favorited": true,
    "message": "Added to favorites",
    "favorite_count": 5,
    "button_text": "❤️ Remove from Favorites",
    "button_class": "primary"
}
```

#### Get Car Data
```javascript
// JavaScript
fetch(`get_car_data.php?id=123`)
.then(r => r.json())
.then(data => {
    // data.car = car object
    // data.images = image array
})

// PHP Response
{
    "success": true,
    "car": {
        "id": 123,
        "name": "2022 Toyota Camry",
        "price": 35000,
        "year": 2022,
        ...
    },
    "images": [
        { "id": 1, "image": "image1.jpg" },
        ...
    ]
}
```

#### Get Discount Trends
```javascript
// JavaScript
fetch('get_discount_trends.php')
.then(r => r.json())
.then(data => {
    // Create chart with data.dates, data.discount_counts, data.avg_discounts
})

// PHP Response
{
    "dates": ["2026-04-10", "2026-04-11"],
    "discount_counts": [3, 5],
    "avg_discounts": [15.2, 12.8]
}
```

---

## 🔄 Data Flow

### Car Listing Flow
```
1. User visits index.php
   ↓
2. Page loads (PHP)
   - Query: SELECT * FROM cars WHERE status='active'
   - For each car:
     - Get images from car_images
     - Get current price
     - Get favorite status (if logged in)
   ↓
3. Render HTML with car cards
   - Show price, images, discount%
   - Favorite button (different state if logged in)
   ↓
4. JavaScript attached to favorite buttons
```

### Favorite Toggle Flow
```
1. User clicks "Add to Favorites" button
   ↓
2. JavaScript sends AJAX POST to toggle_favorite.php
   - POST data: car_id
   - Includes session (credentials: 'include')
   ↓
3. PHP toggle_favorite.php
   - Check: is user logged in? (if not: return error)
   - Check: does favorite exist?
     - If yes: DELETE, decrement count
     - If no: INSERT, increment count
   - Query cars table for updated favorite_count
   - Return JSON response
   ↓
4. JavaScript receives response
   - Update button text and class
   - Update favorite count display
   - Show success message
   ↓
5. User sees immediate UI feedback
```

### Price Update Flow
```
1. Admin updates car price in admin_page.php
   ↓
2. Admin submits form with:
   - car_id
   - new_price
   - other fields
   ↓
3. PHP processes (admin_page.php):
   - Check: is user admin?
   - Get current price (old_price)
   - Create price_history record:
     - old_price, new_price
     - discount_percentage (GENERATED)
     - changed_by = admin email
   - Update cars table with new price
   ↓
4. Database records change:
   - cars table: price updated
   - price_history table: new record
   ↓
5. Notifications trigger (next time user loads):
   - Query: Find users with this car favorited
   - Create notification entries
   - Show unread badge
   ↓
6. User receives notification on next page load
   - or via AJAX refresh if watching dashboard
```

### Notification Display Flow
```
1. User loads index.php or user_page.php
   ↓
2. PHP queries notifications:
   - Get user's favorite cars
   - Check for price discounts on favorites (last 7 days)
   - Check for sold status changes (last 7 days)
   - Check read status from user_notifications table
   ↓
3. Build notification array:
   [
       {
           'name': car_name,
           'type': 'discount',
           'message': "🎉 Car is 20% off!",
           'is_read': false
       },
       ...
   ]
   ↓
4. Render notifications in UI:
   - Show unread count badge
   - Display notification list
   - Different styling for read vs unread
   ↓
5. User clicks on notification
   - JavaScript sends AJAX POST to mark_read
   - PHP updates user_notifications table
   - is_read = 1, read_at = NOW()
   ↓
6. UI updates:
   - Notification moves to "read" section
   - Unread count decrements
```

### Search/Filter Flow (Assumed)
```
1. User selects filters:
   - Year range
   - Price range
   - Fuel type
   - Brand/model
   ↓
2. JavaScript sends AJAX GET to search endpoint
   OR page reloads with query parameters
   ↓
3. PHP builds WHERE clause:
   WHERE status='active'
   AND year BETWEEN ? AND ?
   AND price BETWEEN ? AND ?
   AND fuel_type = ?
   ↓
4. Query executed, results returned
   ↓
5. Results rendered (same as car listing)
```

---

## 🔒 Security Implementation

### 1. Authentication Security

**Password Hashing**
- Algorithm: PASSWORD_DEFAULT (bcrypt)
- Verification: `password_verify($input, $hash)`
- Cost: Default (currently 10, increases with PHP versions)
- Strength: ✅ Industry standard

```php
// Registration
$password = password_hash($_POST['password'], PASSWORD_DEFAULT);

// Login
if (password_verify($password, $user['password'])) { /* authenticated */ }
```

### 2. Session Management

**Session Configuration**
```php
session_start();
// Regenerate on login (recommended: not implemented)
// session_regenerate_id(true);

// Session variables set:
$_SESSION['email'] = $user['email']; // Primary identifier
$_SESSION['name'] = $user['name'];
$_SESSION['role'] = $user['role'];
```

**Session Security Issues**
- ⚠️ No session_regenerate_id() on login (vulnerable to session fixation)
- ⚠️ No session timeout
- ⚠️ No CSRF tokens (AJAX endpoints don't validate referer)

### 3. Access Control

**Admin Verification**
```php
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// Used in admin_page.php
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}
```

**User Verification (index.php)**
```php
if (!isset($_SESSION['email'])) {
    // Not logged in, show limited view
    // OR redirect to login
}
```

**Vulnerabilities**
- ⚠️ Authorization not checked in all endpoints
- ⚠️ get_car_data.php, get_price_history.php: No auth check (public data OK)
- ⚠️ toggle_favorite.php: Only checks if logged in, not if user owns favorite

### 4. SQL Injection Prevention

**Current Implementation**
```php
// String escaping (VULNERABLE)
$email = $conn->real_escape_string($_POST['email']);
$query = "SELECT * FROM users WHERE email = '$email'";

// Integer casting (SAFE)
$id = (int)$_GET['id'];
$query = "SELECT * FROM cars WHERE id = $id";
```

**Vulnerabilities**
- ⚠️ String inputs use real_escape_string() (outdated, not best practice)
- ⚠️ Should use prepared statements with parameterized queries

**Recommended Fix**
```php
// Use prepared statements
$stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
```

### 5. File Upload Security

**Current Implementation**
```php
// In admin_page.php
// Saves uploaded files to /uploads/
// File type checking: NOT EVIDENT
// File size checking: NOT EVIDENT
// Filename validation: NOT EVIDENT
```

**Vulnerabilities**
- ⚠️ No file type validation (could upload malicious files)
- ⚠️ No file size limits
- ⚠️ Original filenames may be used (path traversal risk)
- ⚠️ No sanitization of filename

**Recommended Fixes**
```php
// Validate file type
$allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
if (!in_array($_FILES['image']['type'], $allowed)) {
    die('Invalid file type');
}

// Generate safe filename
$filename = md5(uniqid()) . '.' . pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);

// Check size
if ($_FILES['image']['size'] > 5 * 1024 * 1024) {
    die('File too large');
}

// Save to upload directory
move_uploaded_file($_FILES['image']['tmp_name'], 'uploads/' . $filename);
```

### 6. CSRF Protection

**Current Implementation**
- ❌ No CSRF tokens implemented
- ❌ No referer validation
- ❌ Vulnerable to cross-site form submissions

**Vulnerabilities**
- ⚠️ POST endpoints (toggle_favorite.php, admin_page.php) don't verify CSRF tokens
- ⚠️ Attacker could perform actions on behalf of logged-in user

**Recommended Fix**
```php
// Generate token in form
session_start();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Verify token on POST
if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
    die('CSRF token validation failed');
}
```

### 7. XSS Prevention

**Current Implementation**
- ⚠️ User input echoed without proper escaping
- ⚠️ HTML output not sanitized

**Vulnerabilities**
```php
// VULNERABLE
echo $car['name']; // Could contain HTML/JS

// SAFE
echo htmlspecialchars($car['name'], ENT_QUOTES, 'UTF-8');
```

**Recommended Fixes**
- Use htmlspecialchars() for all user data output
- Use json_encode() for JSON responses
- Consider output sanitization library

### 8. Data Validation

**Current Implementation**
- ⚠️ Minimal input validation
- ⚠️ Type casting for some inputs
- ⚠️ No whitelist validation

**Examples**
```php
// Good: Type casting
$id = (int)$_GET['id'];

// Bad: String inputs not validated
$name = $_POST['name']; // No length check, no type check

// Missing: Email validation
$email = $_POST['email']; // Should validate format
```

**Recommended Additions**
```php
// Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die('Invalid email');
}

// Validate price is numeric
if (!is_numeric($price) || $price < 0) {
    die('Invalid price');
}

// Check string length
if (strlen($name) > 255 || strlen($name) < 1) {
    die('Invalid name length');
}
```

### 9. Database Security

**Current Implementation**
- ✅ Password hashing (bcrypt)
- ✅ Unique constraints (email)
- ✅ Foreign key constraints
- ⚠️ No role-based row-level security

**Configuration**
```php
// Character set
$conn->set_charset("utf8mb4");
```

**Missing**
- No database user role limitations
- No column-level permissions
- No encryption for sensitive data

### 10. HTTPS/TLS

**Not Implemented** (assumed)
- ⚠️ No HTTPS enforcement in code
- ⚠️ Credentials transmitted in plain HTTP (major risk)
- ⚠️ Session cookies not marked as secure

**Recommended**
```php
// Force HTTPS redirect
if (empty($_SERVER["HTTPS"]) || $_SERVER["HTTPS"] === "off") {
    header("Location: https://" . $_SERVER["HTTP_HOST"] . $_SERVER["REQUEST_URI"]);
    exit();
}

// Set secure cookie flags
ini_set('session.cookie_secure', 1);      // HTTPS only
ini_set('session.cookie_httponly', 1);    // JS can't access
ini_set('session.cookie_samesite', 'Lax'); // CSRF protection
```

### Security Risk Summary

| Issue | Severity | Status |
|-------|----------|--------|
| Password Hashing | Low | ✅ Implemented |
| Session Fixation | High | ⚠️ Not Protected |
| SQL Injection | High | ⚠️ At Risk |
| CSRF | High | ⚠️ Not Protected |
| XSS | Medium | ⚠️ At Risk |
| File Upload | High | ⚠️ Unprotected |
| HTTPS | Critical | ⚠️ Not Enforced |
| Input Validation | Medium | ⚠️ Insufficient |

---

## 🧮 Key Algorithms

### 1. Discount Percentage Calculation
```sql
ROUND(((old_price - new_price) / old_price) * 100) as discount_percentage

Example:
old_price = 50000
new_price = 40000
discount_percentage = ((50000 - 40000) / 50000) * 100 = 20%
```

**Characteristics**
- Uses old_price (previous price) as baseline
- Handles division by zero (should check old_price > 0)
- Rounds to nearest integer
- Returns percentage 0-100

### 2. Favorite Count Synchronization
```php
// Add to favorite
INSERT INTO favorites (user_email, car_id) VALUES (...)
UPDATE cars SET favorite_count = favorite_count + 1 WHERE id = $car_id

// Remove from favorite
DELETE FROM favorites WHERE user_email = ... AND car_id = ...
UPDATE cars SET favorite_count = GREATEST(favorite_count - 1, 0) WHERE id = $car_id
```

**Characteristics**
- Atomic operations ensure consistency
- Uses GREATEST to prevent negative counts
- Denormalized for performance (count cached in cars table)
- Two-phase operation (INSERT/DELETE + UPDATE)

### 3. Notification Generation
```php
// Get user's favorite cars
SELECT car_id FROM favorites WHERE user_email = ?

// Find discounts on those cars (last 7 days)
SELECT ... FROM price_history
WHERE car_id IN ($favorite_ids)
AND new_price < old_price
AND changed_at > DATE_SUB(NOW(), INTERVAL 7 DAY)

// Check read status
SELECT ... FROM user_notifications
WHERE user_email = ? AND car_id = ? AND notification_type = 'discount' AND is_read = 1
```

**Characteristics**
- 7-day rolling window
- Filters only actual discounts (new_price < old_price)
- Checks read status separately
- Generates notifications on-demand (not pre-calculated)

### 4. Contract Number Generation
```php
$contract_number = 'BML-' . date('Y') . '-' . str_pad($car['id'], 5, '0', STR_PAD_LEFT);

Example:
Car ID 123 → BML-2026-00123
Car ID 45678 → BML-2026-45678
```

**Characteristics**
- Unique per car (based on car ID)
- Human-readable
- Sortable by date
- Never duplicates (car ID unique)

### 5. Top Discounted Cars Query
```sql
SELECT DISTINCT c.name, ph.discount_percentage
FROM price_history ph
JOIN cars c ON ph.car_id = c.id
WHERE ph.discount_percentage > 0
ORDER BY ph.discount_percentage DESC
LIMIT 5
```

**Characteristics**
- DISTINCT prevents duplicates if car has multiple discount records
- Joins to get car name
- Filters only positive discounts
- Orders by highest first
- Limits to 5 results

### 6. Discount Trends Aggregation
```sql
SELECT DATE(changed_at) as date,
       COUNT(*) as discount_count,
       AVG(discount_percentage) as avg_discount
FROM price_history
WHERE discount_amount > 0 AND changed_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
GROUP BY DATE(changed_at)
ORDER BY date ASC
```

**Characteristics**
- Groups by calendar date
- Filters 7-day window
- Counts discount events per day
- Calculates average discount per day
- Orders chronologically for charting

---

## 🚀 Deployment Information

### System Requirements
- **PHP**: 7.0+ (uses PASSWORD_DEFAULT, modern syntax)
- **MySQL**: 5.7+ (uses GENERATED columns)
- **Web Server**: Apache with mod_rewrite (typical)
- **Memory**: 256MB+ (modest requirements)
- **Storage**: 1GB+ (for uploads)

### Installation Steps

1. **Create Database**
   ```sql
   CREATE DATABASE users_db;
   USE users_db;
   ```

2. **Create Tables** (see Database Schema section above)

3. **Configure Connection** (config.php)
   ```php
   $host = "localhost";
   $user = "root";
   $password = "";
   $db = "users_db";
   ```

4. **Create Uploads Directory**
   ```bash
   mkdir -p uploads/
   chmod 755 uploads/
   ```

5. **Set File Permissions**
   ```bash
   chmod 644 *.php
   chmod 644 *.css
   chmod 644 *.js
   ```

### Directory Structure on Server
```
/var/www/html/login_register/
├── *.php (application files)
├── *.css (stylesheets)
├── *.js (scripts)
├── assets/ (icons, images)
├── uploads/ (user-uploaded images)
└── README.md
```

### Environment Configuration

**Development**
- Display errors: ON
- Debug logging: ON
- HTTPS: Not required (http://localhost)

**Production**
- Display errors: OFF (log to file instead)
- Debug logging: OFF
- HTTPS: REQUIRED
- Database on separate host
- Prepared statements for all queries

### Backup & Maintenance

**Database Backups**
```bash
# Export
mysqldump -u root users_db > backup.sql

# Import
mysql -u root users_db < backup.sql
```

**Upload Cleanup**
- Remove old/orphaned images regularly
- Monitor disk usage in /uploads/
- Implement size quotas

**Log Rotation**
- Configure PHP error log rotation
- Monitor MySQL slow query log
- Archive old logs

### Performance Optimization

**Database Indexes**
- ✅ PRIMARY KEY on all tables
- ✅ FOREIGN KEY indexes (auto)
- ✅ Index on favorites.user_email
- ✅ Index on price_history.car_id
- ✅ Index on price_history.changed_at
- ⚠️ Consider index on cars.status (filtering active)

**Caching Strategy**
- Redis for session storage (optional)
- Browser caching for static assets
- Database query results caching

**Query Optimization**
- Use LIMIT for pagination
- Denormalize where beneficial (e.g., favorite_count)
- Avoid N+1 queries in loops

---

## 🔍 Quick Reference: Key Queries

### Most Frequently Used Queries

```sql
-- Get active cars with images
SELECT c.*, ci.image
FROM cars c
LEFT JOIN car_images ci ON c.id = ci.car_id
WHERE c.status = 'active'
ORDER BY c.created_at DESC;

-- Get user's favorites with current prices
SELECT c.*, ci.image
FROM cars c
LEFT JOIN car_images ci ON c.id = ci.car_id
WHERE c.id IN (SELECT car_id FROM favorites WHERE user_email = ?)
AND c.status IN ('active', 'sold');

-- Check if car is favorited by user
SELECT COUNT(*) FROM favorites
WHERE user_email = ? AND car_id = ?;

-- Get price change history for car
SELECT * FROM price_history
WHERE car_id = ?
ORDER BY changed_at DESC;

-- Get discount notifications for user
SELECT DISTINCT c.id, c.name, ph.discount_percentage
FROM price_history ph
JOIN cars c ON ph.car_id = c.id
WHERE ph.car_id IN (SELECT car_id FROM favorites WHERE user_email = ?)
AND ph.new_price < ph.old_price
AND ph.changed_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
ORDER BY ph.changed_at DESC;

-- Top discounted cars (last 7 days)
SELECT c.name, MAX(ph.discount_percentage) as max_discount
FROM price_history ph
JOIN cars c ON ph.car_id = c.id
WHERE ph.changed_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
GROUP BY ph.car_id
ORDER BY max_discount DESC
LIMIT 5;
```

---

## 📊 Data Statistics

### Typical Data Volumes

| Table | Expected Rows | Growth Rate |
|-------|---------------|------------|
| users | 1,000-10,000 | 100/month |
| cars | 100-1,000 | 10/month |
| car_images | 500-5,000 | 50/month |
| price_history | 1,000-10,000 | 100/month |
| favorites | 10,000-100,000 | 1000/month |
| user_notifications | 5,000-50,000 | 500/month |

### Estimated Database Size
- Small: 10-50 MB
- Medium: 50-200 MB
- Large: 200 MB - 1 GB

---

## 🎓 Learning Resources

### Skills Required for Maintenance
1. **PHP**: Object-oriented programming, request handling
2. **MySQL**: SQL queries, indexing, relationships
3. **JavaScript**: AJAX, DOM manipulation, events
4. **HTML/CSS**: Responsive design, semantic markup
5. **Git**: Version control (assumed for deployment)

### Future Enhancements Roadmap
1. **Security**: Prepared statements, CSRF tokens, HTTPS enforcement
2. **Performance**: Redis caching, query optimization
3. **Features**: Advanced search, user reviews, messaging system
4. **Scalability**: Database replication, load balancing
5. **Analytics**: Advanced reporting, machine learning for recommendations

---

## 📞 Support & Maintenance

### Common Issues & Solutions

**Issue**: Images not displaying
- Check /uploads/ directory exists and has proper permissions
- Verify image filenames in car_images table match actual files
- Check file upload logic for filename sanitization

**Issue**: Slow page loads
- Check for N+1 query problems
- Verify database indexes are in place
- Monitor MySQL slow query log

**Issue**: Session expires too quickly
- Check PHP session.gc_maxlifetime setting
- Verify session.cookie_lifetime configuration
- Implement session refresh on activity

**Issue**: Favorites count incorrect
- Check for inconsistency between cars.favorite_count and favorites table count
- Verify UPDATE operations complete atomically
- Consider rebuilding count: UPDATE cars SET favorite_count = (SELECT COUNT(*) FROM favorites WHERE car_id = cars.id)

---

## 📝 Conclusion

This Car Marketplace Platform is a comprehensive PHP/MySQL application with core e-commerce features including:
- ✅ Secure user authentication
- ✅ Complete inventory management
- ✅ Price tracking and history
- ✅ Notification system
- ✅ Favorites/wishlist
- ✅ Analytics dashboard
- ✅ Professional contract generation

The application is well-structured with clear separation of concerns, though there are security improvements recommended for production deployment (HTTPS, prepared statements, CSRF tokens, input validation).

---

**Document Generated**: 2026-04-17  
**Version**: 1.0  
**Status**: Complete Analysis
