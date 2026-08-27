-- ========================================================
-- NovaShop Security Testing Lab Database Schema & Seed Data
-- ========================================================

CREATE DATABASE IF NOT EXISTS `novashop` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `novashop`;

SET FOREIGN_KEY_CHECKS = 0;

-- Drop existing tables to allow clean re-import
DROP TABLE IF EXISTS `deposit_requests`;
DROP TABLE IF EXISTS `wallet_transactions`;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `coupons`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `admins`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;


-- 1. Users Table
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(255) NOT NULL,
  `avatar` VARCHAR(255) DEFAULT 'default_avatar.png',
  `wallet_balance` DECIMAL(10, 2) NOT NULL DEFAULT 100.00,
  `status` ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Admins Table
CREATE TABLE `admins` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `role` ENUM('superadmin', 'manager') NOT NULL DEFAULT 'superadmin',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Categories Table
CREATE TABLE `categories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL UNIQUE,
  `slug` VARCHAR(100) NOT NULL UNIQUE,
  `description` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Products Table
CREATE TABLE `products` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `category_id` INT NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `price` DECIMAL(10, 2) NOT NULL,
  `stock` INT NOT NULL DEFAULT 10,
  `image` VARCHAR(255) DEFAULT 'default_product.png',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Coupons Table
CREATE TABLE `coupons` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(50) NOT NULL UNIQUE,
  `discount_type` ENUM('fixed', 'percent') NOT NULL DEFAULT 'percent',
  `discount_value` DECIMAL(10, 2) NOT NULL,
  `min_spend` DECIMAL(10, 2) DEFAULT 0.00,
  `max_uses` INT DEFAULT 100,
  `used_count` INT DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `expires_at` DATETIME NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Orders Table
CREATE TABLE `orders` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `order_number` VARCHAR(50) NOT NULL UNIQUE,
  `total_amount` DECIMAL(10, 2) NOT NULL,
  `discount_amount` DECIMAL(10, 2) DEFAULT 0.00,
  `coupon_code` VARCHAR(50) NULL,
  `payment_status` ENUM('paid', 'failed', 'refunded') NOT NULL DEFAULT 'paid',
  `order_status` ENUM('Pending', 'Processing', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Pending',
  `shipping_address` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Order Items Table
CREATE TABLE `order_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `product_id` INT NOT NULL,
  `quantity` INT NOT NULL,
  `price` DECIMAL(10, 2) NOT NULL,
  `subtotal` DECIMAL(10, 2) NOT NULL,
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Wallet Transactions Table
CREATE TABLE `wallet_transactions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `type` ENUM('deposit', 'purchase', 'refund', 'admin_adjustment') NOT NULL,
  `amount` DECIMAL(10, 2) NOT NULL,
  `description` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Deposit Requests Table
CREATE TABLE IF NOT EXISTS `deposit_requests` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `amount` DECIMAL(10, 2) NOT NULL,
  `reference_note` VARCHAR(255) DEFAULT NULL,
  `proof_file` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================================
-- Seed Initial Data
-- ========================================================


-- Initial Admins (password: admin123)
INSERT INTO `admins` (`id`, `username`, `email`, `password_hash`, `full_name`, `role`) VALUES
(1, 'admin', 'admin@novashop.lab', '$2y$12$pUTwwkQZ/jUHh33flgWGcONvZ1VzfWH4nWbFmW2nJPKrmhfhkTXvC', 'System Administrator', 'superadmin');

-- Initial Users (password: user123)
INSERT INTO `users` (`id`, `username`, `email`, `password_hash`, `full_name`, `wallet_balance`, `status`) VALUES
(1, 'john_doe', 'john@example.com', '$2y$12$4ccBgMyQM/QvRgu5L5lpzOPDCcc/91t/fESshEQK2mDki/sundq7', 'John Doe', 250.00, 'active'),
(2, 'alice_smith', 'alice@example.com', '$2y$12$4ccBgMyQM/QvRgu5L5lpzOPDCcc/91t/fESshEQK2mDki/sundq7', 'Alice Smith', 1000.00, 'active'),
(3, 'pentester_bob', 'bob@example.com', '$2y$12$4ccBgMyQM/QvRgu5L5lpzOPDCcc/91t/fESshEQK2mDki/sundq7', 'Bob Test User', 50.00, 'active');

-- Initial Categories
INSERT INTO `categories` (`id`, `name`, `slug`, `description`) VALUES
(1, 'Cyber Security Gear', 'cyber-security-gear', 'Hardware tools, wireless adapters, rubber duckies, and hardware labs.'),
(2, 'Laptops & Hardware', 'laptops-hardware', 'High-performance penetration testing rigs and workbenches.'),
(3, 'Accessories & Cables', 'accessories-cables', 'Adapters, micro-controllers, high-speed cables, and storage devices.'),
(4, 'Software & Digital Licenses', 'software-licenses', 'Digital vouchers, sandbox access keys, and learning lab memberships.');

-- Initial Products
INSERT INTO `products` (`id`, `category_id`, `title`, `description`, `price`, `stock`, `image`) VALUES
(1, 1, 'Alfa AWUS036ACH Dual-Band WiFi Adapter', 'High gain dual-band AC1200 USB wireless adapter supporting monitor mode and packet injection.', 59.99, 15, 'alfa_wifi.jpg'),
(2, 1, 'Flipper Zero Portable Multi-Tool', 'Portable multi-tool for geeks, hardware exploration, RFID/NFC emulation, and sub-1 GHz radio control.', 169.00, 5, 'flipper_zero.jpg'),
(3, 1, 'USB Rubber Ducky Keystroke Injector', 'Custom keystroke injection tool disguised as a standard USB flash drive.', 49.99, 20, 'rubber_ducky.jpg'),
(4, 2, 'CyberDeck Pro Pentesting Laptop 15.6"', 'Intel i7 14th Gen, 64GB DDR5 RAM, 2TB NVMe SSD, pre-loaded dual-boot security distro.', 1299.99, 4, 'cyberdeck_laptop.jpg'),
(5, 2, 'Raspberry Pi 5 8GB Starter Kit', 'Complete kit including Pi 5, active cooler, 64GB Extreme SD card, and 27W USB-C power supply.', 99.50, 12, 'pi5_kit.jpg'),
(6, 3, 'High-Speed USB-C Data Blocker & Adapter', 'Hardware data blocker preventing unintended data sync while charging on untrusted USB ports.', 14.99, 50, 'data_blocker.jpg'),
(7, 3, 'Proxmark3 Easy RFID NFC Reader Writer', 'Compact RFID reader and writer for 125kHz and 13.56MHz frequency analysis and card cloning.', 79.90, 8, 'proxmark3.jpg'),
(8, 4, 'NovaShop Vulnerability Lab Pass 30-Day', 'Digital key granting 30-day premium sandbox access to custom security challenges.', 29.99, 100, 'lab_pass.jpg');

-- Initial Coupons
INSERT INTO `coupons` (`id`, `code`, `discount_type`, `discount_value`, `min_spend`, `max_uses`, `used_count`, `is_active`, `expires_at`) VALUES
(1, 'WELCOME10', 'percent', 10.00, 20.00, 100, 2, 1, '2030-12-31 23:59:59'),
(2, 'HACKER50', 'fixed', 50.00, 150.00, 50, 0, 1, '2030-12-31 23:59:59'),
(3, 'VIP2026', 'percent', 25.00, 100.00, 10, 1, 1, '2030-12-31 23:59:59'),
(4, 'EXPIRED20', 'percent', 20.00, 0.00, 5, 5, 0, '2025-01-01 00:00:00');

-- Initial Orders
INSERT INTO `orders` (`id`, `user_id`, `order_number`, `total_amount`, `discount_amount`, `coupon_code`, `payment_status`, `order_status`, `shipping_address`) VALUES
(1, 1, 'ORD-20260825-001', 53.99, 6.00, 'WELCOME10', 'paid', 'Completed', '123 Hacker Street, Suite 404, Tech City'),
(2, 2, 'ORD-20260825-002', 169.00, 0.00, NULL, 'paid', 'Processing', '456 Cyber Avenue, Apt 12, Secure Town');

-- Initial Order Items
INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `quantity`, `price`, `subtotal`) VALUES
(1, 1, 1, 1, 59.99, 59.99),
(2, 2, 2, 1, 169.00, 169.00);

-- Initial Wallet Transactions
INSERT INTO `wallet_transactions` (`id`, `user_id`, `type`, `amount`, `description`) VALUES
(1, 1, 'deposit', 300.00, 'Initial Welcome Account Fund Deposit'),
(2, 1, 'purchase', 53.99, 'Payment for Order #ORD-20260825-001'),
(3, 2, 'deposit', 1169.00, 'Initial Account Fund Deposit'),
(4, 2, 'purchase', 169.00, 'Payment for Order #ORD-20260825-002');
