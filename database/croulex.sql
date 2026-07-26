-- Croulex Luxury Watches E-Commerce Database Schema
-- Premium Rolex-inspired watch store
-- Compatible with MySQL 8.0+ / MariaDB

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

CREATE DATABASE IF NOT EXISTS `croulex` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `croulex`;

-- --------------------------------------------------------
-- Table structure for table `users`
-- --------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(255) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `first_name` VARCHAR(100) NOT NULL,
  `last_name` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `email_verified_at` DATETIME DEFAULT NULL,
  `verification_token` VARCHAR(100) DEFAULT NULL,
  `reset_token` VARCHAR(100) DEFAULT NULL,
  `reset_token_expires` DATETIME DEFAULT NULL,
  `remember_token` VARCHAR(100) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `is_admin` TINYINT(1) NOT NULL DEFAULT 0,
  `last_login` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_users_active` (`is_active`),
  KEY `idx_users_admin` (`is_admin`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `user_profiles`
-- --------------------------------------------------------
CREATE TABLE `user_profiles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `avatar` VARCHAR(255) DEFAULT 'default-avatar.png',
  `bio` TEXT DEFAULT NULL,
  `date_of_birth` DATE DEFAULT NULL,
  `gender` ENUM('male','female','other','prefer_not') DEFAULT NULL,
  `preferred_currency` VARCHAR(3) DEFAULT 'USD',
  `newsletter_subscribed` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  CONSTRAINT `fk_profile_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `categories`
-- --------------------------------------------------------
CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(120) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `image` VARCHAR(255) DEFAULT NULL,
  `parent_id` INT UNSIGNED DEFAULT NULL,
  `sort_order` INT DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `idx_categories_parent` (`parent_id`),
  KEY `idx_categories_active` (`is_active`),
  CONSTRAINT `fk_category_parent` FOREIGN KEY (`parent_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `products`
-- --------------------------------------------------------
CREATE TABLE `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(280) NOT NULL,
  `sku` VARCHAR(50) NOT NULL,
  `collection` VARCHAR(100) DEFAULT NULL,
  `short_description` TEXT DEFAULT NULL,
  `description` LONGTEXT DEFAULT NULL,
  `specifications` JSON DEFAULT NULL,
  `price` DECIMAL(12,2) NOT NULL,
  `compare_price` DECIMAL(12,2) DEFAULT NULL,
  `cost_price` DECIMAL(12,2) DEFAULT NULL,
  `stock_quantity` INT NOT NULL DEFAULT 0,
  `low_stock_threshold` INT DEFAULT 5,
  `weight` DECIMAL(8,2) DEFAULT NULL,
  `is_featured` TINYINT(1) DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `meta_title` VARCHAR(255) DEFAULT NULL,
  `meta_description` TEXT DEFAULT NULL,
  `views_count` INT UNSIGNED DEFAULT 0,
  `sales_count` INT UNSIGNED DEFAULT 0,
  `avg_rating` DECIMAL(3,2) DEFAULT 0.00,
  `review_count` INT UNSIGNED DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sku` (`sku`),
  UNIQUE KEY `slug` (`slug`),
  KEY `idx_products_category` (`category_id`),
  KEY `idx_products_active` (`is_active`),
  KEY `idx_products_featured` (`is_featured`),
  KEY `idx_products_collection` (`collection`),
  KEY `idx_products_price` (`price`),
  CONSTRAINT `fk_product_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `product_images`
-- --------------------------------------------------------
CREATE TABLE `product_images` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `alt_text` VARCHAR(255) DEFAULT NULL,
  `sort_order` INT DEFAULT 0,
  `is_primary` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_product_images_product` (`product_id`),
  CONSTRAINT `fk_image_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `carts`
-- --------------------------------------------------------
CREATE TABLE `carts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `session_id` VARCHAR(100) DEFAULT NULL,
  `coupon_code` VARCHAR(50) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_carts_user` (`user_id`),
  KEY `idx_carts_session` (`session_id`),
  CONSTRAINT `fk_cart_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `cart_items`
