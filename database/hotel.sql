-- Create Database
CREATE DATABASE IF NOT EXISTS `hotel_booking` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `hotel_booking`;

-- 1. Users Table
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `role` ENUM('admin', 'customer', 'manager', 'receptionist', 'housekeeper', 'accountant', 'maintenance') DEFAULT 'customer',
  `status` ENUM('active', 'suspended') DEFAULT 'active',
  `address` TEXT DEFAULT NULL,
  `nationality` VARCHAR(100) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed Users
-- Hash of 'admin123': $2y$10$HH1ihh9pWUOeGDuJzPiX9uDvMj4u.YoB084iIkn.j4.ZPq/1x0OhO
-- Hash of 'customer123': $2y$10$zxAsBw5Z/JgEjnfpwt8UieCvsB.fAPhZgxBFNL/BVtXbdkeshetfq
INSERT INTO `users` (`id`, `name`, `email`, `password`, `phone`, `role`, `status`, `address`, `nationality`) VALUES
(1, 'Harshit Admin', 'admin@hotel.com', '$2y$10$HH1ihh9pWUOeGDuJzPiX9uDvMj4u.YoB084iIkn.j4.ZPq/1x0OhO', '1234567890', 'admin', 'active', 'Admin Quarters, Resort Row', 'Indian'),
(2, 'John Doe Customer', 'customer@hotel.com', '$2y$10$zxAsBw5Z/JgEjnfpwt8UieCvsB.fAPhZgxBFNL/BVtXbdkeshetfq', '0987654321', 'customer', 'active', '45 Park Avenue, NY', 'American'),
(3, 'Sarah Manager', 'manager@hotel.com', '$2y$10$HH1ihh9pWUOeGDuJzPiX9uDvMj4u.YoB084iIkn.j4.ZPq/1x0OhO', '5550192', 'manager', 'active', 'Suite 12B, Heights', 'British'),
(4, 'Emily Receptionist', 'receptionist@hotel.com', '$2y$10$HH1ihh9pWUOeGDuJzPiX9uDvMj4u.YoB084iIkn.j4.ZPq/1x0OhO', '5550193', 'receptionist', 'active', 'Apt 4, Oak St', 'Canadian'),
(5, 'David Housekeeper', 'housekeeper@hotel.com', '$2y$10$HH1ihh9pWUOeGDuJzPiX9uDvMj4u.YoB084iIkn.j4.ZPq/1x0OhO', '5550194', 'housekeeper', 'active', '67 Staff Dorms', 'Mexican'),
(6, 'Alice Accountant', 'accountant@hotel.com', '$2y$10$HH1ihh9pWUOeGDuJzPiX9uDvMj4u.YoB084iIkn.j4.ZPq/1x0OhO', '5550195', 'accountant', 'active', 'Apt 9, Broadway', 'Australian'),
(7, 'Mark Maintenance', 'maintenance@hotel.com', '$2y$10$HH1ihh9pWUOeGDuJzPiX9uDvMj4u.YoB084iIkn.j4.ZPq/1x0OhO', '5550196', 'maintenance', 'active', 'Workshop A, Basement', 'German');

-- 2. Rooms Table
CREATE TABLE IF NOT EXISTS `rooms` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `room_number` VARCHAR(10) NOT NULL UNIQUE,
  `type` ENUM('Single', 'Double', 'Suite', 'Deluxe') NOT NULL,
  `price_per_night` DECIMAL(10, 2) NOT NULL,
  `description` TEXT NOT NULL,
  `max_occupancy` INT NOT NULL,
  `status` ENUM('available', 'occupied', 'reserved', 'maintenance') DEFAULT 'available',
  `floor_number` INT DEFAULT 1,
  `amenities` TEXT DEFAULT NULL,
  `image_path` VARCHAR(255) DEFAULT NULL,
  `location` VARCHAR(100) DEFAULT 'Sanctuary Main Tower',
  `rating` DECIMAL(2, 1) DEFAULT 5.0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed Rooms
