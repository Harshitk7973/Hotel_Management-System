-- ==========================================
-- THE GRAND ANTIGRAVITY RESORT (hmanagement)
-- ENTERPRISE UPGRADE MIGRATION SCHEMA DDL
-- ==========================================

USE `hotel_booking`;

SET FOREIGN_KEY_CHECKS = 0;

-- 1. Branches Table (Multi-Hotel Support)
CREATE TABLE IF NOT EXISTS `branches` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `address` TEXT NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `description` TEXT,
  `image_path` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed Default Branches
INSERT INTO `branches` (`id`, `name`, `address`, `phone`, `email`, `description`, `image_path`) VALUES
(1, 'Sanctuary Main Tower', '100 Celestial Parkway, Nebula Heights, FL 32801', '+1 (555) 019-2834', 'tower@grandantigravity.com', 'Our flagship luxury sky tower in Florida.', 'assets/images/branches/main.jpg'),
(2, 'Lakeside Villas', '22 Windermere Way, Ambleside LA22 0DP, UK', '+44 1632 960012', 'lakeside@grandantigravity.com', 'Beautiful lakeside retreats in the UK.', 'assets/images/branches/lakeside.jpg'),
(3, 'Skyline Suites', '4-2-8 Shibakoen, Minato City, Tokyo 105-0011, Japan', '+81 3 5555 0123', 'tokyo@grandantigravity.com', 'Breathtaking skyscraper suites in Tokyo.', 'assets/images/branches/tokyo.jpg'),
(4, 'Miami Beachfront', '1100 Ocean Drive, Miami Beach, FL 33139', '+1 (305) 555-0199', 'miami@grandantigravity.com', 'Sun-soaked premium beach villas in Miami.', 'assets/images/branches/miami.jpg')
ON DUPLICATE KEY UPDATE `name`=VALUES(`name`);

-- 2. Link existing tables to Branches
-- Rooms branch mapping
ALTER TABLE `rooms` ADD COLUMN `branch_id` INT DEFAULT 1 AFTER `id`;
ALTER TABLE `rooms` ADD CONSTRAINT `fk_rooms_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches`(`id`) ON DELETE SET NULL;

-- Staff branch mapping
ALTER TABLE `staff` ADD COLUMN `branch_id` INT DEFAULT 1 AFTER `id`;
ALTER TABLE `staff` ADD CONSTRAINT `fk_staff_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches`(`id`) ON DELETE SET NULL;

-- Bookings branch mapping
ALTER TABLE `bookings` ADD COLUMN `branch_id` INT DEFAULT 1 AFTER `id`;
ALTER TABLE `bookings` ADD CONSTRAINT `fk_bookings_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches`(`id`) ON DELETE SET NULL;

-- Synchronize rooms to branches based on historical location seeding
UPDATE `rooms` SET `branch_id` = 1 WHERE `location` = 'Sanctuary Main Tower';
UPDATE `rooms` SET `branch_id` = 2 WHERE `location` = 'Lakeside Villas';
UPDATE `rooms` SET `branch_id` = 3 WHERE `location` = 'Skyline Suites';
UPDATE `rooms` SET `branch_id` = 4 WHERE `location` = 'Miami Beachfront';

-- 3. Security Enhancements columns in Users
ALTER TABLE `users`
  ADD COLUMN `email_verified_at` TIMESTAMP NULL DEFAULT NULL,
  ADD COLUMN `verification_token` VARCHAR(100) DEFAULT NULL,
  ADD COLUMN `two_factor_secret` VARCHAR(100) DEFAULT NULL,
  ADD COLUMN `two_factor_enabled` TINYINT(1) DEFAULT 0,
  ADD COLUMN `remember_token` VARCHAR(100) DEFAULT NULL,
  ADD COLUMN `loyalty_points` INT DEFAULT 0,
  ADD COLUMN `membership_level` ENUM('Bronze', 'Silver', 'Gold', 'Platinum') DEFAULT 'Bronze',
  ADD COLUMN `referral_code` VARCHAR(50) DEFAULT NULL UNIQUE,
  ADD COLUMN `referred_by` INT DEFAULT NULL;

ALTER TABLE `users` ADD CONSTRAINT `fk_users_referred_by` FOREIGN KEY (`referred_by`) REFERENCES `users`(`id`) ON DELETE SET NULL;

-- Pre-verify seeded profiles
UPDATE `users` SET `email_verified_at` = CURRENT_TIMESTAMP;

-- 4. Security Audit & Active Sessions Tables
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(100) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `attempted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `user_sessions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `session_id` VARCHAR(255) NOT NULL UNIQUE,
  `ip_address` VARCHAR(45) NOT NULL,
  `user_agent` VARCHAR(255) NOT NULL,
  `device_type` VARCHAR(50) DEFAULT 'desktop',
  `location` VARCHAR(100) DEFAULT NULL,
  `last_activity` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `login_time` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Multi-Image & Advanced Room Asset Tables
