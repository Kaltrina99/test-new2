-- Final SQL Script for BML Cars Marketplace
-- Date: 2026-04-30
-- Compatible with MySQL 8+

CREATE DATABASE IF NOT EXISTS users_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE users_db;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    is_active TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = active, 0 = deactivated by admin',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cars (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(160) NOT NULL,
    model VARCHAR(160) NOT NULL,
    year INT NOT NULL,
    price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    description TEXT NULL,
    fuel_type VARCHAR(50) NOT NULL DEFAULT 'Gasoline',
    mileage INT UNSIGNED NULL DEFAULT NULL COMMENT 'Odometer reading in kilometres',
    transmission ENUM('Manual','Automatic','Semi-Automatic') NOT NULL DEFAULT 'Manual' COMMENT 'Gearbox type',
    color VARCHAR(60) NULL DEFAULT NULL COMMENT 'Exterior colour',
    status ENUM('active', 'sold', 'inactive') NULL DEFAULT 'active',
    sold_date DATETIME NULL,
    view_count INT UNSIGNED NOT NULL DEFAULT 0,
    favorite_count INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_cars_status (status),
    INDEX idx_cars_price (price),
    INDEX idx_cars_year (year)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS car_images (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    car_id INT UNSIGNED NOT NULL,
    image VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_car_images_car_id (car_id),
    CONSTRAINT fk_car_images_car
        FOREIGN KEY (car_id) REFERENCES cars(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS favorites (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_email VARCHAR(190) NOT NULL,
    car_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_favorites_user_car (user_email, car_id),
    INDEX idx_favorites_car_id (car_id),
    CONSTRAINT fk_favorites_user_email
        FOREIGN KEY (user_email) REFERENCES users(email)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_favorites_car
        FOREIGN KEY (car_id) REFERENCES cars(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS price_history (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    car_id INT UNSIGNED NOT NULL,
    old_price DECIMAL(12,2) NOT NULL,
    new_price DECIMAL(12,2) NOT NULL,
    discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    discount_percentage DECIMAL(7,2) NOT NULL DEFAULT 0.00,
    changed_by VARCHAR(120) NOT NULL DEFAULT 'Admin',
    change_type ENUM('discount', 'revert', 'manual') NOT NULL DEFAULT 'discount',
    changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_price_history_car (car_id),
    INDEX idx_price_history_changed_at (changed_at),
    CONSTRAINT fk_price_history_car
        FOREIGN KEY (car_id) REFERENCES cars(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS car_views (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    car_id INT UNSIGNED NOT NULL,
    user_ip VARCHAR(45) NOT NULL,
    viewed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_car_views_car (car_id),
    INDEX idx_car_views_date (viewed_at),
    CONSTRAINT fk_car_views_car
        FOREIGN KEY (car_id) REFERENCES cars(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_notifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_email VARCHAR(190) NOT NULL,
    car_id INT UNSIGNED NOT NULL,
    notification_type ENUM('discount', 'sold', 'general') NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    read_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_user_notifications_key (user_email, car_id, notification_type),
    INDEX idx_user_notifications_email (user_email),
    INDEX idx_user_notifications_car (car_id),
    INDEX idx_user_notifications_read (is_read),
    CONSTRAINT fk_user_notifications_user
        FOREIGN KEY (user_email) REFERENCES users(email)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_user_notifications_car
        FOREIGN KEY (car_id) REFERENCES cars(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS admin_notifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    car_id INT UNSIGNED NOT NULL,
    notification_type ENUM('old_listing', 'system', 'other') NOT NULL DEFAULT 'old_listing',
    message VARCHAR(255) NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    read_at DATETIME NULL,
    INDEX idx_admin_notifications_car (car_id),
    INDEX idx_admin_notifications_type (notification_type),
    CONSTRAINT fk_admin_notifications_car
        FOREIGN KEY (car_id) REFERENCES cars(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS contract_settings (
    setting_key   VARCHAR(80) NOT NULL PRIMARY KEY COMMENT 'Unique key identifier for the setting',
    setting_value TEXT        NOT NULL              COMMENT 'Setting value (plain text or newline-delimited list)'
) ENGINE=InnoDB COMMENT='Editable contract template fields for sale agreements';

-- Default contract template values (inserted only if table is empty)
INSERT INTO contract_settings (setting_key, setting_value)
SELECT k, v FROM (
    SELECT 'seller_name'       AS k, 'BML Cars - Automotive Dealership'                                    AS v UNION ALL
    SELECT 'seller_address',        '[Dealership Address]'                                                      UNION ALL
    SELECT 'seller_phone',          '[Contact Number]'                                                          UNION ALL
    SELECT 'seller_email',          '[Contact Email]'                                                           UNION ALL
    SELECT 'payment_terms',         'Full payment upon delivery of the vehicle. Payment methods accepted: Bank Transfer, Cash, or Certified Check.' UNION ALL
    SELECT 'section_condition',     'The vehicle is sold in "AS IS" condition with all faults and defects. The buyer acknowledges that they have inspected the vehicle and accepts its current condition. The seller makes no warranties, express or implied, regarding the vehicle''s condition, performance, or fitness for any particular purpose.' UNION ALL
    SELECT 'section_transfer',      'Upon full payment, the seller shall transfer ownership of the vehicle to the buyer. The buyer is responsible for all registration, licensing, and insurance costs associated with the vehicle after the sale.' UNION ALL
    SELECT 'section_delivery',      'Full payment of the purchase price\nCompletion of all necessary paperwork\nVerification of buyer''s identification' UNION ALL
    SELECT 'section_governing',     'This agreement shall be governed by and construed in accordance with the laws of the jurisdiction where the sale takes place.' UNION ALL
    SELECT 'section_important',     'This is a legally binding document. By signing below, both parties acknowledge that they have read, understood, and agreed to all terms and conditions outlined in this agreement.' UNION ALL
    SELECT 'footer_note',           'This contract is generated electronically and is legally binding. Keep a copy for your records.'
) AS defaults
WHERE (SELECT COUNT(*) FROM contract_settings) = 0;

SET FOREIGN_KEY_CHECKS = 1;

-- Optional starter admin account
-- Password hash below is a placeholder generated by PHP password_hash for: Admin@123
-- Change this immediately after first login.
INSERT INTO users (name, email, password, role)
SELECT 'Administrator', 'admin@bmlcars.local', '$2y$10$rI3XfK4JQ0s7A5WfKQv0heR3N4VYk6rFtb1M7iCRxWkq4I5Kx6d7e', 'admin'
WHERE NOT EXISTS (
    SELECT 1 FROM users WHERE email = 'admin@bmlcars.local'
);