INSERT INTO `rooms` (`id`, `room_number`, `type`, `price_per_night`, `description`, `max_occupancy`, `status`, `floor_number`, `amenities`, `image_path`, `location`, `rating`) VALUES
(1, '101', 'Deluxe', 150.00, 'A beautiful deluxe room with a king-sized bed, high-speed Wi-Fi, writing desk, and a balcony view overlooking the gardens.', 2, 'available', 1, 'Wi-Fi, Balcony, Mini Bar, AC, Smart TV', 'assets/images/rooms/deluxe-101.jpg', 'Sanctuary Main Tower', 4.8),
(2, '102', 'Double', 120.00, 'Perfect for friends or colleagues. Features two comfortable double beds, flat-screen TV, mini-fridge, and workspace.', 4, 'available', 1, 'Wi-Fi, AC, TV, Mini Fridge', 'assets/images/rooms/double-102.jpg', 'Lakeside Villas', 4.5),
(3, '201', 'Suite', 350.00, 'Our Executive Suite offers a separate living room, king bed, jacuzzi bath, Nespresso machine, and panoramic city views.', 3, 'occupied', 2, 'Wi-Fi, Jacuzzi, Balcony, Nespresso, AC, Smart TV', 'assets/images/rooms/suite-201.jpg', 'Skyline Suites', 4.9),
(4, '202', 'Single', 80.00, 'Cozy single room with a comfortable twin bed, workspace, smart TV, and private shower. Ideal for solo business travelers.', 1, 'available', 2, 'Wi-Fi, AC, TV', 'assets/images/rooms/single-202.jpg', 'Sanctuary Main Tower', 4.2),
(5, '301', 'Suite', 600.00, 'The Presidential Suite features ultimate luxury, multiple bedrooms, dining area, private chef service, and a private terrace.', 6, 'reserved', 3, 'Wi-Fi, Private Terrace, Chef Service, Jacuzzi, AC', 'assets/images/rooms/presidential-301.jpg', 'Skyline Suites', 5.0),
(6, '302', 'Deluxe', 180.00, 'Premium Deluxe room overlooking the ocean. Includes state of the art sound system and luxury toiletries.', 2, 'maintenance', 3, 'Wi-Fi, Balcony, Ocean View, AC', 'assets/images/rooms/deluxe-101.jpg', 'Miami Beachfront', 4.7);

