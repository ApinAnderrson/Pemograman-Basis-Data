-- Database Sistem Bengkel Mobil-Mobilan (Garasi Mini RC) untuk instalasi baru.
-- Buat database kosong (misalnya bengkel_rc) di phpMyAdmin, pilih, lalu impor file ini.
SET NAMES utf8mb4;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

CREATE TABLE `audit_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(11) UNSIGNED DEFAULT NULL,
  `user_name` varchar(100) DEFAULT NULL,
  `action` varchar(50) NOT NULL,
  `table_name` varchar(100) NOT NULL,
  `record_id` int(11) UNSIGNED DEFAULT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `orders` (
  `id` int(11) UNSIGNED NOT NULL,
  `order_code` varchar(20) NOT NULL,
  `customer_id` int(11) UNSIGNED NOT NULL,
  `mechanic_id` int(11) UNSIGNED DEFAULT NULL,
  `workbench_id` int(11) UNSIGNED DEFAULT NULL,
  `service_id` int(11) UNSIGNED DEFAULT NULL,
  `unit_name` varchar(150) DEFAULT NULL COMMENT 'Mobil-mobilan yang diservis, misal Tamiya Avante',
  `status` enum('pending','confirmed','in_progress','awaiting_payment','completed','cancelled','no_show') DEFAULT 'pending',
  `order_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time DEFAULT NULL,
  `source` enum('walk_in','whatsapp','phone','online') NOT NULL DEFAULT 'walk_in',
  `notes` text DEFAULT NULL,
  `checked_in_at` datetime DEFAULT NULL,
  `checked_out_at` datetime DEFAULT NULL,
  `created_by` int(11) UNSIGNED DEFAULT NULL,
  `updated_by` int(11) UNSIGNED DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `order_services` (
  `id` int(11) UNSIGNED NOT NULL,
  `order_id` int(11) UNSIGNED NOT NULL,
  `service_id` int(11) UNSIGNED NOT NULL,
  `created_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `categories` (
  `id` int(11) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `customers` (
  `id` int(11) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `total_visits` int(11) UNSIGNED NOT NULL DEFAULT 0,
  `loyalty_points` int(11) UNSIGNED NOT NULL DEFAULT 0,
  `is_member` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `notifications` (
  `id` int(11) UNSIGNED NOT NULL,
  `user_id` int(11) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `type` enum('order','schedule','payment','system','rating') NOT NULL DEFAULT 'system',
  `reference_id` int(11) UNSIGNED DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `ratings` (
  `id` int(11) UNSIGNED NOT NULL,
  `order_id` int(11) UNSIGNED NOT NULL,
  `customer_id` int(11) UNSIGNED NOT NULL,
  `mechanic_id` int(11) UNSIGNED NOT NULL,
  `rating` tinyint(1) UNSIGNED NOT NULL,
  `comment` text DEFAULT NULL,
  `rated_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `workbenches` (
  `id` int(11) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `services` (
  `id` int(11) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `category_id` int(11) UNSIGNED NOT NULL,
  `description` text DEFAULT NULL,
  `duration_minutes` int(11) UNSIGNED NOT NULL DEFAULT 60,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `settings` (
  `id` int(11) UNSIGNED NOT NULL,
  `key` varchar(100) NOT NULL,
  `value` text DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `mechanics` (
  `id` int(11) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `specialty` varchar(200) DEFAULT NULL,
  `commission_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `status` enum('active','inactive','on_leave') NOT NULL DEFAULT 'active',
  `avatar_path` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `mechanic_leaves` (
  `id` int(11) UNSIGNED NOT NULL,
  `mechanic_id` int(11) UNSIGNED NOT NULL,
  `leave_date` date NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `created_by` int(11) UNSIGNED NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `mechanic_schedules` (
  `id` int(11) UNSIGNED NOT NULL,
  `mechanic_id` int(11) UNSIGNED NOT NULL,
  `day_of_week` tinyint(1) UNSIGNED NOT NULL COMMENT '0=Sunday, 1=Monday...6=Saturday',
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `transactions` (
  `id` int(11) UNSIGNED NOT NULL,
  `transaction_code` varchar(20) NOT NULL,
  `order_id` int(11) UNSIGNED DEFAULT NULL,
  `customer_id` int(11) UNSIGNED NOT NULL,
  `staff_id` int(11) UNSIGNED NOT NULL,
  `mechanic_id` int(11) UNSIGNED DEFAULT NULL,
  `service_id` int(11) UNSIGNED NOT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tax_amount` decimal(12,2) DEFAULT NULL,
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `payment_method` enum('cash','transfer','qris','card','other') NOT NULL DEFAULT 'cash',
  `payment_status` enum('paid','unpaid','refunded') NOT NULL DEFAULT 'unpaid',
  `commission_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `net_revenue` decimal(12,2) NOT NULL DEFAULT 0.00,
  `paid_at` datetime DEFAULT NULL,
  `created_by` int(11) UNSIGNED NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `users` (
  `id` int(11) UNSIGNED NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('owner','staff','mechanic') NOT NULL DEFAULT 'staff',
  `mechanic_id` int(11) UNSIGNED DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `action` (`action`),
  ADD KEY `table_name` (`table_name`),
  ADD KEY `created_at` (`created_at`);

ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_code` (`order_code`),
  ADD KEY `orders_created_by_foreign` (`created_by`),
  ADD KEY `orders_updated_by_foreign` (`updated_by`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `mechanic_id` (`mechanic_id`),
  ADD KEY `service_id` (`service_id`),
  ADD KEY `status` (`status`),
  ADD KEY `order_date` (`order_date`),
  ADD KEY `source` (`source`);

ALTER TABLE `order_services`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_services_service_id_foreign` (`service_id`),
  ADD KEY `order_id_service_id` (`order_id`,`service_id`);

ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `phone` (`phone`),
  ADD KEY `name` (`name`),
  ADD KEY `is_member` (`is_member`);

ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `is_read` (`is_read`),
  ADD KEY `type` (`type`);

ALTER TABLE `ratings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_id` (`order_id`),
  ADD KEY `ratings_customer_id_foreign` (`customer_id`),
  ADD KEY `mechanic_id` (`mechanic_id`),
  ADD KEY `rating` (`rating`);

ALTER TABLE `workbenches`
  ADD PRIMARY KEY (`id`),
  ADD KEY `status` (`status`);

ALTER TABLE `services`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `is_active` (`is_active`);

ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `key` (`key`);

ALTER TABLE `mechanics`
  ADD PRIMARY KEY (`id`),
  ADD KEY `status` (`status`),
  ADD KEY `name` (`name`);

ALTER TABLE `mechanic_leaves`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `mechanic_id_leave_date` (`mechanic_id`,`leave_date`),
  ADD KEY `mechanic_leaves_created_by_foreign` (`created_by`),
  ADD KEY `mechanic_id` (`mechanic_id`),
  ADD KEY `leave_date` (`leave_date`);

ALTER TABLE `mechanic_schedules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `mechanic_id_day_of_week` (`mechanic_id`,`day_of_week`),
  ADD KEY `mechanic_id` (`mechanic_id`),
  ADD KEY `day_of_week` (`day_of_week`);

ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `transaction_code` (`transaction_code`),
  ADD KEY `transactions_service_id_foreign` (`service_id`),
  ADD KEY `transactions_created_by_foreign` (`created_by`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `staff_id` (`staff_id`),
  ADD KEY `mechanic_id` (`mechanic_id`),
  ADD KEY `payment_status` (`payment_status`);

ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `users_mechanic_id_foreign` (`mechanic_id`),
  ADD KEY `role` (`role`),
  ADD KEY `is_active` (`is_active`);

ALTER TABLE `audit_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `orders`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `order_services`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `categories`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `customers`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `notifications`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `ratings`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `workbenches`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `services`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `settings`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `mechanics`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `mechanic_leaves`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `mechanic_schedules`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `transactions`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `users`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `orders`
  ADD CONSTRAINT `orders_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `orders_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  ADD CONSTRAINT `orders_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`),
  ADD CONSTRAINT `orders_mechanic_id_foreign` FOREIGN KEY (`mechanic_id`) REFERENCES `mechanics` (`id`) ON DELETE SET NULL ON UPDATE SET NULL,
  ADD CONSTRAINT `orders_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE SET NULL;

ALTER TABLE `order_services`
  ADD CONSTRAINT `order_services_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `order_services_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`);

ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `ratings`
  ADD CONSTRAINT `ratings_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  ADD CONSTRAINT `ratings_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  ADD CONSTRAINT `ratings_mechanic_id_foreign` FOREIGN KEY (`mechanic_id`) REFERENCES `mechanics` (`id`);

ALTER TABLE `services`
  ADD CONSTRAINT `services_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);

ALTER TABLE `mechanic_leaves`
  ADD CONSTRAINT `mechanic_leaves_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `mechanic_leaves_mechanic_id_foreign` FOREIGN KEY (`mechanic_id`) REFERENCES `mechanics` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `mechanic_schedules`
  ADD CONSTRAINT `mechanic_schedules_mechanic_id_foreign` FOREIGN KEY (`mechanic_id`) REFERENCES `mechanics` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `transactions_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  ADD CONSTRAINT `transactions_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`),
  ADD CONSTRAINT `transactions_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `transactions_mechanic_id_foreign` FOREIGN KEY (`mechanic_id`) REFERENCES `mechanics` (`id`) ON DELETE SET NULL ON UPDATE SET NULL;

ALTER TABLE `users`
  ADD CONSTRAINT `users_mechanic_id_foreign` FOREIGN KEY (`mechanic_id`) REFERENCES `mechanics` (`id`) ON DELETE SET NULL ON UPDATE SET NULL;

-- Data contoh (demo).
INSERT INTO `settings` (`key`, `value`) VALUES
  ('recaptcha_enabled', '0'), ('recaptcha_site_key', ''), ('recaptcha_secret_key', ''),
  ('tax_enabled', '0'), ('tax_rate', '0'), ('tax_label', 'Pajak'), ('default_commission_rate', '0');
INSERT INTO `categories` (`id`, `name`, `description`, `is_active`) VALUES
  (1, 'Servis RC', 'Perbaikan mobil remote control (RC)', 1),
  (2, 'Tamiya & Mini 4WD', 'Setting dan perbaikan Tamiya / Mini 4WD', 1),
  (3, 'Body & Cat', 'Perbaikan body, cat ulang, dan restorasi', 1),
  (4, 'Paket', 'Paket servis lengkap', 1);
INSERT INTO `services` (`id`, `name`, `category_id`, `description`, `duration_minutes`, `price`, `is_active`) VALUES
  (1, 'Cek & Diagnosa', 1, 'Pengecekan kerusakan menyeluruh', 30, 25000.00, 1),
  (2, 'Ganti Dinamo', 1, 'Ganti dinamo/motor yang lemah atau mati (belum termasuk part)', 45, 50000.00, 1),
  (3, 'Servis Elektronik RC', 1, 'Perbaikan ESC, receiver, servo, dan kabel', 60, 85000.00, 1),
  (4, 'Ganti Gear & Bearing', 1, 'Ganti gear aus dan bearing macet', 60, 60000.00, 1),
  (5, 'Ganti Baterai & Charger Port', 1, 'Pasang baterai baru dan perbaiki port charger', 30, 40000.00, 1),
  (6, 'Setting Tamiya Speed', 2, 'Setting dinamo, gear ratio, dan roller untuk balap', 45, 45000.00, 1),
  (7, 'Perbaikan Chassis Tamiya', 2, 'Perbaikan chassis retak atau patah', 60, 55000.00, 1),
  (8, 'Cat Ulang Body', 3, 'Cat ulang body dengan warna pilihan', 120, 150000.00, 1),
  (9, 'Restorasi Diecast', 3, 'Restorasi mobil diecast lama: cat, roda, dan detail', 180, 200000.00, 1),
  (10, 'Paket Servis Lengkap RC', 4, 'Diagnosa, servis elektronik, ganti bearing, dan bersih total', 150, 175000.00, 1),
  (11, 'Paket Balap Tamiya', 4, 'Setting speed, tuning dinamo, dan cek chassis', 90, 90000.00, 1),
  (12, 'Paket Restorasi Total', 4, 'Perbaikan mesin, elektronik, dan cat ulang body', 240, 350000.00, 1);
INSERT INTO `workbenches` (`id`, `name`, `status`) VALUES
  (1, 'Meja 1 - Elektronik', 'active'),
  (2, 'Meja 2 - Mekanik & Gear', 'active'),
  (3, 'Meja 3 - Cat & Body', 'active');
INSERT INTO `mechanics` (`id`, `name`, `phone`, `specialty`, `commission_rate`, `status`) VALUES
  (1, 'Mekanik Demo', '081200000001', 'RC elektronik, Tamiya', 20.00, 'active');
INSERT INTO `customers` (`id`, `name`, `phone`, `is_member`) VALUES (1, 'Pelanggan Demo', '081200000002', 0);
INSERT INTO `users` (`username`, `email`, `password`, `full_name`, `role`, `mechanic_id`, `is_active`) VALUES
  ('owner', 'owner@bengkel.example', '$2y$10$oO0b3SONBzGoduagjsnohOf3tKCbMuRFjDXICUpsM15BPTUE4XsiK', 'Owner Demo', 'owner', NULL, 1),
  ('staff', 'staff@bengkel.example', '$2y$10$kowgTpBLZeJTogH2nrD2ouCAFBccVBjlxGqrQyeruRfGAQKs4IhK6', 'Staff Demo', 'staff', NULL, 1),
  ('mekanik', 'mekanik@bengkel.example', '$2y$10$jJwtJN9ukxzPgouIbM1BMek6t8n6c7q8GOC.o2e/lPpyCG7hbHi36', 'Mekanik Demo', 'mechanic', 1, 1);