CREATE TABLE IF NOT EXISTS `room_images` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `room_id` INT NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `is_primary` TINYINT(1) DEFAULT 0,
  FOREIGN KEY (`room_id`) REFERENCES `rooms`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `room_videos` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `room_id` INT NOT NULL,
  `video_path` VARCHAR(255) NOT NULL,
  `video_type` ENUM('tour', 'promo') DEFAULT 'tour',
  FOREIGN KEY (`room_id`) REFERENCES `rooms`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `amenities_list` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL UNIQUE,
  `icon` VARCHAR(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `room_amenities` (
  `room_id` INT NOT NULL,
  `amenity_id` INT NOT NULL,
  PRIMARY KEY (`room_id`, `amenity_id`),
  FOREIGN KEY (`room_id`) REFERENCES `rooms`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`amenity_id`) REFERENCES `amenities_list`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed default amenities list
INSERT INTO `amenities_list` (`name`, `icon`) VALUES
('Wi-Fi', 'fa-wifi'),
('Balcony', 'fa-mountain-sun'),
('Mini Bar', 'fa-wine-glass'),
('AC', 'fa-wind'),
('Smart TV', 'fa-tv'),
('Jacuzzi', 'fa-hot-tub-person'),
('Nespresso', 'fa-mug-hot'),
('Private Chef Service', 'fa-utensils'),
('Mini Fridge', 'fa-snowflake'),
('Ocean View', 'fa-water')
ON DUPLICATE KEY UPDATE `name`=VALUES(`name`);

-- 6. Dynamic Pricing Rules
CREATE TABLE IF NOT EXISTS `pricing_rules` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `branch_id` INT DEFAULT NULL,
  `room_type` VARCHAR(50) DEFAULT NULL,
  `name` VARCHAR(100) NOT NULL,
  `multiplier` DECIMAL(4, 2) NOT NULL DEFAULT 1.00,
  `start_date` DATE DEFAULT NULL,
  `end_date` DATE DEFAULT NULL,
  `rule_type` ENUM('seasonal', 'weekend', 'holiday', 'custom') NOT NULL,
  FOREIGN KEY (`branch_id`) REFERENCES `branches`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed standard rules
INSERT INTO `pricing_rules` (`id`, `branch_id`, `room_type`, `name`, `multiplier`, `start_date`, `end_date`, `rule_type`) VALUES
(1, NULL, NULL, 'Weekend Standard Rate', 1.20, NULL, NULL, 'weekend'),
(2, NULL, NULL, 'Summer Peak Season', 1.35, '2026-06-01', '2026-08-31', 'seasonal'),
(3, NULL, NULL, 'Christmas & New Year Holidays', 1.50, '2026-12-20', '2027-01-05', 'holiday')
ON DUPLICATE KEY UPDATE `multiplier`=VALUES(`multiplier`);

-- 7. Add-On Services & Waitlist
CREATE TABLE IF NOT EXISTS `booking_add_ons` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `booking_id` INT NOT NULL,
  `add_on_type` ENUM('Breakfast', 'Spa', 'Airport Pickup', 'Extra Bed', 'Parking') NOT NULL,
  `price` DECIMAL(10, 2) NOT NULL,
  `quantity` INT DEFAULT 1,
  FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `waitlist` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `room_id` INT NOT NULL,
  `check_in_date` DATE NOT NULL,
  `check_out_date` DATE NOT NULL,
  `status` ENUM('pending', 'expired', 'fulfilled') DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`room_id`) REFERENCES `rooms`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Booking extra columns
ALTER TABLE `bookings`
  ADD COLUMN `check_in_time` TIME DEFAULT '14:00:00',
  ADD COLUMN `check_out_time` TIME DEFAULT '11:00:00',
  ADD COLUMN `deposit_paid` DECIMAL(10, 2) DEFAULT 0.00,
  ADD COLUMN `partial_payment_amount` DECIMAL(10, 2) DEFAULT 0.00;

-- 8. Advanced Payment Audits & Gateways
ALTER TABLE `payments`
  ADD COLUMN `payment_gateway` ENUM('Stripe', 'Razorpay', 'PayPal', 'UPI', 'GPay', 'ApplePay', 'Cash') DEFAULT 'Cash',
  ADD COLUMN `refund_status` ENUM('none', 'pending', 'refunded') DEFAULT 'none',
  ADD COLUMN `refunded_amount` DECIMAL(10, 2) DEFAULT 0.00,
  ADD COLUMN `gst_amount` DECIMAL(10, 2) DEFAULT 0.00,
  ADD COLUMN `tax_rate` DECIMAL(5, 2) DEFAULT 0.00,
  ADD COLUMN `tax_amount` DECIMAL(10, 2) DEFAULT 0.00;