-- --------------------------------------------------------
CREATE TABLE `cart_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `cart_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
  `price` DECIMAL(12,2) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cart_product` (`cart_id`, `product_id`),
  KEY `idx_cart_items_product` (`product_id`),
  CONSTRAINT `fk_cart_item_cart` FOREIGN KEY (`cart_id`) REFERENCES `carts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cart_item_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `wishlists`
-- --------------------------------------------------------
CREATE TABLE `wishlists` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_product` (`user_id`, `product_id`),
  KEY `idx_wishlist_product` (`product_id`),
  CONSTRAINT `fk_wishlist_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_wishlist_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `shipping_addresses`
-- --------------------------------------------------------
CREATE TABLE `shipping_addresses` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `full_name` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `country` VARCHAR(100) NOT NULL,
  `city` VARCHAR(100) NOT NULL,
  `address_line1` VARCHAR(255) NOT NULL,
  `address_line2` VARCHAR(255) DEFAULT NULL,
  `postal_code` VARCHAR(20) NOT NULL,
  `is_default` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_addresses_user` (`user_id`),
  CONSTRAINT `fk_address_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `orders`
-- --------------------------------------------------------
CREATE TABLE `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_number` VARCHAR(30) NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `status` ENUM('pending','processing','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending',
  `subtotal` DECIMAL(12,2) NOT NULL,
  `shipping_cost` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `tax_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `discount_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` DECIMAL(12,2) NOT NULL,
  `currency` VARCHAR(3) DEFAULT 'USD',
  `shipping_method` VARCHAR(50) DEFAULT NULL,
  `payment_method` VARCHAR(50) DEFAULT NULL,
  `payment_status` ENUM('pending','paid','failed','refunded') DEFAULT 'pending',
  `shipping_full_name` VARCHAR(150) NOT NULL,
  `shipping_phone` VARCHAR(20) NOT NULL,
  `shipping_country` VARCHAR(100) NOT NULL,
  `shipping_city` VARCHAR(100) NOT NULL,
  `shipping_address` VARCHAR(255) NOT NULL,
  `shipping_postal_code` VARCHAR(20) NOT NULL,
  `notes` TEXT DEFAULT NULL,
  `tracking_number` VARCHAR(100) DEFAULT NULL,
  `invoice_path` VARCHAR(255) DEFAULT NULL,
  `cancelled_at` DATETIME DEFAULT NULL,
  `cancelled_reason` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_number` (`order_number`),
  KEY `idx_orders_user` (`user_id`),
  KEY `idx_orders_status` (`status`),
  KEY `idx_orders_created` (`created_at`),
  CONSTRAINT `fk_order_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `order_items`
-- --------------------------------------------------------
CREATE TABLE `order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `product_name` VARCHAR(255) NOT NULL,
  `product_sku` VARCHAR(50) NOT NULL,
  `quantity` INT UNSIGNED NOT NULL,
  `unit_price` DECIMAL(12,2) NOT NULL,
  `total_price` DECIMAL(12,2) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_order_items_order` (`order_id`),
  KEY `idx_order_items_product` (`product_id`),
  CONSTRAINT `fk_order_item_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_order_item_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `payments`
-- --------------------------------------------------------
CREATE TABLE `payments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `payment_method` VARCHAR(50) NOT NULL,
  `transaction_id` VARCHAR(100) DEFAULT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `currency` VARCHAR(3) DEFAULT 'USD',
  `status` ENUM('pending','completed','failed','refunded') DEFAULT 'pending',
  `gateway_response` JSON DEFAULT NULL,
  `paid_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_payments_order` (`order_id`),
  KEY `idx_payments_status` (`status`),
  CONSTRAINT `fk_payment_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `reviews`
-- --------------------------------------------------------
CREATE TABLE `reviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `order_id` INT UNSIGNED DEFAULT NULL,
  `rating` TINYINT UNSIGNED NOT NULL CHECK (`rating` BETWEEN 1 AND 5),
  `title` VARCHAR(200) DEFAULT NULL,
  `comment` TEXT DEFAULT NULL,
  `is_verified` TINYINT(1) DEFAULT 0,
  `is_approved` TINYINT(1) DEFAULT 0,
  `is_hidden` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_product_review` (`user_id`, `product_id`),
  KEY `idx_reviews_product` (`product_id`),
  KEY `idx_reviews_approved` (`is_approved`),
  CONSTRAINT `fk_review_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_review_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_review_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `contact_messages`
-- --------------------------------------------------------
CREATE TABLE `contact_messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `subject` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) DEFAULT 0,
  `replied_at` DATETIME DEFAULT NULL,
  `admin_notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_contact_read` (`is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `newsletter_subscribers`
-- --------------------------------------------------------
CREATE TABLE `newsletter_subscribers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(255) NOT NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `subscribed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `unsubscribed_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `admin_users` (optional separate, but we use is_admin in users)
-- For simplicity we use users.is_admin, but keep a log table
-- --------------------------------------------------------
CREATE TABLE `activity_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `admin_id` INT UNSIGNED DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_logs_user` (`user_id`),
  KEY `idx_logs_admin` (`admin_id`),
  KEY `idx_logs_action` (`action`),
  KEY `idx_logs_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `coupons`
-- --------------------------------------------------------
CREATE TABLE `coupons` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(50) NOT NULL,
  `type` ENUM('percentage','fixed') NOT NULL DEFAULT 'percentage',
  `value` DECIMAL(10,2) NOT NULL,
  `min_order_amount` DECIMAL(12,2) DEFAULT 0.00,
  `max_discount` DECIMAL(12,2) DEFAULT NULL,
  `usage_limit` INT DEFAULT NULL,
  `used_count` INT DEFAULT 0,
  `starts_at` DATETIME DEFAULT NULL,
  `expires_at` DATETIME DEFAULT NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Seed Data
-- --------------------------------------------------------

-- Admin user (password: Admin@123456)
INSERT INTO `users` (`email`, `password`, `first_name`, `last_name`, `phone`, `email_verified_at`, `is_active`, `is_admin`) VALUES
('admin@croulex.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Croulex', 'Admin', '+1-800-CROULEX', NOW(), 1, 1);

-- Demo customer (password: Customer@123)
INSERT INTO `users` (`email`, `password`, `first_name`, `last_name`, `phone`, `email_verified_at`, `is_active`, `is_admin`) VALUES
('customer@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'James', 'Anderson', '+1-555-0123', NOW(), 1, 0);

INSERT INTO `user_profiles` (`user_id`, `avatar`, `newsletter_subscribed`) VALUES
(1, 'default-avatar.png', 1),
(2, 'default-avatar.png', 1);

-- Categories
INSERT INTO `categories` (`name`, `slug`, `description`, `sort_order`, `is_active`) VALUES
('Classic', 'classic', 'Timeless elegance meets precision craftsmanship in our Classic collection.', 1, 1),
('Professional', 'professional', 'Built for those who push boundaries — diving, aviation, and exploration.', 2, 1),
('Datejust', 'datejust', 'The quintessential luxury watch with the iconic date window.', 3, 1),
('Day-Date', 'day-date', 'The prestigious president bracelet and day-date complication.', 4, 1),
('Submariner', 'submariner', 'The legendary diver''s watch that redefined underwater timekeeping.', 5, 1),
('GMT-Master', 'gmt-master', 'Dual time zone mastery for the global traveler.', 6, 1),
('Daytona', 'daytona', 'The ultimate chronograph for motorsport enthusiasts.', 7, 1),
('Yacht-Master', 'yacht-master', 'Nautical excellence with maritime sophistication.', 8, 1);

-- Products (placeholder images will be handled in code)
INSERT INTO `products` (`category_id`, `name`, `slug`, `sku`, `collection`, `short_description`, `description`, `specifications`, `price`, `compare_price`, `stock_quantity`, `is_featured`, `is_active`, `avg_rating`, `review_count`) VALUES
(5, 'Croulex Submariner Date 41mm', 'croulex-submariner-date-41mm', 'CRX-SUB-41-BLK', 'Submariner', 'The iconic diver''s watch with unidirectional rotatable bezel and date function.', 'The Croulex Submariner Date is the ultimate expression of underwater exploration. Featuring a robust 41mm Oystersteel case, Cerachrom insert bezel, and the Caliber 3235 movement with 70-hour power reserve. Waterproof to 300 meters, it is the trusted companion of divers and explorers worldwide.', '{"case_material":"Oystersteel","case_diameter":"41mm","movement":"Caliber 3235","power_reserve":"70 hours","water_resistance":"300m","crystal":"Sapphire","bracelet":"Oyster bracelet"}', 12500.00, 13500.00, 15, 1, 1, 4.90, 28),
(7, 'Croulex Cosmograph Daytona 40mm', 'croulex-cosmograph-daytona-40mm', 'CRX-DAY-40-WHT', 'Daytona', 'The legendary chronograph designed for professional racing drivers.', 'Born from the world of motorsport, the Cosmograph Daytona is the chronograph of choice for racing professionals. Its tachymetric scale, three counters, and high-performance movement make it the ultimate tool for measuring elapsed time with precision.', '{"case_material":"Oystersteel","case_diameter":"40mm","movement":"Caliber 4130","power_reserve":"72 hours","water_resistance":"100m","crystal":"Sapphire","bracelet":"Oyster bracelet"}', 18900.00, 19900.00, 8, 1, 1, 4.95, 42),
(6, 'Croulex GMT-Master II "Pepsi"', 'croulex-gmt-master-ii-pepsi', 'CRX-GMT-40-PEP', 'GMT-Master', 'The dual-time zone watch with the iconic red and blue Cerachrom bezel.', 'The GMT-Master II allows travelers to track two time zones simultaneously. The distinctive two-tone Cerachrom bezel in red and blue, nicknamed "Pepsi", has become an icon of luxury watchmaking and global adventure.', '{"case_material":"Oystersteel","case_diameter":"40mm","movement":"Caliber 3285","power_reserve":"70 hours","water_resistance":"100m","crystal":"Sapphire","bracelet":"Jubilee bracelet"}', 14200.00, 15200.00, 12, 1, 1, 4.85, 35),
(3, 'Croulex Datejust 36mm Fluted', 'croulex-datejust-36mm-fluted', 'CRX-DJ-36-FLT', 'Datejust', 'The classic Datejust with fluted bezel and Jubilee bracelet.', 'Since 1945, the Datejust has been the watch of achievement. This 36mm model features the signature fluted bezel, Cyclops lens over the date, and the elegant Jubilee bracelet — a true symbol of refined luxury.', '{"case_material":"Oystersteel & White Gold","case_diameter":"36mm","movement":"Caliber 3235","power_reserve":"70 hours","water_resistance":"100m","crystal":"Sapphire","bracelet":"Jubilee bracelet"}', 9800.00, 10500.00, 20, 1, 1, 4.80, 51),
(4, 'Croulex Day-Date 40mm President', 'croulex-day-date-40mm-president', 'CRX-DD-40-PRE', 'Day-Date', 'The prestigious Day-Date with President bracelet in 18ct yellow gold.', 'Reserved for those who shape the world, the Day-Date displays the day of the week spelled out in full alongside the date. Crafted in 18ct yellow gold with the exclusive President bracelet, it is the ultimate status symbol.', '{"case_material":"18ct Yellow Gold","case_diameter":"40mm","movement":"Caliber 3255","power_reserve":"70 hours","water_resistance":"100m","crystal":"Sapphire","bracelet":"President bracelet"}', 42500.00, 45000.00, 5, 1, 1, 5.00, 19),
(1, 'Croulex Oyster Perpetual 41mm', 'croulex-oyster-perpetual-41mm', 'CRX-OP-41-GRN', 'Classic', 'Pure and simple — the essence of the Oyster Perpetual design.', 'The Oyster Perpetual is the purest expression of the Oyster concept. No complications, just exceptional precision, reliability, and the legendary Superlative Chronometer certification in a clean, contemporary design.', '{"case_material":"Oystersteel","case_diameter":"41mm","movement":"Caliber 3230","power_reserve":"70 hours","water_resistance":"100m","crystal":"Sapphire","bracelet":"Oyster bracelet"}', 6400.00, 6900.00, 25, 0, 1, 4.70, 33),
(8, 'Croulex Yacht-Master 42mm', 'croulex-yacht-master-42mm', 'CRX-YM-42-RLG', 'Yacht-Master', 'Nautical luxury with bidirectional rotatable bezel in RLG.', 'Designed for the modern yachtsman, the Yacht-Master combines technical excellence with refined aesthetics. The bidirectional rotatable bezel with raised numerals offers perfect readability at sea.', '{"case_material":"Oystersteel & RLG","case_diameter":"42mm","movement":"Caliber 3235","power_reserve":"70 hours","water_resistance":"100m","crystal":"Sapphire","bracelet":"Oyster bracelet"}', 16800.00, 17800.00, 9, 1, 1, 4.75, 22),
(2, 'Croulex Explorer 36mm', 'croulex-explorer-36mm', 'CRX-EXP-36-BLK', 'Professional', 'The tool watch that conquered the highest peaks.', 'Born for extreme conditions, the Explorer has accompanied mountaineers to the summit of Everest and beyond. Its highly legible dial, robust construction, and exceptional reliability make it the ultimate companion for exploration.', '{"case_material":"Oystersteel","case_diameter":"36mm","movement":"Caliber 3230","power_reserve":"70 hours","water_resistance":"100m","crystal":"Sapphire","bracelet":"Oyster bracelet"}', 7200.00, 7800.00, 18, 0, 1, 4.65, 27);

-- Product images (using placeholder paths)
INSERT INTO `product_images` (`product_id`, `image_path`, `alt_text`, `sort_order`, `is_primary`) VALUES
(1, 'submariner-1.jpg', 'Croulex Submariner Date front view', 0, 1),
(1, 'submariner-2.jpg', 'Croulex Submariner Date side view', 1, 0),
(1, 'submariner-3.jpg', 'Croulex Submariner Date on wrist', 2, 0),
(2, 'daytona-1.jpg', 'Croulex Daytona front view', 0, 1),
(2, 'daytona-2.jpg', 'Croulex Daytona side view', 1, 0),
(3, 'gmt-1.jpg', 'Croulex GMT-Master II Pepsi', 0, 1),
(3, 'gmt-2.jpg', 'Croulex GMT-Master II bezel detail', 1, 0),
(4, 'datejust-1.jpg', 'Croulex Datejust 36mm', 0, 1),
(5, 'daydate-1.jpg', 'Croulex Day-Date President', 0, 1),
(6, 'op-1.jpg', 'Croulex Oyster Perpetual', 0, 1),
(7, 'yachtmaster-1.jpg', 'Croulex Yacht-Master 42', 0, 1),
(8, 'explorer-1.jpg', 'Croulex Explorer 36mm', 0, 1);

-- Coupon
INSERT INTO `coupons` (`code`, `type`, `value`, `min_order_amount`, `max_discount`, `usage_limit`, `starts_at`, `expires_at`, `is_active`) VALUES
('WELCOME10', 'percentage', 10.00, 1000.00, 2000.00, 100, NOW(), DATE_ADD(NOW(), INTERVAL 1 YEAR), 1),
('LUXURY500', 'fixed', 500.00, 5000.00, NULL, 50, NOW(), DATE_ADD(NOW(), INTERVAL 6 MONTH), 1);

COMMIT;