-- 3. Bookings Table
CREATE TABLE IF NOT EXISTS `bookings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `room_id` INT NOT NULL,
  `check_in_date` DATE NOT NULL,
  `check_out_date` DATE NOT NULL,
  `total_price` DECIMAL(10, 2) NOT NULL,
  `number_of_guests` INT DEFAULT 1,
  `status` ENUM('pending', 'confirmed', 'cancelled', 'checked_in', 'checked_out') DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`room_id`) REFERENCES `rooms`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed Bookings
INSERT INTO `bookings` (`id`, `user_id`, `room_id`, `check_in_date`, `check_out_date`, `total_price`, `number_of_guests`, `status`) VALUES
(1, 2, 1, '2026-06-18', '2026-06-22', 600.00, 2, 'confirmed'),
(2, 2, 3, '2026-06-19', '2026-06-25', 2100.00, 3, 'checked_in'),
(3, 2, 5, '2026-06-20', '2026-06-24', 2400.00, 4, 'confirmed'),
(4, 2, 2, '2026-06-10', '2026-06-15', 600.00, 2, 'checked_out');

-- 4. Payments Table
CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `booking_id` INT NOT NULL,
  `amount` DECIMAL(10, 2) NOT NULL,
  `payment_method` VARCHAR(50) NOT NULL,
  `payment_status` ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
  `transaction_id` VARCHAR(100) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed Payments
INSERT INTO `payments` (`id`, `booking_id`, `amount`, `payment_method`, `payment_status`, `transaction_id`) VALUES
(1, 1, 600.00, 'Credit Card', 'completed', 'TXN-982347102'),
(2, 2, 2100.00, 'PayPal', 'completed', 'TXN-982347103'),
(3, 3, 2400.00, 'Credit Card', 'pending', 'TXN-PENDING-03'),
(4, 4, 600.00, 'Cash', 'completed', 'TXN-982347104');

-- 5. Staff Table
CREATE TABLE IF NOT EXISTS `staff` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `phone` VARCHAR(20) NOT NULL,
  `role` VARCHAR(50) NOT NULL,
  `department` VARCHAR(50) NOT NULL,
  `salary` DECIMAL(10,2) NOT NULL,
  `shift_schedule` VARCHAR(100) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed Staff
INSERT INTO `staff` (`id`, `name`, `email`, `phone`, `role`, `department`, `salary`, `shift_schedule`) VALUES
(1, 'David Housekeeper', 'housekeeper@hotel.com', '555-0194', 'Housekeeper', 'Housekeeping', 2800.00, 'Morning (07:00 - 15:00)'),
(2, 'Sarah Manager', 'manager@hotel.com', '555-0192', 'Hotel Manager', 'Administration', 6500.00, 'Flexible'),
(3, 'Emily Receptionist', 'receptionist@hotel.com', '555-0193', 'Receptionist', 'Front Desk', 3200.00, 'Day (09:00 - 17:00)'),
(4, 'Alice Accountant', 'accountant@hotel.com', '555-0195', 'Accountant', 'Finance', 4500.00, 'General (09:00 - 17:00)'),
(5, 'Marcus Cleaning Crew', 'marcus@hotel.com', '555-0198', 'Cleaner', 'Housekeeping', 2400.00, 'Night (15:00 - 23:00)'),
(6, 'Elena Supervisor', 'elena@hotel.com', '555-0199', 'Supervisor', 'Housekeeping', 3800.00, 'Day (09:00 - 17:00)'),
(7, 'Mark Maintenance', 'maintenance@hotel.com', '555-0196', 'Repair Technician', 'Maintenance', 3400.00, 'Day (09:00 - 17:00)');

-- 6. Attendance Table (Updated with Shift Timestamps)
CREATE TABLE IF NOT EXISTS `attendance` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `staff_id` INT NOT NULL,
  `date` DATE NOT NULL,
  `status` ENUM('Present', 'Absent', 'Leave') NOT NULL,
  `clock_in` TIME DEFAULT NULL,
  `clock_out` TIME DEFAULT NULL,
  FOREIGN KEY (`staff_id`) REFERENCES `staff`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed Attendance
INSERT INTO `attendance` (`staff_id`, `date`, `status`, `clock_in`, `clock_out`) VALUES
(1, '2026-06-18', 'Present', '07:02:00', '15:05:00'),
(2, '2026-06-18', 'Present', '09:00:00', '17:30:00'),
(3, '2026-06-18', 'Present', '08:55:00', '17:02:00'),
(4, '2026-06-18', 'Present', '09:05:00', '17:00:00'),
(5, '2026-06-18', 'Absent', NULL, NULL),
(6, '2026-06-18', 'Present', '09:00:00', '17:00:00'),
(1, '2026-06-19', 'Present', '07:05:00', NULL),
(2, '2026-06-19', 'Present', '08:58:00', NULL),
(3, '2026-06-19', 'Present', '08:50:00', NULL),
(4, '2026-06-19', 'Present', '09:00:00', NULL),
(5, '2026-06-19', 'Present', '15:00:00', NULL),
(6, '2026-06-19', 'Present', '08:59:00', NULL);

-- 7. Housekeeping Table
CREATE TABLE IF NOT EXISTS `housekeeping` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `room_id` INT NOT NULL,
  `staff_id` INT DEFAULT NULL,
  `status` ENUM('Pending', 'In Progress', 'Completed') DEFAULT 'Pending',
  `inspection_status` ENUM('Pending', 'Passed', 'Failed') DEFAULT 'Pending',
  `cleaning_date` DATE NOT NULL,
  `notes` TEXT,
  FOREIGN KEY (`room_id`) REFERENCES `rooms`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`staff_id`) REFERENCES `staff`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed Housekeeping task assignments
INSERT INTO `housekeeping` (`room_id`, `staff_id`, `status`, `inspection_status`, `cleaning_date`, `notes`) VALUES
(1, 1, 'Completed', 'Passed', '2026-06-18', 'Full sanitizer clean completed.'),
(2, 5, 'Pending', 'Pending', '2026-06-19', 'Standard turnover cleaning after check out.'),
(3, 1, 'In Progress', 'Pending', '2026-06-19', 'Daily light clean requested by guest.'),
(6, 5, 'Pending', 'Pending', '2026-06-19', 'Deep clean after maintenance finish.');

-- 8. Maintenance Requests Table
CREATE TABLE IF NOT EXISTS `maintenance_requests` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `room_id` INT NOT NULL,
  `description` TEXT NOT NULL,
  `priority` ENUM('Low', 'Medium', 'High') DEFAULT 'Medium',
  `status` ENUM('Pending', 'In Progress', 'Resolved') DEFAULT 'Pending',
  `reported_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`room_id`) REFERENCES `rooms`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed Maintenance Requests