-- 9. Operational Inventory Modules
CREATE TABLE IF NOT EXISTS `inventory_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `branch_id` INT NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `category` ENUM('Linen', 'Soap', 'Cleaning', 'Mini Bar', 'Pillow', 'Bed', 'Towels', 'Water Bottle') NOT NULL,
  `quantity_in_stock` INT NOT NULL DEFAULT 0,
  `low_stock_threshold` INT NOT NULL DEFAULT 5,
  `unit` VARCHAR(20) NOT NULL DEFAULT 'pieces',
  FOREIGN KEY (`branch_id`) REFERENCES `branches`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `inventory_transactions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `item_id` INT NOT NULL,
  `type` ENUM('in', 'out') NOT NULL,
  `quantity` INT NOT NULL,
  `staff_id` INT DEFAULT NULL,
  `notes` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`item_id`) REFERENCES `inventory_items`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`staff_id`) REFERENCES `staff`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed inventory items
INSERT INTO `inventory_items` (`id`, `branch_id`, `name`, `category`, `quantity_in_stock`, `low_stock_threshold`, `unit`) VALUES
(1, 1, 'Double Bed Sheets', 'Linen', 50, 10, 'sheets'),
(2, 1, 'Luxury Pillows', 'Pillow', 40, 5, 'items'),
(3, 1, 'Cotton Towels', 'Towels', 100, 15, 'towels'),
(4, 1, 'Mini Soap Bar', 'Soap', 200, 20, 'bars'),
(5, 1, 'Sparkling Water 500ml', 'Water Bottle', 150, 20, 'bottles'),
(6, 2, 'Double Bed Sheets', 'Linen', 30, 8, 'sheets'),
(7, 2, 'Mini Soap Bar', 'Soap', 100, 10, 'bars')
ON DUPLICATE KEY UPDATE `quantity_in_stock`=VALUES(`quantity_in_stock`);

-- 10. Restaurant (Menu, Reservations & POS Billing)
CREATE TABLE IF NOT EXISTS `restaurant_menu` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `branch_id` INT NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT,
  `price` DECIMAL(10, 2) NOT NULL,
  `category` ENUM('Appetizers', 'Mains', 'Desserts', 'Drinks') NOT NULL,
  `is_available` TINYINT(1) DEFAULT 1,
  FOREIGN KEY (`branch_id`) REFERENCES `branches`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `restaurant_tables` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `branch_id` INT NOT NULL,
  `table_number` VARCHAR(10) NOT NULL,
  `seating_capacity` INT NOT NULL,
  `status` ENUM('available', 'occupied', 'reserved') DEFAULT 'available',
  FOREIGN KEY (`branch_id`) REFERENCES `branches`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `table_reservations` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `table_id` INT NOT NULL,
  `reservation_time` DATETIME NOT NULL,
  `guests_count` INT NOT NULL,
  `status` ENUM('pending', 'confirmed', 'cancelled', 'completed') DEFAULT 'pending',
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`table_id`) REFERENCES `restaurant_tables`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `kitchen_orders` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `booking_id` INT DEFAULT NULL,
  `table_id` INT DEFAULT NULL,
  `order_type` ENUM('dine_in', 'room_service') NOT NULL,
  `status` ENUM('pending', 'cooking', 'served', 'cancelled') DEFAULT 'pending',
  `total_amount` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`table_id`) REFERENCES `restaurant_tables`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `order_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `menu_item_id` INT NOT NULL,
  `quantity` INT NOT NULL,
  `subtotal` DECIMAL(10, 2) NOT NULL,
  FOREIGN KEY (`order_id`) REFERENCES `kitchen_orders`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`menu_item_id`) REFERENCES `restaurant_menu`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `restaurant_menu` (`id`, `branch_id`, `name`, `description`, `price`, `category`, `is_available`) VALUES
(1, 1, 'Shrimp Cocktail', 'Fresh gulf shrimp with cocktail sauce.', 14.50, 'Appetizers', 1),
(2, 1, 'Antigravity Filet Mignon', 'Prime 8oz steak with truffle mashed potatoes.', 42.00, 'Mains', 1),
(3, 1, 'Chocolate Lava Cake', 'Warm chocolate center with vanilla gelato.', 10.00, 'Desserts', 1),
(4, 1, 'Celestial Mimosa', 'Champagne with orange juice.', 12.00, 'Drinks', 1),
(5, 2, 'Antigravity Filet Mignon', 'Prime 8oz steak with truffle mashed potatoes.', 40.00, 'Mains', 1)
ON DUPLICATE KEY UPDATE `price`=VALUES(`price`);

INSERT INTO `restaurant_tables` (`id`, `branch_id`, `table_number`, `seating_capacity`) VALUES
(1, 1, 'T-1', 2),
(2, 1, 'T-2', 4),
(3, 1, 'T-3', 6),
(4, 1, 'T-4', 2),
(5, 2, 'T-1', 4)
ON DUPLICATE KEY UPDATE `seating_capacity`=VALUES(`seating_capacity`);

-- 11. Event Halls & Bookings
CREATE TABLE IF NOT EXISTS `event_halls` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `branch_id` INT NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `capacity` INT NOT NULL,
  `price_per_hour` DECIMAL(10, 2) NOT NULL,
  `description` TEXT,
  FOREIGN KEY (`branch_id`) REFERENCES `branches`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `event_bookings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `hall_id` INT NOT NULL,
  `event_type` ENUM('wedding', 'conference', 'birthday', 'corporate') NOT NULL,
  `start_time` DATETIME NOT NULL,
  `end_time` DATETIME NOT NULL,
  `total_price` DECIMAL(10, 2) NOT NULL,
  `status` ENUM('pending', 'confirmed', 'cancelled') DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`hall_id`) REFERENCES `event_halls`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `event_halls` (`id`, `branch_id`, `name`, `capacity`, `price_per_hour`, `description`) VALUES
(1, 1, 'Grand Ballroom', 500, 250.00, 'Palatial ballroom with chandeliers, ideal for weddings.'),
(2, 1, 'Nebula Conference Center', 150, 120.00, 'Equipped conference room with high-end audio.'),
(3, 2, 'Lakeside Pavilion', 100, 150.00, 'Open air glass pavilion with scenic views.')
ON DUPLICATE KEY UPDATE `price_per_hour`=VALUES(`price_per_hour`);

-- 12. Support & Helpdesk Tickets
CREATE TABLE IF NOT EXISTS `support_tickets` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `subject` VARCHAR(150) NOT NULL,
  `status` ENUM('open', 'in_progress', 'closed') DEFAULT 'open',
  `priority` ENUM('low', 'medium', 'high') DEFAULT 'medium',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `ticket_messages` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `ticket_id` INT NOT NULL,
  `sender_id` INT NOT NULL,
  `message` TEXT NOT NULL,
  `attachment_path` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`ticket_id`) REFERENCES `support_tickets`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`sender_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 13. Notifications preference settings
CREATE TABLE IF NOT EXISTS `notification_settings` (
  `user_id` INT PRIMARY KEY,
  `email_enabled` TINYINT(1) DEFAULT 1,
  `sms_enabled` TINYINT(1) DEFAULT 0,
  `whatsapp_enabled` TINYINT(1) DEFAULT 0,
  `push_enabled` TINYINT(1) DEFAULT 1,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 14. Advanced HR Suite for Staff
CREATE TABLE IF NOT EXISTS `staff_leaves` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `staff_id` INT NOT NULL,
  `leave_type` ENUM('Sick', 'Casual', 'Earned', 'Maternity', 'Paternity') NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `status` ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
  `reason` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`staff_id`) REFERENCES `staff`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `payroll_history` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `staff_id` INT NOT NULL,
  `month` INT NOT NULL,
  `year` INT NOT NULL,
  `base_salary` DECIMAL(10, 2) NOT NULL,
  `allowances` DECIMAL(10, 2) DEFAULT 0.00,
  `deductions` DECIMAL(10, 2) DEFAULT 0.00,
  `net_salary` DECIMAL(10, 2) NOT NULL,
  `status` ENUM('pending', 'paid') DEFAULT 'pending',
  `payment_date` DATE DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`staff_id`) REFERENCES `staff`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `performance_reviews` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `staff_id` INT NOT NULL,
  `reviewer_id` INT NOT NULL,
  `review_date` DATE NOT NULL,
  `score` INT NOT NULL CHECK (score BETWEEN 1 AND 5),
  `comments` TEXT,
  FOREIGN KEY (`staff_id`) REFERENCES `staff`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`reviewer_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `employee_documents` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `staff_id` INT NOT NULL,
  `doc_name` VARCHAR(150) NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `uploaded_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`staff_id`) REFERENCES `staff`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 15. Reviews upgrades columns & images
CREATE TABLE IF NOT EXISTS `review_images` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `review_id` INT NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  FOREIGN KEY (`review_id`) REFERENCES `reviews`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE `reviews`
  ADD COLUMN `admin_reply` TEXT DEFAULT NULL,
  ADD COLUMN `is_verified_stay` TINYINT(1) DEFAULT 1,
  ADD COLUMN `helpful_votes` INT DEFAULT 0,
  ADD COLUMN `abuse_reports` INT DEFAULT 0;

SET FOREIGN_KEY_CHECKS = 1;