INSERT INTO `maintenance_requests` (`room_id`, `description`, `priority`, `status`) VALUES
(6, 'AC thermostat malfunctioning and screen flickering.', 'High', 'In Progress'),
(2, 'Leaking bathroom sink faucet.', 'Medium', 'Pending'),
(4, 'Replace ceiling light bulb in hallway.', 'Low', 'Resolved');

-- 9. Notifications Table
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `message` TEXT NOT NULL,
  `type` ENUM('booking', 'check_in', 'check_out', 'payment', 'maintenance') NOT NULL,
  `is_read` BOOLEAN DEFAULT FALSE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed Notifications
INSERT INTO `notifications` (`message`, `type`, `is_read`) VALUES
('New reservation received: RES-00003 for Presidential Suite.', 'booking', 0),
('Guest John Doe is scheduled to Check-In today for Room 101.', 'check_in', 0),
('Invoice payment pending for Booking RES-00003 ($2400.00).', 'payment', 0),
('High priority maintenance requested for Deluxe Room 302.', 'maintenance', 0);

-- 10. Settings Table
CREATE TABLE IF NOT EXISTS `settings` (
  `setting_key` VARCHAR(50) PRIMARY KEY,
  `setting_value` TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed Settings
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('hotel_name', 'The Grand Antigravity Resort'),
('hotel_email', 'contact@grandantigravity.com'),
('hotel_phone', '+1 (555) 019-2834'),
('hotel_address', '100 Celestial Parkway, Nebula Heights, FL 32801'),
('currency', '$'),
('currency_name', 'USD');

-- 11. Activity Logs Table (New Auditing Log)
CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `details` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed initial logs
INSERT INTO `activity_logs` (`user_id`, `action`, `details`) VALUES
(1, 'System Startup', 'Database initialized and default configuration settings seeded.');

-- 12. Coupons Table
CREATE TABLE IF NOT EXISTS `coupons` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(50) UNIQUE NOT NULL,
  `discount_type` ENUM('percentage', 'fixed') NOT NULL,
  `discount_value` DECIMAL(10, 2) NOT NULL,
  `min_spend` DECIMAL(10, 2) DEFAULT 0.00,
  `status` ENUM('active', 'inactive') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed Coupons
INSERT INTO `coupons` (`code`, `discount_type`, `discount_value`, `min_spend`, `status`) VALUES
('GOLDEN20', 'percentage', 20.00, 100.00, 'active'),
('CELESTIAL15', 'percentage', 15.00, 50.00, 'active'),
('FLAT50', 'fixed', 50.00, 200.00, 'active');

-- 13. Reviews Table
CREATE TABLE IF NOT EXISTS `reviews` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `room_id` INT NOT NULL,
  `rating` INT NOT NULL CHECK (rating BETWEEN 1 AND 5),
  `comment` TEXT NOT NULL,
  `status` ENUM('pending', 'approved', 'rejected') DEFAULT 'approved',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`room_id`) REFERENCES `rooms`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed Reviews
INSERT INTO `reviews` (`user_id`, `room_id`, `rating`, `comment`, `status`) VALUES
(2, 1, 5, 'Absolutely loved the balcony gardens view. Highly recommend the deluxe room!', 'approved'),
(2, 3, 5, 'The jacuzzi in Suite 201 was out of this world. Outstanding luxury service.', 'approved'),
(2, 2, 4, 'Very cozy and beds were extremely comfortable. Had a great stay.', 'approved');

-- 14. Wishlist Table
CREATE TABLE IF NOT EXISTS `wishlist` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `room_id` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`room_id`) REFERENCES `rooms`(`id`) ON DELETE CASCADE,
  UNIQUE KEY `user_room` (`user_id`, `room_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed Wishlist
INSERT INTO `wishlist` (`user_id`, `room_id`) VALUES
(2, 1),
(2, 5);
